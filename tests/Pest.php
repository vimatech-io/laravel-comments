<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Vimatech\Comments\Tests\TestCase;

uses(TestCase::class)->in('Feature');

function commentsMigration(): Migration
{
    return require __DIR__.'/../database/migrations/create_comments_table.php';
}
