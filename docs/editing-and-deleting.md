# Editing and deleting

What can change on a comment, and how soft and force deletes treat replies.

```php
$comment->edit('Called, they will call back on Monday.');
```

Only the body can change. Editing sets `edited_at`, so you can show "edited". Saving the same text changes nothing. The commented model, the tenant, the author and the parent are fixed once the comment exists. Changing one throws `CommentAttributeIsFixed`.

```php
$comment->delete();       // soft delete
$comment->restore();
$comment->forceDelete();  // removes it for good
```

A soft deleted root keeps its replies readable. Force deleting a root also removes all its replies, deleted ones included. Force deleting a reply removes only that reply.

Comments are not deleted when the commented model is deleted. Delete them yourself if you need to.

