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

it('returns only public comments from publicComments(), replies included', function (): void {
    $internal = $this->task->comment(body: 'Internal note');
    $internal->reply(body: 'Internal reply');
    $public = $this->task->comment(body: 'Public', visibility: Visibility::Public);
    $publicReply = $public->reply(body: 'Public reply');

    $read = $this->task->publicComments()->get();

    expect($read->modelKeys())->toEqualCanonicalizing([$public->id, $publicReply->id])
        ->and($read->every(fn (Comment $comment) => $comment->visibility === Visibility::Public))->toBeTrue();
});

it('keeps publicComments() public when the caller adds the other scopes', function (): void {
    $this->task->comment(body: 'Internal note');

    expect($this->task->publicComments()->roots()->latestFirst()->get())->toBeEmpty()
        ->and($this->task->publicComments()->internal()->get())->toBeEmpty();
});

it('eager loads publicComments() without internal notes', function (): void {
    $this->task->comment(body: 'Internal note');
    $this->task->comment(body: 'Public', visibility: Visibility::Public);

    $loaded = Task::with('publicComments')->sole()->publicComments;

    expect($loaded->pluck('body')->all())->toBe(['Public']);
});

it('returns every comment from comments()', function (): void {
    $this->task->comment(body: 'Internal note');
    $this->task->comment(body: 'Public', visibility: Visibility::Public);

    expect($this->task->comments()->count())->toBe(2);
});

it('filters by visibility with the internal and public scopes', function (): void {
    $internal = $this->task->comment(body: 'Internal note');
    $public = $this->task->comment(body: 'Public', visibility: Visibility::Public);

    expect(Comment::internal()->sole()->is($internal))->toBeTrue()
        ->and(Comment::public()->sole()->is($public))->toBeTrue();
});

it('changes the visibility of the whole thread, deleted replies included', function (): void {
    $root = $this->task->comment(body: 'Root');
    $reply = $root->reply(body: 'Reply');
    $deletedReply = $root->reply(body: 'Deleted reply');
    $deletedReply->delete();

    $root->changeVisibility(Visibility::Public);

    expect($root->visibility)->toBe(Visibility::Public)
        ->and(Comment::withTrashed()->pluck('visibility')->unique()->all())->toBe([Visibility::Public]);
});

it('leaves other threads alone when a thread changes visibility', function (): void {
    $root = $this->task->comment(body: 'Root');
    $other = $this->task->comment(body: 'Other root');

    $root->changeVisibility(Visibility::Public);

    expect($other->fresh()?->visibility)->toBe(Visibility::Internal);
});

it('dispatches CommentVisibilityChanged with the previous visibility', function (): void {
    Event::fake([CommentVisibilityChanged::class]);
    $root = $this->task->comment(body: 'Root');

    $root->changeVisibility(Visibility::Public);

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

    expect(fn () => $reply->changeVisibility(Visibility::Public))->toThrow(InvalidReply::class);
    expect(Comment::public()->count())->toBe(0);
});

it('refuses a visibility change through save()', function (): void {
    $root = $this->task->comment(body: 'Root');
    $root->visibility = Visibility::Public;

    expect(fn () => $root->save())->toThrow(CommentAttributeIsFixed::class, 'changeVisibility()');
    expect(Comment::public()->count())->toBe(0);
});
