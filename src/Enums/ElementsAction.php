<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Enums;

enum ElementsAction: string
{
    case Sale = 'sale';
    case AuthOnly = 'auth-only';
}
