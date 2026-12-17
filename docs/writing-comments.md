# Writing comments

How to write comments and replies, and which bodies are refused.

`comment()` takes named arguments:

```php
$project->comment(
    body: 'Called, no answer.',
    author: $user,                    // optional: null means a system comment
    visibility: Visibility::Internal, // optional: Internal is the default
    tenant: $workspace,               // optional: see the Tenants page
);
```

The body is stored exactly as you give it. The package never trims, escapes or rewrites it. It refuses a body that is:

- empty, or only whitespace,
- made only of characters that render as nothing, such as a zero-width space, a Hangul filler or a blank Braille pattern,
- not valid UTF-8,
- holding a NUL byte,
- longer than `max_body_length` characters (10,000 by default, counted with `mb_strlen`).

`$project->comments()->create([...])` also works. It runs the same rules.

## Replies

```php
$comment->reply(body: 'Done.', author: $user);
```

Threads are one level deep. A reply to a reply joins the same root, so a thread is a root plus a flat list of replies.

A reply takes the commented model, the tenant and the visibility of its root. You cannot give it others: a reply in an internal thread is internal. Replying to a deleted comment, or inside the thread of a deleted root, throws `InvalidReply`.

`reply()`, `$root->replies()->create([...])` and a new `Comment` with a `parent_id` all check the root and insert the reply in one transaction.

