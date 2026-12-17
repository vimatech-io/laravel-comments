<?php

declare(strict_types=1);

namespace Vimatech\Comments\Tests\Fixtures;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Vimatech\Comments\Concerns\HasComments;

final class UlidProject extends Model
{
    use HasComments;
    use HasUlids;

    protected $guarded = [];
}
