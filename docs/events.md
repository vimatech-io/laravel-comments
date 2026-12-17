# Events

The events the package dispatches, and how queued listeners receive a comment.

| Event | When | Properties |
|---|---|---|
| `CommentCreated` | A comment or a reply is written | `$comment` |
| `CommentUpdated` | The body is edited | `$comment`, `$previousBody` |
| `CommentVisibilityChanged` | A thread changes visibility | `$root`, `$previous` |
| `CommentDeleted` | A comment is soft deleted | `$comment` |
| `CommentRestored` | A comment is restored | `$comment` |
| `CommentForceDeleted` | A comment is removed for good, once per comment of the thread | `$comment` |

All events are in `Vimatech\Comments\Events`. They are dispatched after the database transaction commits. If it rolls back, or the write is refused, no event is dispatched.

## Queued listeners

A queued listener receives the comment by its key, not as a copy, so the body does not travel through your queue. The comment is read again from the database when the listener runs:

- the listener sees the comment as it is then, not as it was when the event fired,
- a soft deleted comment is still found,
- if the comment was force deleted in between, the listener fails with `ModelNotFoundException`.

Two values are stored in your queue as they are:

- `CommentForceDeleted` carries the whole comment, body included, because its row no longer exists. A queued listener on it writes that body to your queue, and to `failed_jobs` if it fails. Listen to it synchronously, or copy only what you need into your own job.
- `CommentUpdated::$previousBody` is plain text.

