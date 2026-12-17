<?php

declare(strict_types=1);

namespace Vimatech\Comments\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Vimatech\Comments\Concerns\HasComments;
use Vimatech\Comments\Contracts\ProvidesCommentTenant;

final class Project extends Model implements ProvidesCommentTenant
{
    use HasComments;

    protected $guarded = [];

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function commentTenant(): ?Model
    {
        return $this->workspace;
    }
}
