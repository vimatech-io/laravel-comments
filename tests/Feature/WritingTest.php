<?php

declare(strict_types=1);

use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Tests\Fixtures\User;
use Vimatech\Comments\Visibility;

beforeEach(function (): void {
    $this->task = Task::create(['name' => 'Call Acme']);
    $this->author = User::create(['name' => 'John']);
});

it('stores a comment on the commented model with its author', function (): void {
    $comment = $this->task->comment(body: 'Called, no answer.', author: $this->author);

    $stored = Comment::query()->sole();

    expect($stored->is($comment))->toBeTrue()
        ->and($stored->commentable->is($this->task))->toBeTrue()
        ->and($stored->author?->is($this->author))->toBeTrue()
        ->and($stored->parent_id)->toBeNull()
        ->and($stored->edited_at)->toBeNull();
});

it('makes a comment internal when no visibility is given', function (): void {
    $comment = $this->task->comment(body: 'Budget is tight.');

    expect($comment->visibility)->toBe(Visibility::Internal)
        ->and(Comment::query()->sole()->visibility)->toBe(Visibility::Internal);
});

it('defaults the column to internal for a row written without the model', function (): void {
    Comment::query()->insert([
        'commentable_type' => $this->task->getMorphClass(),
        'commentable_id' => $this->task->getKey(),
        'body' => 'Inserted by hand.',
    ]);

    expect(Comment::query()->sole()->visibility)->toBe(Visibility::Internal);
});

it('makes a comment written through the model internal when no visibility is set', function (): void {
    $comment = new Comment(['body' => 'Written by hand.']);
    $comment->commentable()->associate($this->task);
    $comment->save();

    expect($comment->fresh()?->visibility)->toBe(Visibility::Internal);
});

it('stores a public comment when asked', function (): void {
    $comment = $this->task->comment(body: 'See you Monday.', visibility: Visibility::Public);

    expect($comment->fresh()?->visibility)->toBe(Visibility::Public);
});

it('stores a comment without an author', function (): void {
    $comment = $this->task->comment(body: 'Reminder sent.');

    expect($comment->fresh()?->author)->toBeNull()
        ->and($comment->author_type)->toBeNull();
});

it('stores the body exactly as given', function (): void {
    $body = "  <b>Bold</b> & \"quoted\"\n\n\tindented  ";

    $this->task->comment(body: $body);

    expect(Comment::query()->sole()->body)->toBe($body);
});
