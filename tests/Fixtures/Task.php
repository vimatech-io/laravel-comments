<?php

declare(strict_types=1);

namespace Vimatech\Comments\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Vimatech\Comments\Concerns\HasComments;

final class Task extends Model
{
    use HasComments;

    protected $guarded = [];
}
