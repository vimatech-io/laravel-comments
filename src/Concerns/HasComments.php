<?php

declare(strict_types=1);

namespace Vimatech\Comments\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Support\CommentsConfig;
use Vimatech\Comments\Visibility;

/**
 * @phpstan-require-extends Model
 */
trait HasComments
{
    /** @return MorphMany<Comment, $this> */
    public function comments(): MorphMany
    {
        return $this->morphMany(CommentsConfig::modelClass(), 'commentable');
    }

    /** @return MorphMany<Comment, $this> */
    public function sharedComments(): MorphMany
    {
        $comments = $this->comments();
        $comments->where($comments->getRelated()->qualifyColumn('visibility'), Visibility::Shared->value);

        return $comments;
    }

    public function comment(
        string $body,
        ?Model $author = null,
        Visibility $visibility = Visibility::Internal,
        ?Model $tenant = null,
    ): Comment {
        $class = CommentsConfig::modelClass();

        $comment = new $class(['body' => $body]);
        $comment->visibility = $visibility;
        $comment->commentable()->associate($this);

        if ($author !== null) {
            $comment->author()->associate($author);
        }

        if ($tenant !== null) {
            $comment->tenant()->associate($tenant);
        }

        $comment->save();

        return $comment;
    }
}
