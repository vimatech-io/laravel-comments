<?php

declare(strict_types=1);

namespace Vimatech\Comments;

enum Visibility: string
{
    case Internal = 'internal';
    case Shared = 'shared';
}
