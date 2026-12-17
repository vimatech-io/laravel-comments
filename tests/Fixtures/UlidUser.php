<?php

declare(strict_types=1);

namespace Vimatech\Comments\Tests\Fixtures;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

final class UlidUser extends Model
{
    use HasUlids;

    protected $guarded = [];
}
