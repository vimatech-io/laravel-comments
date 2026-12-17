# Configuration

The published `config/comments.php`, key types and a custom model.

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

## Key types

The commented model, the author and the tenant are stored as polymorphic relations. `morph_key_type` sets the type of their `*_id` columns: `int` (the default), `uuid` or `ulid`. The migration reads it, so set it before you migrate.

One value covers all three relations. If your users have integer keys and your projects have UUID keys, edit the published migration so each `*_id` column matches its model.

A model whose key does not match `morph_key_type` is refused with `MorphKeyTypeMismatch`, so a wrong setting fails on the first write instead of storing bad keys.

## Custom model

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

