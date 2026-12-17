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
    'Hangul filler' => "\u{3164}",
    'Hangul choseong filler' => "\u{115F}",
    'halfwidth Hangul filler' => "\u{FFA0}",
    'Braille blank' => "\u{2800}\u{2800}",
    'combining grapheme joiner' => "\u{034F}",
    'variation selector' => "\u{FE0F}",
    'Mongolian variation selector' => "\u{180B}",
    'tag characters' => "\u{E0020}\u{E007F}",
]);

it('accepts text next to characters that render blank', function (string $body): void {
    $this->task->comment(body: $body);

    expect(Comment::query()->sole()->body)->toBe($body);
})->with([
    'emoji with a variation selector' => "\u{2764}\u{FE0F}",
    'Hangul filler before a word' => "\u{3164}Hello",
]);

it('refuses a body with a NUL byte', function (): void {
    expect(fn () => $this->task->comment(body: "Hello\0world"))->toThrow(InvalidCommentBody::class, 'NUL');
    expect(Comment::query()->count())->toBe(0);
});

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
