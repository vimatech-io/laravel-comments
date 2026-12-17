<?php

declare(strict_types=1);

namespace Vimatech\Comments\Exceptions;

final class InvalidReply extends CommentsException
{
    public static function toDeletedComment(): self
    {
        return new self('Cannot reply to a deleted comment, or inside the thread of a deleted root. Restore it first.');
    }

    public static function parentNotFound(int|string $parentId): self
    {
        return new self(sprintf('Cannot reply to comment [%s]: it does not exist.', $parentId));
    }

    public static function differsFromRoot(string $attribute): self
    {
        return new self(sprintf('A reply takes [%s] from the root of its thread. Leave it out, or set it to the root\'s value.', $attribute));
    }

    public static function visibilityOnReply(): self
    {
        return new self('A reply has the visibility of its thread. Call changeVisibility() on the root comment instead.');
    }
}
