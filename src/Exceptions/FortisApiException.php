<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Exceptions;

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
}
