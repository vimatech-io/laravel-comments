<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Vimatech\Comments\Exceptions\InvalidCommentsConfiguration;
use Vimatech\Comments\Exceptions\MorphKeyTypeMismatch;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Support\MorphKeyType;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Tests\Fixtures\UlidProject;
use Vimatech\Comments\Tests\Fixtures\UlidUser;
use Vimatech\Comments\Tests\Fixtures\User;
use Vimatech\Comments\Tests\Fixtures\UuidProject;
use Vimatech\Comments\Tests\Fixtures\UuidUser;

function migrateCommentsWithKeyType(string $type): void
{
    config(['comments.morph_key_type' => $type]);
    commentsMigration()->down();
    commentsMigration()->up();
}

dataset('string keys', [
    'uuid' => ['uuid', UuidProject::class, UuidUser::class],
    'ulid' => ['ulid', UlidProject::class, UlidUser::class],
]);

it('stores and reads comments on models with string keys', function (string $type, string $project, string $user): void {
    migrateCommentsWithKeyType($type);
    $commentable = $project::create(['name' => 'Website']);
    $author = $user::create(['name' => 'John']);

    $comment = $commentable->comment(body: 'Hello', author: $author, tenant: $author);
    $comment->reply(body: 'Reply', author: $author);

    $stored = Comment::roots()->sole();
    expect($stored->commentable->is($commentable))->toBeTrue()
        ->and($stored->author?->is($author))->toBeTrue()
        ->and(Comment::forCommentable($commentable)->count())->toBe(2)
        ->and(Comment::byAuthor($author)->count())->toBe(2)
        ->and(Comment::forTenant($author)->count())->toBe(2)
        ->and($commentable->comments()->count())->toBe(2);
})->with('string keys');

it('builds the key columns from the configured type', function (string $type, string $project): void {
    migrateCommentsWithKeyType($type);

    foreach (['tenant_id', 'commentable_id', 'author_id'] as $column) {
        expect(Schema::getColumnType('comments', $column))->not->toBe('integer');
    }
})->with('string keys');

it('refuses a model whose key does not match the configured type', function (): void {
    $project = UuidProject::create(['name' => 'Website']);

    expect(fn () => $project->comment(body: 'Hello'))
        ->toThrow(MorphKeyTypeMismatch::class, "comments.morph_key_type is 'int'");
});

it('refuses an integer-keyed author when the configured type is uuid', function (): void {
    migrateCommentsWithKeyType('uuid');
    $project = UuidProject::create(['name' => 'Website']);

    expect(fn () => $project->comment(body: 'Hello', author: User::create(['name' => 'John'])))
        ->toThrow(MorphKeyTypeMismatch::class, 'author');
});

it('refuses an integer-keyed commented model when the configured type is ulid', function (): void {
    migrateCommentsWithKeyType('ulid');

    expect(fn () => Task::create(['name' => 'Call Acme'])->comment(body: 'Hello'))
        ->toThrow(MorphKeyTypeMismatch::class, 'commentable');
});

it('refuses an unknown key type in the migration', function (): void {
    config(['comments.morph_key_type' => 'string']);

    expect(fn () => commentsMigration()->up())->toThrow(InvalidCommentsConfiguration::class, 'comments.morph_key_type');
});

it('refuses an integer key that is not exactly a positive bigint', function (mixed $key): void {
    expect(MorphKeyType::Int->accepts($key))->toBeFalse();
})->with([
    'trailing new line' => "5\n",
    'leading zero' => '05',
    'sign' => '+5',
    'one above the largest bigint' => '9223372036854775808',
    'far above the largest bigint' => '18446744073709551616',
    'zero' => 0,
]);

it('accepts the largest bigint key', function (): void {
    expect(MorphKeyType::Int->accepts('9223372036854775807'))->toBeTrue()
        ->and(MorphKeyType::Int->accepts(PHP_INT_MAX))->toBeTrue();
});
