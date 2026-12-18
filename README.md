<a href="https://vimatech.io/open-source">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://vimatech.io/packages/header/laravel-comments/dark.webp">
    <img alt="Laravel Comments" src="https://vimatech.io/packages/header/laravel-comments/light.webp">
  </picture>
</a>

# Comments and internal notes for Laravel

[![CI](https://github.com/vimatech-io/laravel-comments/actions/workflows/ci.yml/badge.svg)](https://github.com/vimatech-io/laravel-comments/actions/workflows/ci.yml)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/vimatech/laravel-comments.svg)](https://packagist.org/packages/vimatech/laravel-comments)
[![Total Downloads](https://img.shields.io/packagist/dt/vimatech/laravel-comments.svg)](https://packagist.org/packages/vimatech/laravel-comments)
[![License](https://img.shields.io/packagist/l/vimatech/laravel-comments.svg)](https://packagist.org/packages/vimatech/laravel-comments)

Comments and internal notes on any Eloquent model. A comment is internal unless you make it public, and the tenant is optional. It is a data layer: tables, models, rules and events, with no UI and no routes.

## Why Laravel Comments?

Most apps need people to write something about a record: a note on a lead, a question on an order, a reply on a ticket. Some of that text is for the team only, and some is for the customer. This package keeps both in one table.

Every comment is internal by default, so a forgotten argument never shows a note to a customer. You get an event on every change and build notifications on top. The package does not decide who may read or write a comment: your policies do.

## Features

| Feature | Supported |
|---|---|
| Comments on any Eloquent model | Yes |
| Internal notes and public comments | Yes |
| Replies, one level deep | Yes |
| Optional tenant | Yes |
| Integer, UUID and ULID keys | Yes |
| "Edited" marker and soft deletes | Yes |
| Events after the transaction commits | Yes |
| Authorization, mentions, notifications, rendering, routes and UI | No. You build them |

## Requirements

- PHP 8.3, 8.4 or 8.5
- Laravel 12 or 13

## Installation

```bash
composer require vimatech/laravel-comments
php artisan vendor:publish --tag=comments-config
php artisan vendor:publish --tag=comments-migrations
```

If your models use UUID or ULID keys, set `morph_key_type` in `config/comments.php` before you migrate (see [Configuration](https://github.com/vimatech-io/laravel-comments/blob/main/docs/configuration.md)):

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

Write a note, a public comment and a reply, then read them back:

```php
use Vimatech\Comments\Visibility;

// Internal by default: only your team should see it.
$note = $project->comment(body: 'Budget is tight, call before Friday.', author: $john);

// Public: your customer may see it.
$question = $project->comment(body: 'Can you send the logo files?', author: $john, visibility: Visibility::Public);

// A reply joins the thread of the comment it answers.
$question->reply(body: 'Sent this morning.', author: $jane);

// Everything, for your team
$project->comments()->roots()->latestFirst()->with('replies')->get();

// Public comments only, for your customer
$project->publicComments()->roots()->latestFirst()->with('publicReplies')->get();
```

Must know:

- Your application decides who may read and write: check it in your policies before you call the package.
- On the customer path, read with `publicComments()` and `publicReplies`, never `comments()` or `replies`, or internal notes leak.
- The body is stored as written: escape it when you show it.

## Documentation

- [Writing comments](https://github.com/vimatech-io/laravel-comments/blob/main/docs/writing-comments.md): arguments, refused bodies and replies.
- [Visibility](https://github.com/vimatech-io/laravel-comments/blob/main/docs/visibility.md): internal and public, changing a thread, concurrent writes and MariaDB 11.8.
- [Reading comments](https://github.com/vimatech-io/laravel-comments/blob/main/docs/reading-comments.md): scopes, relations and deleted roots.
- [Tenants](https://github.com/vimatech-io/laravel-comments/blob/main/docs/tenants.md): giving a comment a tenant, and requiring one.
- [Editing and deleting](https://github.com/vimatech-io/laravel-comments/blob/main/docs/editing-and-deleting.md): what can change, soft and force deletes.
- [Events](https://github.com/vimatech-io/laravel-comments/blob/main/docs/events.md): the six events and queued listeners.
- [What you must check yourself](https://github.com/vimatech-io/laravel-comments/blob/main/docs/what-you-must-check-yourself.md): authorization, output, writes that skip events, MySQL bulk writes, reading by id.
- [Errors](https://github.com/vimatech-io/laravel-comments/blob/main/docs/errors.md): every exception and when it is thrown.
- [Configuration](https://github.com/vimatech-io/laravel-comments/blob/main/docs/configuration.md): config keys, key types and a custom model.

## Testing

```bash
composer test
composer analyse
composer format
```

To run the suite on MySQL, MariaDB or PostgreSQL, see [CONTRIBUTING](https://github.com/vimatech-io/laravel-comments/blob/main/CONTRIBUTING.md).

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
Created by [Adel Zemzemi](https://adelzemzemi.com/?utm_source=github&utm_medium=package&utm_campaign=laravel-comments), senior software and AI engineer, Laravel specialist.
