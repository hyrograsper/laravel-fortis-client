<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Config;

use BackedEnum;
use Hyrograsper\Fortis\Exceptions\InvalidFortisConfiguration;

final readonly class ConfigReader
{
    /**
     * @param  array<mixed>  $values
     */
    public function __construct(
        private array $values,
        private string $prefix = '',
    ) {}

    public function nested(string $key): self
    {
        $value = $this->values[$key] ?? [];

        if (! is_array($value)) {
            throw InvalidFortisConfiguration::invalid($this->path($key), 'an array');
        }

        return new self($value, "{$this->path($key)}.");
    }

    public function requiredString(string $key): string
    {
        $value = $this->optionalString($key);

        if ($value === null) {
            throw InvalidFortisConfiguration::missing($this->path($key));
        }

        return $value;
    }

    public function optionalString(string $key): ?string
    {
        $value = $this->values[$key] ?? null;

        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw InvalidFortisConfiguration::invalid($this->path($key), 'a string');
        }

        $value = mb_trim($value);

        return $value === '' ? null : $value;
    }

    public function integer(string $key, int $minimum): int
    {
        $value = $this->values[$key] ?? null;

        $integer = $this->toInteger($value);

        if ($integer === null || $integer < $minimum) {
            throw InvalidFortisConfiguration::invalid($this->path($key), "an integer of at least {$minimum}");
        }

        return $integer;
    }

    public function boolean(string $key): bool
    {
        $value = $this->values[$key] ?? null;

        if (! is_bool($value)) {
            throw InvalidFortisConfiguration::invalid($this->path($key), 'true or false');
        }

        return $value;
    }

    /**
     * @template TEnum of BackedEnum
     *
     * @param  TEnum  $default
     * @return TEnum
     */
    public function choice(string $key, BackedEnum $default): BackedEnum
    {
        $value = $this->values[$key] ?? $default->value;

        $choice = is_string($value) ? $default::tryFrom($value) : null;

        if (! $choice instanceof BackedEnum) {
            $allowed = implode(', ', array_map(static fn (BackedEnum $case): int|string => $case->value, $default::cases()));

            throw InvalidFortisConfiguration::invalid($this->path($key), "one of: {$allowed}");
        }

        return $choice;
    }

    /**
     * @return list<int>
     */
    public function statusCodes(string $key): array
    {
        $value = $this->values[$key] ?? [];

        $items = is_string($value) ? explode(',', $value) : $value;

        if (! is_array($items)) {
            throw InvalidFortisConfiguration::invalid($this->path($key), 'a list of HTTP status codes');
        }

        $codes = [];

        foreach ($items as $item) {
            $code = $this->toInteger(is_string($item) ? mb_trim($item) : $item);

            if ($code === null || $code < 100 || $code > 599) {
                throw InvalidFortisConfiguration::invalid($this->path($key), 'a list of HTTP status codes');
            }

            $codes[] = $code;
        }

        return $codes;
    }

    private function toInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^-?\d+$/', $value) === 1) {
            return (int) $value;
        }

        return null;
    }

    private function path(string $key): string
    {
        return "{$this->prefix}{$key}";
    }
}
