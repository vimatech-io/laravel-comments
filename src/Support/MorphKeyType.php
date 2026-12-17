<?php

declare(strict_types=1);

namespace Vimatech\Comments\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Str;

enum MorphKeyType: string
{
    case Int = 'int';
    case Uuid = 'uuid';
    case Ulid = 'ulid';

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return match ($this) {
            self::Int => $table->unsignedBigInteger($name),
            self::Uuid => $table->uuid($name),
            self::Ulid => $table->ulid($name),
        };
    }

    public function accepts(mixed $key): bool
    {
        if (! is_int($key) && ! is_string($key)) {
            return false;
        }

        return match ($this) {
            self::Int => is_int($key) ? $key > 0 : preg_match('/^[1-9][0-9]*$/D', $key) === 1 && (string) (int) $key === $key,
            self::Uuid => Str::isUuid($key),
            self::Ulid => Str::isUlid($key),
        };
    }
}
