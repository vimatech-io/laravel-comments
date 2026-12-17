<?php

declare(strict_types=1);

namespace Vimatech\Comments\Exceptions;

final class InvalidCommentBody extends CommentsException
{
    public static function empty(): self
    {
        return new self('A comment body cannot be empty or contain only whitespace.');
    }

    public static function notUtf8(): self
    {
        return new self('A comment body must be valid UTF-8.');
    }

    public static function containsNul(): self
    {
        return new self('A comment body cannot contain a NUL byte.');
    }

    public static function tooLong(int $length, int $max): self
    {
        return new self(sprintf(
            'A comment body is limited to %d characters, %d given. Raise comments.max_body_length if that limit is wrong for you.',
            $max,
            $length,
        ));
    }
}
