<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Vimatech\Comments\Exceptions\CommentAttributeIsFixed;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Tests\Fixtures\User;
use Vimatech\Comments\Tests\Fixtures\Workspace;

beforeEach(function (): void {
    $this->task = Task::create(['name' => 'Call Acme']);
    $this->comment = $this->task->comment(body: 'First version.');
});

it('changes the body and records when it was edited', function (): void {
    Carbon::setTestNow('2026-03-01 10:00:00');

    $this->comment->edit('Second version.');

    $stored = $this->comment->fresh();
    expect($stored?->body)->toBe('Second version.')
        ->and($stored?->edited_at?->toDateTimeString())->toBe('2026-03-01 10:00:00');
});

it('does not mark a comment edited when the body is unchanged', function (): void {
    $this->comment->edit('First version.');

    expect($this->comment->fresh()?->edited_at)->toBeNull();
});

it('does not mark a comment edited when it is restored', function (): void {
    $this->comment->delete();
    $this->comment->restore();

    expect($this->comment->fresh()?->edited_at)->toBeNull();
});

it('refuses to change what a comment is attached to', function (string $attribute, Closure $change): void {
    $change($this->comment);

    expect(fn () => $this->comment->save())->toThrow(CommentAttributeIsFixed::class, $attribute);
    expect(Comment::query()->whereKey($this->comment->id)->sole()->getRawOriginal())
        ->toMatchArray(['commentable_id' => $this->task->id, 'tenant_type' => null, 'author_type' => null, 'parent_id' => null]);
})->with([
    'commentable' => ['commentable_id', fn (Comment $comment) => $comment->commentable()->associate(Task::create(['name' => 'Other']))],
    'tenant' => ['tenant_type', fn (Comment $comment) => $comment->tenant()->associate(Workspace::create(['name' => 'Globex']))],
    'author' => ['author_type', fn (Comment $comment) => $comment->author()->associate(User::create(['name' => 'Jane']))],
    'parent' => ['parent_id', fn (Comment $comment) => $comment->parent_id = Task::create(['name' => 'Other'])->comment(body: 'Root')->id],
]);
