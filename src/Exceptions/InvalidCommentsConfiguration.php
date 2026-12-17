<?php

declare(strict_types=1);

namespace Vimatech\Comments\Exceptions;

final class InvalidCommentsConfiguration extends CommentsException
{
    public static function for(string $key, string $rule): self
    {
        return new self(sprintf('%s %s. Fix it in config/comments.php.', $key, $rule));
    }
}
