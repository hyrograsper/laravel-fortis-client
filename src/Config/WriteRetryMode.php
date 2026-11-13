<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Config;

enum WriteRetryMode: string
{
    /**
     * Resend a write only when Fortis provably did not process it (429, refused
     * before sending), or when the operation can detect and resolve a replay.
     */
    case Safe = 'safe';

    /** Send every write once. */
    case Off = 'off';
}
