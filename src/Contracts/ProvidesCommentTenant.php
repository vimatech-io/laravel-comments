<?php

declare(strict_types=1);

namespace Vimatech\Comments\Contracts;

use Illuminate\Database\Eloquent\Model;

interface ProvidesCommentTenant
{
    public function commentTenant(): ?Model;
}
