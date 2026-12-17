<?php

declare(strict_types=1);

namespace Vimatech\Comments\Tests\Fixtures;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Vimatech\Comments\Concerns\HasComments;

final class UuidProject extends Model
{
    use HasComments;
    use HasUuids;

    protected $guarded = [];
}
