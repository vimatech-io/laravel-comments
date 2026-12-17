<?php

declare(strict_types=1);

use Vimatech\Comments\Exceptions\InvalidReply;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Project;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Tests\Fixtures\User;
use Vimatech\Comments\Tests\Fixtures\Workspace;
use Vimatech\Comments\Visibility;

beforeEach(function (): void {
    $this->workspace = Workspace::create(['name' => 'Acme']);
    $this->project = Project::create(['name' => 'Website', 'workspace_id' => $this->workspace->id]);
    $this->author = User::create(['name' => 'John']);
    $this->root = $this->project->comment(body: 'Root', visibility: Visibility::Public);
});

it('attaches a reply to its root with its own author', function (): void {
    $reply = $this->root->reply(body: 'Reply', author: $this->author);

    expect($reply->parent?->is($this->root))->toBeTrue()
        ->and($reply->author?->is($this->author))->toBeTrue()
        ->and($this->root->replies()->sole()->is($reply))->toBeTrue();
});

it('gives a reply the commented model, the tenant and the visibility of its root', function (): void {
    $reply = $this->root->reply(body: 'Reply')->fresh();

    expect($reply?->commentable->is($this->project))->toBeTrue()
        ->and($reply?->tenant?->is($this->workspace))->toBeTrue()
        ->and($reply?->visibility)->toBe(Visibility::Public);
});

it('keeps a reply internal when its root is internal', function (): void {
    $root = $this->project->comment(body: 'Internal root');

    expect($root->reply(body: 'Reply')->visibility)->toBe(Visibility::Internal);
});

it('attaches a reply to a reply to the same root', function (): void {
    $reply = $this->root->reply(body: 'First');

    $nested = $reply->reply(body: 'Second');

    expect($nested->parent_id)->toBe($this->root->id)
        ->and($this->root->replies()->count())->toBe(2);
});

it('treats a comment written through the replies relation as a reply', function (): void {
    $reply = $this->root->replies()->create(['body' => 'Reply']);

    expect($reply->fresh()?->tenant?->is($this->workspace))->toBeTrue()
        ->and($reply->visibility)->toBe(Visibility::Public);
});

it('refuses a reply to a deleted root', function (): void {
    $this->root->delete();

    expect(fn () => $this->root->reply(body: 'Too late'))->toThrow(InvalidReply::class);
    expect(Comment::withTrashed()->count())->toBe(1);
});

it('refuses a reply to a deleted reply', function (): void {
    $reply = $this->root->reply(body: 'First');
    $reply->delete();

    expect(fn () => $reply->reply(body: 'Too late'))->toThrow(InvalidReply::class);
});

it('refuses a reply to a live reply whose root is deleted', function (): void {
    $reply = $this->root->reply(body: 'First');
    $this->root->delete();

    expect(fn () => $reply->reply(body: 'Too late'))->toThrow(InvalidReply::class);
});

it('refuses a reply to a comment that was never saved', function (): void {
    expect(fn () => (new Comment)->reply(body: 'Hello'))->toThrow(InvalidReply::class);
});

it('refuses a reply to a comment that does not exist', function (): void {
    $reply = new Comment(['body' => 'Hello']);
    $reply->parent_id = 999;

    expect(fn () => $reply->save())->toThrow(InvalidReply::class, '999');
});

it('refuses a reply written by hand with a visibility other than its root', function (): void {
    $root = $this->project->comment(body: 'Internal root');

    $reply = new Comment(['body' => 'Hello']);
    $reply->parent_id = $root->id;
    $reply->visibility = Visibility::Public;

    expect(fn () => $reply->save())->toThrow(InvalidReply::class, 'visibility');
    expect($root->replies()->count())->toBe(0);
});

it('refuses a reply written by hand on another commented model', function (): void {
    $reply = new Comment(['body' => 'Hello']);
    $reply->parent_id = $this->root->id;
    $reply->commentable()->associate(Task::create(['name' => 'Other']));

    expect(fn () => $reply->save())->toThrow(InvalidReply::class, 'commentable_type');
});

it('refuses a reply written by hand in another tenant', function (): void {
    $reply = new Comment(['body' => 'Hello']);
    $reply->parent_id = $this->root->id;
    $reply->tenant()->associate(Workspace::create(['name' => 'Globex']));

    expect(fn () => $reply->save())->toThrow(InvalidReply::class, 'tenant_id');
});
