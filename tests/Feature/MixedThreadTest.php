<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Visibility;

beforeEach(function (): void {
    $this->task = Task::create(['name' => 'Call Acme']);
});

dataset('quiet ways to make a root public', [
    'saveQuietly' => [function (Comment $root): void {
        $root->visibility = Visibility::Public;
        $root->saveQuietly();
    }],
    'updateQuietly, unguarded' => [fn (Comment $root) => Model::unguarded(fn () => $root->updateQuietly(['visibility' => Visibility::Public]))],
    'withoutEvents' => [fn (Comment $root) => Comment::withoutEvents(function () use ($root): void {
        $root->visibility = Visibility::Public;
        $root->save();
    })],
    'query builder update' => [fn (Comment $root) => Comment::query()->whereKey($root->id)->update(['visibility' => Visibility::Public->value])],
]);

it('keeps the internal replies of a root made public quietly out of the public path', function (Closure $makePublic): void {
    $root = $this->task->comment(body: 'Root');
    $root->reply(body: 'Internal reply');

    $makePublic($root);

    $threads = $this->task->publicComments()->roots()->latestFirst()->with('publicReplies')->get();

    expect($threads->sole()->publicReplies)->toBeEmpty()
        ->and($this->task->publicComments()->pluck('body')->all())->toBe(['Root'])
        ->and(Comment::public()->pluck('body')->all())->toBe(['Root']);
})->with('quiet ways to make a root public');

it('keeps the public replies of a root made internal by a bulk update out of the public path', function (): void {
    $root = $this->task->comment(body: 'Root', visibility: Visibility::Public);
    $root->reply(body: 'Public reply');

    Comment::query()->whereKey($root->id)->update(['visibility' => Visibility::Internal->value]);

    expect($this->task->publicComments()->get())->toBeEmpty()
        ->and(Comment::public()->get())->toBeEmpty();
});

it('loads the public replies of a public thread', function (): void {
    $root = $this->task->comment(body: 'Root', visibility: Visibility::Public);
    $reply = $root->reply(body: 'Reply');
    $this->task->comment(body: 'Internal root')->reply(body: 'Internal reply');

    $threads = $this->task->publicComments()->roots()->with('publicReplies')->get();

    expect($threads->sole()->publicReplies->sole()->is($reply))->toBeTrue()
        ->and($this->task->publicComments()->pluck('body')->sort()->values()->all())->toBe(['Reply', 'Root']);
});

it('still returns every reply from replies() for the team', function (): void {
    $root = $this->task->comment(body: 'Root');
    $root->reply(body: 'Internal reply');
    $root->forceFill(['visibility' => Visibility::Public])->saveQuietly();

    expect($root->replies()->count())->toBe(1);
});

it('keeps a public reply whose root was deleted on the public path', function (): void {
    $root = $this->task->comment(body: 'Root', visibility: Visibility::Public);
    $root->reply(body: 'Reply');
    $root->delete();

    expect($this->task->publicComments()->pluck('body')->all())->toBe(['Reply']);
});

it('counts and filters on public replies without the internal ones of a mixed thread', function (): void {
    $root = $this->task->comment(body: 'Root');
    $root->reply(body: 'Internal reply');
    $root->forceFill(['visibility' => Visibility::Public])->saveQuietly();

    expect($this->task->publicComments()->roots()->withCount('publicReplies')->sole()->public_replies_count)->toBe(0)
        ->and(Comment::query()->whereHas('publicReplies')->exists())->toBeFalse()
        ->and(Comment::query()->whereHas('replies', fn ($replies) => $replies->public())->exists())->toBeFalse();
});
