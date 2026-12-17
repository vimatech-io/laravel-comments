<?php

declare(strict_types=1);

namespace Vimatech\Comments\Support;

use Vimatech\Comments\Exceptions\InvalidCommentsConfiguration;
use Vimatech\Comments\Models\Comment;

final class CommentsConfig
{
    /**
     * @return class-string<Comment>
     */
    public static function modelClass(): string
    {
        $class = config('comments.models.comment', Comment::class);

        if (! is_string($class) || ! is_a($class, Comment::class, true)) {
            throw InvalidCommentsConfiguration::for('comments.models.comment', 'must name '.Comment::class.' or a class that extends it');
        }

        return $class;
    }

    public static function table(): string
    {
        $table = config('comments.tables.comments', 'comments');

        if (! is_string($table) || $table === '') {
            throw InvalidCommentsConfiguration::for('comments.tables.comments', 'must be a table name');
        }

        return $table;
    }

    public static function morphKeyType(): MorphKeyType
    {
        $type = config('comments.morph_key_type', 'int');

        $keyType = is_string($type) ? MorphKeyType::tryFrom($type) : null;

        if ($keyType === null) {
            throw InvalidCommentsConfiguration::for('comments.morph_key_type', "must be 'int', 'uuid' or 'ulid'");
        }

        return $keyType;
    }

    public static function requiresTenant(): bool
    {
        $required = config('comments.require_tenant', false);

        if (! is_bool($required)) {
            throw InvalidCommentsConfiguration::for('comments.require_tenant', 'must be true or false');
        }

        return $required;
    }

    public static function maxBodyLength(): int
    {
        $max = config('comments.max_body_length', 10000);

        if (! is_int($max) || $max < 1) {
            throw InvalidCommentsConfiguration::for('comments.max_body_length', 'must be a positive integer');
        }

        return $max;
    }
}
