<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Vimatech\Comments\Events\CommentCreated;
use Vimatech\Comments\Events\CommentDeleted;
use Vimatech\Comments\Events\CommentForceDeleted;
use Vimatech\Comments\Events\CommentRestored;
use Vimatech\Comments\Events\CommentUpdated;
use Vimatech\Comments\Events\CommentVisibilityChanged;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Visibility;

beforeEach(function (): void {
    $this->task = Task::create(['name' => 'Call Acme']);
    $this->comment = $this->task->comment(body: 'First version.');
    $this->trashed = $this->task->comment(body: 'Trashed');
    $this->trashed->delete();

    $this->dispatched = [];
    Event::listen(
        [CommentCreated::class, CommentUpdated::class, CommentDeleted::class, CommentRestored::class, CommentForceDeleted::class, CommentVisibilityChanged::class],
        function (object $event): void {
            $this->dispatched[] = $event::class;
        },
    );
});

dataset('writes', [
    'create' => [CommentCreated::class, fn (Task $task, Comment $comment, Comment $trashed) => $task->comment(body: 'New')],
    'reply' => [CommentCreated::class, fn (Task $task, Comment $comment, Comment $trashed) => $comment->reply(body: 'Reply')],
    'edit' => [CommentUpdated::class, fn (Task $task, Comment $comment, Comment $trashed) => $comment->edit('Second version.')],
    'delete' => [CommentDeleted::class, fn (Task $task, Comment $comment, Comment $trashed) => $comment->delete()],
    'restore' => [CommentRestored::class, fn (Task $task, Comment $comment, Comment $trashed) => $trashed->restore()],
    'force delete' => [CommentForceDeleted::class, fn (Task $task, Comment $comment, Comment $trashed) => $comment->forceDelete()],
    'change visibility' => [CommentVisibilityChanged::class, fn (Task $task, Comment $comment, Comment $trashed) => $comment->changeVisibility(Visibility::Public)],
]);

it('dispatches exactly one event for each write', function (string $event, Closure $write): void {
    $write($this->task, $this->comment, $this->trashed);

    expect($this->dispatched)->toBe([$event]);
})->with('writes');

it('dispatches the event only once the transaction commits', function (string $event, Closure $write): void {
    DB::transaction(function () use ($write): void {
        $write($this->task, $this->comment, $this->trashed);

        expect($this->dispatched)->toBe([]);
    });

    expect($this->dispatched)->toBe([$event]);
})->with('writes');

it('dispatches nothing for a write that is rolled back', function (string $event, Closure $write): void {
    try {
        DB::transaction(function () use ($write): void {
            $write($this->task, $this->comment, $this->trashed);

            throw new RuntimeException('rolled back by the caller');
        });
    } catch (RuntimeException) {
    }

    expect($this->dispatched)->toBe([]);
})->with('writes');

it('dispatches one force deleted event per comment of the thread', function (): void {
    $this->comment->reply(body: 'Reply');
    $this->dispatched = [];

    $this->comment->forceDelete();

    expect($this->dispatched)->toBe([CommentForceDeleted::class, CommentForceDeleted::class]);
});

it('carries the previous body on CommentUpdated', function (): void {
    Event::fake([CommentUpdated::class]);

    $this->comment->edit('Second version.');

    Event::assertDispatched(CommentUpdated::class, fn (CommentUpdated $event) => $event->previousBody === 'First version.'
        && $event->comment->body === 'Second version.');
});

it('dispatches nothing for a refused write', function (): void {
    try {
        $this->task->comment(body: ' ');
    } catch (Throwable) {
    }

    expect($this->dispatched)->toBe([]);
});
