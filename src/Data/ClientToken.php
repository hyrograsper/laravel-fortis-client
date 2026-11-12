<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Data;

use SensitiveParameter;

final readonly class ClientToken
{
    public function __construct(
        #[SensitiveParameter]
        private string $value,
    ) {}

    public function value(): string
    {
        return $this->value;
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['value' => '[redacted]'];
    }
}
