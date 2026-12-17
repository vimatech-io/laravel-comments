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

It does not decide who may read or write a comment. Your policies do that. Read [What the package does not protect](#what-the-package-does-not-protect) before you build on it.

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
$project->publicComments()->roots()->latestFirst()->with('publicReplies')->get();
```

On the customer path, load `publicReplies`, never `replies`. See [Visibility](#visibility).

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

- empty, or only whitespace,
- made only of characters that render as nothing, such as a zero-width space, a Hangul filler or a blank Braille pattern,
- not valid UTF-8,
- holding a NUL byte,
- longer than `max_body_length` characters (10,000 by default, counted with `mb_strlen`).

### Replies

```php
$comment->reply(body: 'Done.', author: $user);
```

Threads are one level deep. A reply to a reply joins the same root, so every thread is a root and a flat list of replies.

A reply takes the commented model, the tenant and the visibility of its root. You cannot give it others: a reply in an internal thread is internal. Replying to a deleted comment, or inside the thread of a deleted root, throws `InvalidReply`.

Every way of writing a reply checks the root and inserts the reply in one transaction: `reply()`, `$root->replies()->create([...])`, or a new `Comment` with a `parent_id` and `save()`. A reply written while the thread changes visibility ends up with the new visibility.

## Visibility

There are two values, in the `Visibility` enum:

- `Visibility::Internal`: a note for your team. The default.
- `Visibility::Public`: a comment your customer may see.

Public does not mean open to everyone on the internet. It means the comment may leave your team. Your application still decides who reads it.

On the customer-facing path, always read with `publicComments()`, and load replies with `publicReplies`:

```php
$project->publicComments()->roots()->latestFirst()->with('publicReplies')->get();
```

`publicComments()`, the `public()` scope and `publicReplies` check each comment's own visibility. `publicComments()` and `public()` also check that the root of a reply is public. So the customer path stays right even if a write that skips the package's rules left a thread half internal and half public.

`comments()` and `replies` return everything, internal notes included. Use them only where the reader may see notes.

If you add an OR condition to a relation, wrap it in a closure, as with any Eloquent relation. A bare `orWhere()` escapes the relation's own conditions, including the visibility one. `when()` passes the query itself to your closure, so an `orWhere()` inside it escapes the same way:

```php
// Wrong: returns internal notes that match the second condition.
$project->publicComments()->when($search, fn ($query) => $query->where(...)->orWhere(...));

// Right: the OR stays inside its own group.
$project->publicComments()->when($search, fn ($query) => $query->where(fn ($query) => $query->where(...)->orWhere(...)));
```

### Changing visibility

Visibility belongs to the whole thread. Change it on the root, with its own method:

```php
$root->changeVisibility(Visibility::Public);
```

The root and all its replies change in one statement, deleted replies included. Calling it on a reply throws `InvalidReply`. Setting `visibility` and calling `save()` throws `CommentAttributeIsFixed`.

### Replies written at the same moment

A reply and a visibility change on the same thread wait for each other. The reply always ends up with the visibility of its thread. This is tested on MySQL and PostgreSQL.

#### On MariaDB 11.8 and later

`innodb_snapshot_isolation` is on by default. When a reply and a visibility change hit the same thread at the same moment, one of them can fail with a database error instead of waiting. Nothing is written by the call that fails, so retry it. The race tests run on MySQL and PostgreSQL in CI, not on MariaDB.

## Reading comments

The package adds no global scope: you choose what to read. These scopes work on `Comment` and on the `comments()` and `publicComments()` relations:

```php
use Vimatech\Comments\Models\Comment;

Comment::internal();                  // internal notes
Comment::public();                    // public comments in a public thread
Comment::forTenant($workspace);
Comment::forCommentable($project);
Comment::byAuthor($user);
Comment::roots();                     // no replies
Comment::latestFirst();               // newest first

$comment->replies;        // every reply of a root, for your team
$comment->publicReplies;  // the public replies of a root, for your customer
$comment->parent;         // the root of a reply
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

That check only exists when the commented model provides a tenant. If it does not implement `ProvidesCommentTenant`, or its `commentTenant()` returns null, the tenant you pass is stored as it is. The package cannot tell whether it is the right one, so check it in your own code.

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

### Queued listeners

A queued listener receives the comment by its key, not as a copy, so the body does not travel through your queue. The comment is read again from the database when the listener runs:

- the listener sees the comment as it is then, not as it was when the event fired,
- a soft deleted comment is still found,
- if the comment was force deleted in between, the listener fails with `ModelNotFoundException`.

Two values are stored in your queue as they are:

- `CommentForceDeleted` carries the whole comment, body included, because its row no longer exists. A queued listener on it writes that body to your queue, and to `failed_jobs` if it fails. Listen to it synchronously, or copy only what you need into your own job.
- `CommentUpdated::$previousBody` is plain text.

## Authorization and output

The package does not check who may read, write, edit or delete a comment. Check that in your policies before you call it. For example, only authors may edit their own comments, and only team members may read `comments()`.

The body is raw user input. Escape it when you display it (Blade's `{{ }}` does that), or pass it through your own Markdown or HTML sanitizer.

## What the package does not protect

### Writes that skip model events

The package's rules run on Eloquent model events. A write that skips model events skips every rule: body checks, fixed attributes, thread visibility, tenant checks and events. These calls do that:

- `saveQuietly()`, `updateQuietly()`, `incrementQuietly()` and the other `...Quietly()` methods,
- anything inside `Comment::withoutEvents(...)`,
- `Comment::insert()` and `Comment::upsert()`,
- a query builder `update()` or `delete()`, such as `Comment::query()->update([...])` or `$project->comments()->delete()`.

Do not use them to write comments. If one of them leaves a thread half internal and half public, the customer path still hides the mixed part (see [Visibility](#visibility)), but `comments()` and `replies` show it as it is.

On MySQL, a bulk `update()` or `delete()` through `publicComments()` or `public()` fails with error 1093, because the root check reads the same table. Go through `comments()` instead.

### Reading a comment by its id

`Comment::find($id)` returns any comment, from any tenant, internal or public. Route model binding on `Comment`, as in `/comments/{comment}`, does the same. Read a comment through the model it belongs to instead:

```php
// For your team
$comment = $project->comments()->findOrFail($id);

// For your customer
$comment = $project->publicComments()->findOrFail($id);
```

With route model binding, nest the comment under its model and scope the binding:

```php
Route::get('/projects/{project}/comments/{comment}', ShowComment::class)->scopeBindings();
```

The scoped binding reads through `comments()`, so it also finds internal notes. On the customer path, read with `publicComments()` as above. Your policy still checks that the user may see the project.

### Other limits

- An `orWhere()` outside a closure, including one inside `when()`, escapes the visibility filter. See [Visibility](#visibility).
- The tenant you pass is only checked when the commented model provides one. See [Tenants](#tenants).
- `CommentForceDeleted` puts the whole comment in your queue. See [Queued listeners](#queued-listeners).

## Errors

Every exception of the package extends `Vimatech\Comments\Exceptions\CommentsException`.

| Exception | Thrown when |
|---|---|
| `InvalidCommentBody` | The body is empty, blank, not UTF-8, holds a NUL byte, or is too long |
| `InvalidReply` | The parent does not exist or is deleted, a reply differs from its root, or `changeVisibility()` is called on a reply |
| `CommentAttributeIsFixed` | The commented model, tenant, author, parent or visibility is changed through `save()` |
| `CommentHasNoTenant` | `require_tenant` is on and the comment has no tenant |
| `CommentTenantConflict` | The tenant given differs from the one `commentTenant()` returns |
| `MorphKeyTypeMismatch` | A model's key does not match `morph_key_type` |
| `UnsavedModel` | The commented model, the author or the tenant has no key, on a write or in `forTenant()`, `forCommentable()` or `byAuthor()` |
| `InvalidCommentsConfiguration` | A value in `config/comments.php` is invalid |

These rules apply to every write that goes through the `Comment` model's events. See [Writes that skip model events](#writes-that-skip-model-events).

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
