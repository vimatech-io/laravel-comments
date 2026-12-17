<?php

declare(strict_types=1);

namespace Vimatech\Comments\Tests\Fixtures;

use Vimatech\Comments\Models\Comment;

final class CustomComment extends Comment
{
    protected static function booted(): void {}
}
