# Changelog

All notable changes to `vimatech/laravel-comments` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

First version.

### Added

- One `comments` table for comments and internal notes on any Eloquent model. The table name and the model class are set in `config/comments.php`.
- The `HasComments` trait: `comment()` writes a comment with named arguments, `comments()` reads all of them, and `sharedComments()` reads only the shared ones.
- The `Visibility` enum, `Internal` or `Shared`. A comment is internal unless you ask for shared, and the database column defaults to internal too.
- Replies, one level deep. A reply to a reply joins the same root. A reply takes the commented model, the tenant and the visibility of its root.
- `changeVisibility()` on a root changes the whole thread at once.
- An optional tenant, given with `tenant:` or by the commented model through `ProvidesCommentTenant`. `require_tenant` refuses a comment without one.
- `edit()` changes the body and sets `edited_at`. The commented model, tenant, author and parent cannot change.
- Soft deletes. A deleted root keeps its replies. Force deleting a root removes its replies too.
- Scopes: `internal()`, `shared()`, `forTenant()`, `forCommentable()`, `byAuthor()`, `roots()`, `latestFirst()`.
- Events dispatched after the transaction commits: `CommentCreated`, `CommentUpdated`, `CommentVisibilityChanged`, `CommentDeleted`, `CommentRestored`, `CommentForceDeleted`.
- `morph_key_type` (`int`, `uuid` or `ulid`) sets the key columns in the migration. A model whose key does not match is refused.
- Every exception extends `CommentsException`.
