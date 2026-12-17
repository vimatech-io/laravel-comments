<?php

declare(strict_types=1);

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Visibility;

beforeEach(function (): void {
    if (! function_exists('pcntl_fork')) {
        $this->markTestSkipped('The pcntl extension is required for the concurrency test.');
    }

    if (! in_array(getenv('COMMENTS_TEST_DRIVER'), ['mysql', 'mariadb', 'pgsql'], true)) {
        $this->markTestSkipped('Set COMMENTS_TEST_DRIVER to mysql, mariadb or pgsql to run the concurrency test. SQLite serialises every write, so it cannot show a race.');
    }
});

/**
 * Runs each operation in its own process and returns how each one ended, sorted.
 *
 * @param  array<int, Closure(): mixed>  $operations
 * @return array<int, string>
 */
function race(array $operations): array
{
    DB::disconnect();
    $start = microtime(true) + 0.1;
    $children = [];

    foreach ($operations as $index => $operation) {
        $file = sys_get_temp_dir().'/comments-race-'.getmypid().'-'.$index;
        $pid = pcntl_fork();

        if ($pid === 0) {
            DB::purge();

            while (microtime(true) < $start) {
                usleep(100);
            }

            try {
                $operation();
                $outcome = 'ok';
            } catch (Throwable $e) {
                $outcome = class_basename($e).($e instanceof PDOException || $e instanceof QueryException ? ':'.$e->getCode() : '');
            }

            file_put_contents($file, $outcome);
            exit(0);
        }

        $children[$pid] = $file;
    }

    $outcomes = [];

    foreach ($children as $pid => $file) {
        pcntl_waitpid($pid, $status);
        $outcomes[] = file_get_contents($file) ?: 'no outcome';
        unlink($file);
    }

    DB::reconnect();
    sort($outcomes);

    return $outcomes;
}

function iterations(): int
{
    return (int) (getenv('COMMENTS_TEST_ITERATIONS') ?: 10);
}

dataset('ways to write a reply', [
    'reply()' => [fn (Comment $root, Comment $earlier) => $root->reply(body: 'Reply')],
    'replies()->create()' => [fn (Comment $root, Comment $earlier) => $root->replies()->create(['body' => 'Reply'])],
    'new Comment and save()' => [function (Comment $root, Comment $earlier): void {
        $reply = new Comment(['body' => 'Reply']);
        $reply->parent_id = $root->id;
        $reply->save();
    }],
    'reply() to a reply' => [fn (Comment $root, Comment $earlier) => $earlier->reply(body: 'Reply')],
]);

it('never leaves an internal reply in a thread made public while the reply is written', function (Closure $writeReply): void {
    for ($i = 0; $i < iterations(); $i++) {
        $root = Task::create(['name' => 'Call Acme'])->comment(body: 'Root');
        $earlier = $root->reply(body: 'Earlier reply');

        $outcomes = race([
            function () use ($writeReply, $root, $earlier): void {
                // Pauses after each lock on the thread, so the visibility change lands in between.
                DB::listen(function (QueryExecuted $query): void {
                    if (str_contains(strtolower($query->sql), ' share')) {
                        usleep(200_000);
                    }
                });
                $writeReply(Comment::findOrFail($root->id), Comment::findOrFail($earlier->id));
            },
            function () use ($root): void {
                usleep(100_000);
                Comment::findOrFail($root->id)->changeVisibility(Visibility::Public);
            },
        ]);

        $thread = Comment::withTrashed()->where(fn ($query) => $query->whereKey($root->id)->orWhere('parent_id', $root->id));

        expect($outcomes)->toBe(['ok', 'ok'])
            ->and($thread->count())->toBe(3)
            ->and($thread->pluck('visibility')->unique()->values()->all())->toBe([Visibility::Public]);
    }
})->with('ways to write a reply');

it('keeps every thread uniform under random interleavings of replies and visibility changes', function (Closure $writeReply): void {
    for ($i = 0; $i < iterations(); $i++) {
        $root = Task::create(['name' => 'Call Acme'])->comment(body: 'Root');
        $earlier = $root->reply(body: 'Earlier reply');

        $outcomes = race([
            function () use ($writeReply, $root, $earlier): void {
                DB::listen(fn () => usleep(random_int(0, 20_000)));
                $writeReply(Comment::findOrFail($root->id), Comment::findOrFail($earlier->id));
            },
            function () use ($root): void {
                DB::listen(fn () => usleep(random_int(0, 20_000)));
                Comment::findOrFail($root->id)->changeVisibility(Visibility::Public);
            },
        ]);

        $thread = Comment::withTrashed()->where(fn ($query) => $query->whereKey($root->id)->orWhere('parent_id', $root->id));

        expect($outcomes)->toBe(['ok', 'ok'])
            ->and($thread->pluck('visibility')->unique()->values()->all())->toBe([Visibility::Public]);
    }
})->with('ways to write a reply');
