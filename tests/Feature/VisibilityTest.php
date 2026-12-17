<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Vimatech\Comments\Events\CommentVisibilityChanged;
use Vimatech\Comments\Exceptions\CommentAttributeIsFixed;
use Vimatech\Comments\Exceptions\InvalidReply;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Visibility;

beforeEach(function (): void {
    $this->task = Task::create(['name' => 'Call Acme']);
});

it('returns only shared comments from sharedComments(), replies included', function (): void {
    $internal = $this->task->comment(body: 'Internal note');
    $internal->reply(body: 'Internal reply');
    $shared = $this->task->comment(body: 'Shared', visibility: Visibility::Shared);
    $sharedReply = $shared->reply(body: 'Shared reply');

    $read = $this->task->sharedComments()->get();

    expect($read->modelKeys())->toEqualCanonicalizing([$shared->id, $sharedReply->id])
        ->and($read->every(fn (Comment $comment) => $comment->visibility === Visibility::Shared))->toBeTrue();
});

it('keeps sharedComments() shared when the caller adds the other scopes', function (): void {
    $this->task->comment(body: 'Internal note');

    expect($this->task->sharedComments()->roots()->latestFirst()->get())->toBeEmpty()
        ->and($this->task->sharedComments()->internal()->get())->toBeEmpty();
});

it('eager loads sharedComments() without internal notes', function (): void {
    $this->task->comment(body: 'Internal note');
    $this->task->comment(body: 'Shared', visibility: Visibility::Shared);

    $loaded = Task::with('sharedComments')->sole()->sharedComments;

    expect($loaded->pluck('body')->all())->toBe(['Shared']);
});

it('returns every comment from comments()', function (): void {
    $this->task->comment(body: 'Internal note');
    $this->task->comment(body: 'Shared', visibility: Visibility::Shared);

    expect($this->task->comments()->count())->toBe(2);
});

it('filters by visibility with the internal and shared scopes', function (): void {
    $internal = $this->task->comment(body: 'Internal note');
    $shared = $this->task->comment(body: 'Shared', visibility: Visibility::Shared);

    expect(Comment::internal()->sole()->is($internal))->toBeTrue()
        ->and(Comment::shared()->sole()->is($shared))->toBeTrue();
});

it('changes the visibility of the whole thread, deleted replies included', function (): void {
    $root = $this->task->comment(body: 'Root');
    $reply = $root->reply(body: 'Reply');
    $deletedReply = $root->reply(body: 'Deleted reply');
    $deletedReply->delete();

    $root->changeVisibility(Visibility::Shared);

    expect($root->visibility)->toBe(Visibility::Shared)
        ->and(Comment::withTrashed()->pluck('visibility')->unique()->all())->toBe([Visibility::Shared]);
});

it('leaves other threads alone when a thread changes visibility', function (): void {
    $root = $this->task->comment(body: 'Root');
    $other = $this->task->comment(body: 'Other root');

    $root->changeVisibility(Visibility::Shared);

    expect($other->fresh()?->visibility)->toBe(Visibility::Internal);
});

it('dispatches CommentVisibilityChanged with the previous visibility', function (): void {
    Event::fake([CommentVisibilityChanged::class]);
    $root = $this->task->comment(body: 'Root');

    $root->changeVisibility(Visibility::Shared);

    Event::assertDispatched(
        CommentVisibilityChanged::class,
        fn (CommentVisibilityChanged $event) => $event->root->is($root) && $event->previous === Visibility::Internal,
    );
});

it('dispatches nothing when the visibility does not change', function (): void {
    Event::fake([CommentVisibilityChanged::class]);
    $root = $this->task->comment(body: 'Root');

    $root->changeVisibility(Visibility::Internal);

    Event::assertNotDispatched(CommentVisibilityChanged::class);
});

it('refuses to change the visibility of a reply', function (): void {
    $reply = $this->task->comment(body: 'Root')->reply(body: 'Reply');

    expect(fn () => $reply->changeVisibility(Visibility::Shared))->toThrow(InvalidReply::class);
    expect(Comment::shared()->count())->toBe(0);
});

it('refuses a visibility change through save()', function (): void {
    $root = $this->task->comment(body: 'Root');
    $root->visibility = Visibility::Shared;

    expect(fn () => $root->save())->toThrow(CommentAttributeIsFixed::class, 'changeVisibility()');
    expect(Comment::shared()->count())->toBe(0);
});
