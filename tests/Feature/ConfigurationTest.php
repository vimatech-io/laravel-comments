<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Vimatech\Comments\Exceptions\InvalidCommentsConfiguration;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\CustomComment;
use Vimatech\Comments\Tests\Fixtures\NotAComment;
use Vimatech\Comments\Tests\Fixtures\Task;

it('writes and reads through the configured comment model', function (): void {
    config(['comments.models.comment' => CustomComment::class]);
    $task = Task::create(['name' => 'Call Acme']);

    $comment = $task->comment(body: 'Hello');

    expect($comment)->toBeInstanceOf(CustomComment::class)
        ->and($comment->reply(body: 'Reply'))->toBeInstanceOf(CustomComment::class)
        ->and($task->comments()->first())->toBeInstanceOf(CustomComment::class);
});

it('keeps the guards in a subclass that overrides booted()', function (): void {
    config(['comments.models.comment' => CustomComment::class]);

    expect(fn () => Task::create(['name' => 'Call Acme'])->comment(body: ' '))->toThrow(Exception::class);
});

it('refuses a configured model that does not extend Comment', function (mixed $class): void {
    config(['comments.models.comment' => $class]);

    expect(fn () => Task::create(['name' => 'Call Acme'])->comment(body: 'Hello'))
        ->toThrow(InvalidCommentsConfiguration::class, 'comments.models.comment');
})->with([NotAComment::class, 'App\\Missing', null]);

it('uses the configured table name', function (): void {
    commentsMigration()->down();
    config(['comments.tables.comments' => 'notes']);
    commentsMigration()->up();

    Task::create(['name' => 'Call Acme'])->comment(body: 'Hello')->reply(body: 'Reply');

    expect(Schema::hasTable('comments'))->toBeFalse()
        ->and(Comment::query()->count())->toBe(2)
        ->and((new Comment)->getTable())->toBe('notes');
});

it('drops the table in down()', function (): void {
    commentsMigration()->down();

    expect(Schema::hasTable('comments'))->toBeFalse();
});

it('creates the documented columns', function (): void {
    expect(Schema::getColumnListing('comments'))->toEqualCanonicalizing([
        'id', 'tenant_type', 'tenant_id', 'commentable_type', 'commentable_id', 'author_type', 'author_id',
        'parent_id', 'visibility', 'body', 'edited_at', 'created_at', 'updated_at', 'deleted_at',
    ]);
});

it('publishes the config and the migration', function (): void {
    $config = ServiceProvider::pathsToPublish(null, 'comments-config');
    $migrations = ServiceProvider::pathsToPublish(null, 'comments-migrations');

    expect(array_values($config))->toBe([config_path('comments.php')])
        ->and(array_values($migrations)[0])->toEndWith('_create_comments_table.php');
});
