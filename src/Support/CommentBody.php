<?php

declare(strict_types=1);

namespace Vimatech\Comments\Support;

use Vimatech\Comments\Exceptions\InvalidCommentBody;

final class CommentBody
{
    // Whitespace, then Unicode's Default_Ignorable_Code_Point (Cf plus the listed ranges), then U+2800 BRAILLE PATTERN BLANK.
    private const BLANK = '/^[\s\p{Z}\p{Cf}\x{034F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180F}\x{2065}\x{3164}\x{FE00}-\x{FE0F}\x{FFA0}\x{FFF0}-\x{FFF8}\x{E0000}-\x{E0FFF}\x{2800}]*$/uD';

    public static function ensureValid(mixed $body): void
    {
        if (! is_string($body)) {
            throw InvalidCommentBody::empty();
        }

        if (! mb_check_encoding($body, 'UTF-8')) {
            throw InvalidCommentBody::notUtf8();
        }

        if (str_contains($body, "\0")) {
            throw InvalidCommentBody::containsNul();
        }

        if (preg_match(self::BLANK, $body) === 1) {
            throw InvalidCommentBody::empty();
        }

        $length = mb_strlen($body, 'UTF-8');
        $max = CommentsConfig::maxBodyLength();

        if ($length > $max) {
            throw InvalidCommentBody::tooLong($length, $max);
        }
    }
}
