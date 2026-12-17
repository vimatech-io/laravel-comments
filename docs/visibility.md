# Visibility

How internal and public comments work, how to change the visibility of a thread, and what happens when writes overlap.

The `Visibility` enum has two values:

- `Visibility::Internal`: a note for your team. This is the default.
- `Visibility::Public`: a comment your customer may see.

Public does not mean open to everyone on the internet. It means the comment may leave your team. Your application still decides who reads it.

On the customer path, read with `publicComments()` and load replies with `publicReplies`:

```php
$project->publicComments()->roots()->latestFirst()->with('publicReplies')->get();
```

`comments()` and `replies` return everything, internal notes included. Use them only where the reader may see notes.

`publicComments()`, the `public()` scope and `publicReplies` check each comment's own visibility. `publicComments()` and `public()` also check that the root of a reply is public. So the customer path stays right even if a write that skips the package's rules left a thread half internal and half public.

As with any Eloquent relation, wrap an OR condition in a closure. A bare `orWhere()` escapes the relation's own conditions, including the visibility one. This holds inside `when()` too, because `when()` passes the query itself to your closure:

```php
// Wrong: returns internal notes that match the second condition.
$project->publicComments()->when($search, fn ($query) => $query->where(...)->orWhere(...));

// Right: the OR stays inside its own group.
$project->publicComments()->when($search, fn ($query) => $query->where(fn ($query) => $query->where(...)->orWhere(...)));
```

## Changing visibility

Visibility belongs to the whole thread. Change it on the root:

```php
$root->changeVisibility(Visibility::Public);
```

The root and all its replies change in one statement, deleted replies included. If the thread already has that visibility, nothing happens and no event is dispatched.

Calling `changeVisibility()` on a reply throws `InvalidReply`. Setting `visibility` and calling `save()` throws `CommentAttributeIsFixed`.

## Replies written at the same moment

A reply and a visibility change on the same thread wait for each other, so the reply always ends up with the visibility of its thread. The race tests run on MySQL and PostgreSQL.

On MariaDB 11.8 and later, `innodb_snapshot_isolation` is on by default. A reply and a visibility change made at the same moment on one thread can then fail with a database error instead of waiting. The call that fails writes nothing, so retry it. The race tests do not run on MariaDB.

