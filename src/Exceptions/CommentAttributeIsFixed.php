<?php

declare(strict_types=1);

namespace Vimatech\Comments\Exceptions;

final class CommentAttributeIsFixed extends CommentsException
{
    public static function for(string $attribute): self
    {
        return new self(sprintf('[%s] cannot change once a comment is created. Only the body can be edited.', $attribute));
    }

    public static function visibility(): self
    {
        return new self('Visibility cannot change through save() or update(). Call changeVisibility() on the root comment: it applies to the whole thread.');
    }
}
