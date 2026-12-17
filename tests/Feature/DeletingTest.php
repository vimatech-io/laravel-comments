<?php

declare(strict_types=1);

use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Task;

beforeEach(function (): void {
    $this->task = Task::create(['name' => 'Call Acme']);
    $this->root = $this->task->comment(body: 'Root');
    $this->reply = $this->root->reply(body: 'Reply');
});

it('soft deletes a comment', function (): void {
    $this->root->delete();

    expect(Comment::find($this->root->id))->toBeNull()
        ->and(Comment::withTrashed()->find($this->root->id)?->trashed())->toBeTrue();
});

it('keeps the replies of a deleted root readable', function (): void {
    $this->root->delete();

    $thread = Comment::withTrashed()->roots()->with('replies')->sole();

    expect($thread->trashed())->toBeTrue()
        ->and($thread->replies->pluck('body')->all())->toBe(['Reply']);
});

it('reads a thread with a deleted root through the commented model', function (): void {
    $this->root->delete();

    $threads = $this->task->comments()->withTrashed()->roots()->with('replies')->get();

    expect($threads)->toHaveCount(1)
        ->and($threads->sole()->trashed())->toBeTrue()
        ->and($threads->sole()->replies->pluck('body')->all())->toBe(['Reply']);
});

it('restores a soft deleted comment', function (): void {
    $this->root->delete();

    $this->root->restore();

    expect(Comment::find($this->root->id))->not->toBeNull();
});

it('force deletes a root together with its replies, deleted ones included', function (): void {
    $deletedReply = $this->root->reply(body: 'Deleted reply');
    $deletedReply->delete();
    $other = $this->task->comment(body: 'Other thread');

    $this->root->forceDelete();

    expect(Comment::withTrashed()->pluck('id')->all())->toBe([$other->id]);
});

it('force deletes a trashed root and its replies', function (): void {
    $this->root->delete();

    Comment::withTrashed()->findOrFail($this->root->id)->forceDelete();

    expect(Comment::withTrashed()->count())->toBe(0);
});

it('force deletes a reply alone', function (): void {
    $this->reply->forceDelete();

    expect(Comment::withTrashed()->pluck('id')->all())->toBe([$this->root->id]);
});

it('removes the replies at the database level when a root row is deleted without the model', function (): void {
    Comment::query()->whereKey($this->root->id)->forceDelete();

    expect(Comment::withTrashed()->count())->toBe(0);
});
