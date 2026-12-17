<?php

declare(strict_types=1);

namespace Vimatech\Comments\Exceptions;

final class UnsavedModel extends CommentsException
{
    public static function for(string $relation): self
    {
        return new self(sprintf('The %s model has no key. Save it before you write a comment with it or filter comments by it.', $relation));
    }
}
