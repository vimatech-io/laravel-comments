<?php

declare(strict_types=1);

use Vimatech\Comments\Models\Comment;

return [
    // Comment, or a class that extends it. Anything else is refused.
    'models' => [
        'comment' => Comment::class,
    ],

    'tables' => [
        'comments' => 'comments',
    ],

    /*
     * Key type of the models you comment on, the authors and the tenants:
     * 'int', 'uuid' or 'ulid'. The migration builds the *_id columns from it,
     * so set it before you migrate. A key of another type is refused on write.
     */
    'morph_key_type' => 'int',

    // Refuse a comment that has no tenant.
    'require_tenant' => false,

    // Maximum body length, in characters.
    'max_body_length' => 10000,
];
