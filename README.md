# Comments and internal notes for Laravel

[![CI](https://github.com/vimatech-io/laravel-comments/actions/workflows/ci.yml/badge.svg)](https://github.com/vimatech-io/laravel-comments/actions/workflows/ci.yml)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/vimatech/laravel-comments.svg)](https://packagist.org/packages/vimatech/laravel-comments)
[![Total Downloads](https://img.shields.io/packagist/dt/vimatech/laravel-comments.svg)](https://packagist.org/packages/vimatech/laravel-comments)
[![License](https://img.shields.io/packagist/l/vimatech/laravel-comments.svg)](https://packagist.org/packages/vimatech/laravel-comments)

Add comments and internal notes to any Eloquent model, in one table.

A note is a comment that only your team sees. A public comment is one your customer can see too.

## Why Laravel Comments?

Most apps need people to write something about a record: a note on a lead, a question on an order, a reply on a ticket. Some of that text is for the team only, and some is for the customer. It is the same thing either way: a text, written by someone, about a record.

This package stores all of it in one table. Every comment is internal unless you say otherwise, so a forgotten argument never shows a note to a customer. When something changes, you get an event, and you build notifications or mentions on top.

It does not decide who may read or write a comment. Your policies do that.

## Features

| Feature | Supported |
|---|---|
| Comments on any Eloquent model | Yes |
| Internal notes and public comments | Yes |
| Replies, one level deep | Yes |
| Optional tenant | Yes |
| Integer, UUID and ULID keys | Yes |
| "Edited" marker | Yes |
| Soft deletes | Yes |
| Events after the transaction commits | Yes |
| Authorization | No. Use your own policies |
| Mentions, notifications, reactions, attachments | No. Build them from the events |
| Markdown or HTML rendering | No |
| HTTP routes and UI | No |

## Requirements

- PHP 8.3, 8.4 or 8.5
- Laravel 12 or 13

## Installation

```bash
composer require vimatech/laravel-comments
php artisan vendor:publish --tag=comments-config
php artisan vendor:publish --tag=comments-migrations
```

If your models use UUID or ULID keys, set `morph_key_type` in `config/comments.php` now (see [Key types](#key-types)). Then run the migration:

```bash
php artisan migrate
```

## Quick start

Add the `HasComments` trait to the model people write about:

```php
use Vimatech\Comments\Concerns\HasComments;

class Project extends Model
{
    use HasComments;
}
```

Write a note, a public comment, and a reply:

```php
use Vimatech\Comments\Visibility;

$project = Project::create(['name' => 'Acme website']);
$john = User::where('email', 'john@example.com')->first();
$jane = User::where('email', 'jane@example.com')->first();

// Internal by default: only your team should see it.
$note = $project->comment(body: 'Budget is tight, call before Friday.', author: $john);

// Public: your customer may see it.
$question = $project->comment(
    body: 'Can you send the logo files?',
    author: $john,
    visibility: Visibility::Public,
);

// A reply joins the thread of the comment it answers.
$question->reply(body: 'Sent this morning.', author: $jane);
```

Read them back:

```php
// Everything, for your team
$project->comments()->roots()->latestFirst()->with('replies')->get();

// Public comments only, for your customer
$project->publicComments()->roots()->latestFirst()->with('replies')->get();
```

## Writing comments

`comment()` is the one way to write a comment on a model. Every argument has a name:

```php
$project->comment(
    body: 'Called, no answer.',
    author: $user,                    // optional: null means a system comment
    visibility: Visibility::Internal, // optional: Internal is the default
    tenant: $workspace,               // optional: see Tenants
);
```

The body is stored exactly as you give it. The package never trims, escapes or rewrites it. It refuses a body that is:

- empty, or only whitespace (including invisible characters such as a zero-width space),
- not valid UTF-8,
- longer than `max_body_length` characters (10,000 by default, counted with `mb_strlen`).

### Replies

```php
$comment->reply(body: 'Done.', author: $user);
```

Threads are one level deep. A reply to a reply joins the same root, so every thread is a root and a flat list of replies.

A reply takes the commented model, the tenant and the visibility of its root. You cannot give it others: a reply in an internal thread is internal. Replying to a deleted comment, or inside the thread of a deleted root, throws `InvalidReply`.

## Visibility

There are two values, in the `Visibility` enum:

- `Visibility::Internal`: a note for your team. The default.
- `Visibility::Public`: a comment your customer may see.

Public does not mean open to everyone on the internet. It means the comment may leave your team. Your application still decides who reads it.

On the customer-facing path, always read with `publicComments()`. It can only return public comments:

```php
$project->publicComments()->get();
```

`comments()` returns everything, internal notes included. Use it only where the reader may see notes.

If you add an OR condition to a relation, wrap it in a closure, as with any Eloquent relation. A bare `orWhere()` escapes the relation's own conditions, including the visibility one:

```php
$project->publicComments()->where(fn ($query) => $query->where(...)->orWhere(...));
```

### Changing visibility

Visibility belongs to the whole thread. Change it on the root, with its own method:

```php
$root->changeVisibility(Visibility::Public);
```

The root and all its replies change in one statement, deleted replies included. Calling it on a reply throws `InvalidReply`. Setting `visibility` and calling `save()` throws `CommentAttributeIsFixed`.

## Reading comments

The package adds no global scope: you choose what to read. These scopes work on `Comment` and on the `comments()` and `publicComments()` relations:

```php
use Vimatech\Comments\Models\Comment;

Comment::internal();                  // internal notes
Comment::public();                    // public comments
Comment::forTenant($workspace);
Comment::forCommentable($project);
Comment::byAuthor($user);
Comment::roots();                     // no replies
Comment::latestFirst();               // newest first

$comment->replies;    // the replies of a root
$comment->parent;     // the root of a reply
$comment->commentable;
$comment->author;     // null for a system comment
$comment->tenant;
```

### Deleted comments in a thread

Deleting a root keeps its replies. To show the thread with a placeholder where the root was, include deleted roots:

```php
$threads = $project->comments()->withTrashed()->roots()->with('replies')->get();

foreach ($threads as $thread) {
    $thread->trashed(); // true: show "This comment was deleted" instead of the body
}
```

## Tenants

A tenant is the model a comment belongs to in a multi-tenant app, such as a workspace or a team. It is optional.

You can pass it each time with `tenant:`. Or let the commented model give it, by implementing `ProvidesCommentTenant`:

```php
use Vimatech\Comments\Contracts\ProvidesCommentTenant;

class Project extends Model implements ProvidesCommentTenant
{
    use HasComments;

    public function commentTenant(): ?Model
    {
        return $this->workspace;
    }
}
```

The tenant from `commentTenant()` is used on every write, including `$project->comments()->create([...])`. If you also pass a different tenant, `CommentTenantConflict` is thrown.

### Requiring a tenant

Set `require_tenant` to `true` to refuse any comment without a tenant. It throws `CommentHasNoTenant`.

## Editing

```php
$comment->edit('Called, they will call back on Monday.');
```

Only the body can change. Editing sets `edited_at`, so you can show "edited". Saving the same text changes nothing.

The commented model, the tenant, the author and the parent are fixed once the comment exists. Changing one throws `CommentAttributeIsFixed`.

## Deleting

```php
$comment->delete();       // soft delete
$comment->restore();
$comment->forceDelete();  // removes it for good
```

A soft deleted root keeps its replies readable. Force deleting a root also removes all its replies, deleted ones included. Force deleting a reply removes only that reply.

Comments are not deleted when the commented model is deleted. Delete them yourself if you need to.

## Events

| Event | When | Properties |
|---|---|---|
| `CommentCreated` | A comment or a reply is written | `$comment` |
| `CommentUpdated` | The body is edited | `$comment`, `$previousBody` |
| `CommentVisibilityChanged` | A thread changes visibility | `$root`, `$previous` |
| `CommentDeleted` | A comment is soft deleted | `$comment` |
| `CommentRestored` | A comment is restored | `$comment` |
| `CommentForceDeleted` | A comment is removed for good, once per comment of the thread | `$comment` |

All events are in `Vimatech\Comments\Events`. They are dispatched after the database transaction commits. If it rolls back, no event is dispatched. A refused write dispatches nothing.

## Authorization and output

The package does not check who may read, write, edit or delete a comment. Check that in your policies before you call it. For example, only authors may edit their own comments, and only team members may read `comments()`.

The body is raw user input. Escape it when you display it (Blade's `{{ }}` does that), or pass it through your own Markdown or HTML sanitizer.

## Errors

Every exception of the package extends `Vimatech\Comments\Exceptions\CommentsException`.

| Exception | Thrown when |
|---|---|
| `InvalidCommentBody` | The body is empty, blank, not UTF-8 or too long |
| `InvalidReply` | The parent does not exist or is deleted, a reply differs from its root, or `changeVisibility()` is called on a reply |
| `CommentAttributeIsFixed` | The commented model, tenant, author, parent or visibility is changed through `save()` |
| `CommentHasNoTenant` | `require_tenant` is on and the comment has no tenant |
| `CommentTenantConflict` | The tenant given differs from the one `commentTenant()` returns |
| `MorphKeyTypeMismatch` | A model's key does not match `morph_key_type` |
| `InvalidCommentsConfiguration` | A value in `config/comments.php` is invalid |

These rules apply to every write that goes through the `Comment` model. A query builder update, such as `Comment::query()->update([...])`, skips them, as it skips all Eloquent model events.

## Configuration

```php
// config/comments.php

return [
    // Comment, or a class that extends it. Anything else is refused.
    'models' => [
        'comment' => \Vimatech\Comments\Models\Comment::class,
    ],

    'tables' => [
        'comments' => 'comments',
    ],

    // 'int', 'uuid' or 'ulid'. Read by the migration.
    'morph_key_type' => 'int',

    // Refuse a comment that has no tenant.
    'require_tenant' => false,

    // Maximum body length, in characters.
    'max_body_length' => 10000,
];
```

### Key types

The commented model, the author and the tenant are stored as polymorphic relations. `morph_key_type` sets the type of their `*_id` columns: `int` (the default), `uuid` or `ulid`. The migration reads it, so set it before you migrate.

One value covers all three relations. If your users have integer keys and your projects have UUID keys, edit the published migration so each `*_id` column matches its model.

A model whose key does not match `morph_key_type` is refused with `MorphKeyTypeMismatch`, so a wrong setting fails on the first write instead of storing bad keys.

### Custom model

To add relations or methods, extend the model and point the config at it:

```php
use Vimatech\Comments\Models\Comment;

class ProjectComment extends Comment
{
    // ...
}
```

```php
'models' => ['comment' => ProjectComment::class],
```

A class that does not extend `Comment` is refused with `InvalidCommentsConfiguration`.

## Testing

```bash
composer test
composer analyse
composer format
```

## Changelog

See [CHANGELOG.md](https://github.com/vimatech-io/laravel-comments/blob/main/CHANGELOG.md).

## Contributing

Contributions are welcome. Run `composer test`, `composer analyse` and `composer format` before you open a pull request. See [CONTRIBUTING](https://github.com/vimatech-io/laravel-comments/blob/main/CONTRIBUTING.md).

## Security

Do not open a public issue for a vulnerability. Follow the [security policy](https://github.com/vimatech-io/laravel-comments/blob/main/SECURITY.md).

## License

MIT. See the [license file](https://github.com/vimatech-io/laravel-comments/blob/main/LICENSE).

## Credits

Built and maintained by [Vimatech](https://vimatech.io).
Created by [Adel Zemzemi](https://adelzemzemi.com/?utm_source=github&utm_medium=package&utm_campaign=laravel-comments), Senior Laravel Consultant for SaaS.
