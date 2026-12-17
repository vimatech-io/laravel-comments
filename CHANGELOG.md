# Changelog

All notable changes to `vimatech/laravel-comments` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 2026-12-17

First release.

### Added

- One `comments` table for comments and internal notes on any Eloquent model. The table name and the model class are set in `config/comments.php`.
- The `HasComments` trait: `comment()` writes a comment with named arguments, `comments()` reads all of them, and `publicComments()` reads only the public ones.
- `publicReplies` on a comment, for the customer path. `replies` stays for the team.
- `publicComments()` and the `public()` scope leave out a public reply whose root is not public, so a thread left mixed by a write that skips model events does not show its internal part on the customer path.
- The `Visibility` enum, `Internal` or `Public`. A comment is internal unless you ask for public, and the database column defaults to internal too.
- Replies, one level deep. A reply to a reply joins the same root. A reply takes the commented model, the tenant and the visibility of its root.
- Every way of writing a reply (`reply()`, `replies()->create()`, a new `Comment` with `parent_id`) checks its root and inserts in one transaction, so a reply written while its thread changes visibility takes the new visibility.
- `changeVisibility()` on a root changes the whole thread at once.
- An optional tenant, given with `tenant:` or by the commented model through `ProvidesCommentTenant`. `require_tenant` refuses a comment without one.
- `edit()` changes the body and sets `edited_at`. The commented model, tenant, author and parent cannot change.
- Soft deletes. A deleted root keeps its replies. Force deleting a root removes its replies too.
- Scopes: `internal()`, `public()`, `forTenant()`, `forCommentable()`, `byAuthor()`, `roots()`, `latestFirst()`.
- Events dispatched after the transaction commits: `CommentCreated`, `CommentUpdated`, `CommentVisibilityChanged`, `CommentDeleted`, `CommentRestored`, `CommentForceDeleted`. A queued listener receives the comment by its key, except on `CommentForceDeleted`, which carries the whole comment because its row is gone.
- A body is refused when it is empty, blank, made only of characters that render as nothing, not UTF-8, holds a NUL byte, or is longer than `max_body_length`.
- `morph_key_type` (`int`, `uuid` or `ulid`) sets the key columns in the migration. A model whose key does not match is refused. An `int` key must fit in a signed 64-bit integer.
- `UnsavedModel`: a commented model, author or tenant without a key is refused on write and in `forTenant()`, `forCommentable()` and `byAuthor()`.
- Every exception extends `CommentsException`.

[Unreleased]: https://github.com/vimatech-io/laravel-comments/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/vimatech-io/laravel-comments/releases/tag/v1.0.0
