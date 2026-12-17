# Reading comments

The scopes and relations for reading comments, and how to show a thread with a deleted root.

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
```

A comment has these relations:

```php
$comment->replies;        // every reply of a root, for your team
$comment->publicReplies;  // the public replies of a root, for your customer
$comment->parent;         // the root of a reply
$comment->commentable;
$comment->author;         // null for a system comment
$comment->tenant;
```

## Deleted comments in a thread

Deleting a root keeps its replies. To show the thread with a placeholder where the root was, include deleted roots:

```php
$threads = $project->comments()->withTrashed()->roots()->with('replies')->get();

foreach ($threads as $thread) {
    $thread->trashed(); // true: show "This comment was deleted" instead of the body
}
```

