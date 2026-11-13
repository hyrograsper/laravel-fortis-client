<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Exceptions;

use Hyrograsper\Fortis\Http\RequestOutcome;
use Hyrograsper\Fortis\Support\Scalar;
use Illuminate\Http\Client\Response;
use RuntimeException;

final class FortisApiException extends RuntimeException
{
    /**
     * @param  array<mixed>  $body
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly int $status,
        public readonly ApiErrorKind $kind,
        public readonly array $body,
        public readonly ?string $detail,
    ) {
        $summary = "Fortis API {$method} {$path} failed with HTTP {$status}";

        parent::__construct($detail === null ? "{$summary}." : "{$summary}: {$detail}", $status);
    }

    public static function fromResponse(string $method, string $path, Response $response): self
    {
        $body = $response->json();
        $body = is_array($body) ? $body : [];

        return new self(
            method: $method,
            path: $path,
            status: $response->status(),
            kind: ApiErrorKind::fromStatus($response->status()),
            body: $body,
            detail: Scalar::string($body['detail'] ?? null),
        );
    }

    public function isPrivilegeError(): bool
    {
        return $this->kind === ApiErrorKind::Privilege;
    }

    public function isValidationError(): bool
    {
        return $this->kind === ApiErrorKind::Validation;
    }

    /**
     * Whether Fortis may have acted on the request: 429 was not processed,
     * a 5xx may or may not have been, any other error is a definitive answer.
     */
    public function outcome(): RequestOutcome
    {
        return RequestOutcome::fromStatus($this->status);
    }

    /**
     * The per-field messages of a validation error (meta.errors).
     *
     * @return array<string, list<string>>
     */
    public function fieldErrors(): array
    {
        $meta = $this->body['meta'] ?? null;
        $errors = is_array($meta) ? ($meta['errors'] ?? null) : null;

        if (! is_array($errors)) {
            return [];
        }

        $fields = [];

        foreach ($errors as $field => $messages) {
            if (! is_string($field)) {
                continue;
            }

            $fields[$field] = is_array($messages) ? array_values(array_filter($messages, is_string(...))) : [];
        }

        return $fields;
    }

    public function hasFieldError(string $field, string $needle): bool
    {
        foreach ($this->fieldErrors()[$field] ?? [] as $message) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }
}
