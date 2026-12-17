<?php

declare(strict_types=1);

use Vimatech\Comments\Exceptions\InvalidCommentBody;
use Vimatech\Comments\Exceptions\InvalidCommentsConfiguration;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Task;

beforeEach(function (): void {
    $this->task = Task::create(['name' => 'Call Acme']);
});

it('refuses an empty or blank body', function (string $body): void {
    expect(fn () => $this->task->comment(body: $body))->toThrow(InvalidCommentBody::class);
    expect(Comment::query()->count())->toBe(0);
})->with([
    'empty' => '',
    'spaces' => '   ',
    'tabs and new lines' => "\t\n\r\n",
    'no-break space' => "\u{00A0}",
    'zero-width space' => "\u{200B}",
    'ideographic space' => "\u{3000}",
]);

it('refuses a body that is not valid UTF-8', function (): void {
    expect(fn () => $this->task->comment(body: "caf\xE9"))->toThrow(InvalidCommentBody::class, 'UTF-8');
});

it('accepts a body at the maximum length counted in characters', function (): void {
    $body = str_repeat('é', 10000);

    $this->task->comment(body: $body);

    expect(mb_strlen(Comment::query()->sole()->body))->toBe(10000);
});

it('refuses a body one character over the maximum', function (): void {
    expect(fn () => $this->task->comment(body: str_repeat('é', 10001)))
        ->toThrow(InvalidCommentBody::class, 'limited to 10000 characters, 10001 given');
});

it('reads the maximum length from the configuration', function (): void {
    config(['comments.max_body_length' => 5]);

    $this->task->comment(body: 'Short');

    expect(fn () => $this->task->comment(body: 'Longer'))->toThrow(InvalidCommentBody::class);
});

it('refuses a maximum length that is not a positive integer', function (mixed $max): void {
    config(['comments.max_body_length' => $max]);

    expect(fn () => $this->task->comment(body: 'Hello'))
        ->toThrow(InvalidCommentsConfiguration::class, 'comments.max_body_length');
})->with([0, -1, '100', null]);

it('applies the same rules when the body is edited', function (): void {
    $comment = $this->task->comment(body: 'First version.');

    expect(fn () => $comment->edit('   '))->toThrow(InvalidCommentBody::class);
    expect($comment->fresh()?->body)->toBe('First version.');
});
