<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Http;

use Hyrograsper\Fortis\Exceptions\InvalidFortisResponse;
use Hyrograsper\Fortis\Support\Scalar;

final readonly class Payload
{
    /**
     * @param  array<mixed>  $values
     */
    public function __construct(private array $values) {}

    public function data(): self
    {
        $data = $this->values['data'] ?? null;

        if (! is_array($data)) {
            throw InvalidFortisResponse::missingField('data');
        }

        return new self($data);
    }

    public function requiredString(string $key): string
    {
        return $this->string($key) ?? throw InvalidFortisResponse::missingField($key);
    }

    public function string(string $key): ?string
    {
        return Scalar::string($this->values[$key] ?? null);
    }

    public function integer(string $key): ?int
    {
        return Scalar::integer($this->values[$key] ?? null);
    }

    public function raw(string $key): mixed
    {
        return $this->values[$key] ?? null;
    }

    /**
     * @return array<mixed>
     */
    public function toArray(): array
    {
        return $this->values;
    }
}
