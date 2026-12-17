# What you must check yourself

The checks the package leaves to your application: authorization, output, writes that skip model events and reading by id.

**Who may read, write, edit or delete.** The package does not check this. Do it in your policies before you call the package. For example, only authors may edit their own comments, and only team members may read `comments()`.

**Output.** The body is raw user input. Escape it when you display it (Blade's `{{ }}` does that), or pass it through your own Markdown or HTML sanitizer.

**Writes that skip model events.** The package's rules run on Eloquent model events. A write that skips them skips every rule: body checks, fixed attributes, thread visibility, tenant checks and events. These calls do that:

- `saveQuietly()`, `updateQuietly()`, `incrementQuietly()` and the other `...Quietly()` methods,
- anything inside `Comment::withoutEvents(...)`,
- `Comment::insert()` and `Comment::upsert()`,
- a query builder `update()` or `delete()`, such as `Comment::query()->update([...])` or `$project->comments()->delete()`.

Do not use them to write comments. If one leaves a thread half internal and half public, the customer path still hides the mixed part, but `comments()` and `replies` show it as it is.

On MySQL, a bulk `update()` or `delete()` through `publicComments()` or `public()` fails with a database error, because the root check reads the same table. Go through `comments()` instead.

**Reading a comment by its id.** `Comment::find($id)` returns any comment, from any tenant, internal or public. Route model binding on `Comment`, as in `/comments/{comment}`, does the same. Read a comment through the model it belongs to instead:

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

A scoped binding reads through `comments()`, so it also finds internal notes. On the customer path, read with `publicComments()` as above. Your policy still checks that the user may see the project.

