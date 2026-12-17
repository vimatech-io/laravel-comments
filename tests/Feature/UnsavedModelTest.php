<?php

declare(strict_types=1);

use Vimatech\Comments\Exceptions\UnsavedModel;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Tests\Fixtures\User;
use Vimatech\Comments\Tests\Fixtures\Workspace;

beforeEach(function (): void {
    $this->task = Task::create(['name' => 'Call Acme']);
});

it('refuses a comment on a model that was never saved', function (): void {
    expect(fn () => (new Task(['name' => 'Draft']))->comment(body: 'Hello'))
        ->toThrow(UnsavedModel::class, 'commentable');
    expect(Comment::query()->count())->toBe(0);
});

it('refuses an author that was never saved', function (): void {
    expect(fn () => $this->task->comment(body: 'Hello', author: new User(['name' => 'John'])))
        ->toThrow(UnsavedModel::class, 'author');
    expect(Comment::query()->count())->toBe(0);
});

it('refuses a tenant that was never saved', function (): void {
    expect(fn () => $this->task->comment(body: 'Hello', tenant: new Workspace(['name' => 'Acme'])))
        ->toThrow(UnsavedModel::class, 'tenant');
    expect(Comment::query()->count())->toBe(0);
});

it('refuses a reply whose author was never saved', function (): void {
    $root = $this->task->comment(body: 'Root');

    expect(fn () => $root->reply(body: 'Reply', author: new User(['name' => 'John'])))
        ->toThrow(UnsavedModel::class, 'author');
    expect(Comment::query()->count())->toBe(1);
});

it('refuses to filter by a model that was never saved', function (Closure $filter, string $morph): void {
    $this->task->comment(body: 'System note');

    expect(fn () => $filter()->get())->toThrow(UnsavedModel::class, $morph);
})->with([
    'tenant' => [fn () => Comment::forTenant(new Workspace), 'tenant'],
    'author' => [fn () => Comment::byAuthor(new User), 'author'],
    'commented model' => [fn () => Comment::forCommentable(new Task), 'commentable'],
]);
