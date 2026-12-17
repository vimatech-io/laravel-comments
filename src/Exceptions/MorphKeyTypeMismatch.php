<?php

declare(strict_types=1);

namespace Vimatech\Comments\Exceptions;

use Vimatech\Comments\Support\MorphKeyType;

final class MorphKeyTypeMismatch extends CommentsException
{
    public static function for(string $relation, mixed $key, MorphKeyType $expected): self
    {
        return new self(sprintf(
            'The %s key [%s] is not a valid %s key, and comments.morph_key_type is \'%s\'. Set it to the key type of your models before you migrate.',
            $relation,
            is_scalar($key) ? (string) $key : get_debug_type($key),
            $expected->value,
            $expected->value,
        ));
    }
}
