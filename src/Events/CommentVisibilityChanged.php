<?php

declare(strict_types=1);

namespace Vimatech\Comments\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Visibility;

final class CommentVisibilityChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Comment $root,
        public readonly Visibility $previous,
    ) {}
}
