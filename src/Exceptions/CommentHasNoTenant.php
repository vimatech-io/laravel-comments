<?php

declare(strict_types=1);

namespace Vimatech\Comments\Exceptions;

final class CommentHasNoTenant extends CommentsException
{
    public static function make(): self
    {
        return new self('This comment has no tenant, and comments.require_tenant is on. Pass tenant: to comment(), or implement ProvidesCommentTenant on the commented model.');
    }
}
