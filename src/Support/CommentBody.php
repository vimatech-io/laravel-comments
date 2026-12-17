<?php

declare(strict_types=1);

namespace Vimatech\Comments\Support;

use Vimatech\Comments\Exceptions\InvalidCommentBody;

final class CommentBody
{
    public static function ensureValid(mixed $body): void
    {
        if (! is_string($body)) {
            throw InvalidCommentBody::empty();
        }

        if (! mb_check_encoding($body, 'UTF-8')) {
            throw InvalidCommentBody::notUtf8();
        }

        // \p{Cf} catches zero-width characters, which render as nothing.
        if (preg_match('/^[\s\p{Z}\p{Cf}]*$/u', $body) === 1) {
            throw InvalidCommentBody::empty();
        }

        $length = mb_strlen($body, 'UTF-8');
        $max = CommentsConfig::maxBodyLength();

        if ($length > $max) {
            throw InvalidCommentBody::tooLong($length, $max);
        }
    }
}
