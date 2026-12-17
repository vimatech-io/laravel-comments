<?php

declare(strict_types=1);

namespace Vimatech\Comments\Exceptions;

final class CommentTenantConflict extends CommentsException
{
    public static function make(): self
    {
        return new self('The tenant given to this comment is not the tenant its commented model returns from commentTenant(). Give the same tenant, or leave it out.');
    }
}
