---
paths:
  - 'src/Actions/**'
---

# Actions

## Shape: final readonly, one public handle(), constructor injection only
Every action is a `final readonly class` in `src/Actions/<Domain>/<VerbNoun>.php` with a
single public `handle()` method. Typed scalars, enums or DTOs in; a typed DTO (or void) out;
typed exceptions (`FortisApiException`, `FortisConnectionException`, `InvalidFortisResponse`,
`InvalidArgumentException` for local input checks). Never arrays shaped by convention.

Dependencies come through the constructor only. Actions are resolved from the container and
are transient (never bind one as a singleton). The `Fortis` entry class resolves a fresh action
per call; do not cache actions or `FortisConfig` in a property of a long-lived object.

## No ambient state
No facades and no `app()`, `resolve()`, `config()`, `env()`, `auth()`, `request()`,
`session()`, `now()`, `today()` inside actions. Configuration comes from an injected
`FortisConfig`; time, when needed, from an injected clock. No static properties.
`ArchTest` enforces this by function name; it cannot see inline FQCNs or traits, so
review for them too.

## Talk to Fortis only through FortisHttpClient
Actions never build URLs with a base URL, never set credentials and never call the HTTP
factory directly. Encode every path segment with `Path::segment()`. Read responses through
`Payload` and map them to a DTO with a `fromPayload()` named constructor.

## Writes go through WriteRetry
Every POST/PATCH action wraps its call in `WriteRetry::run()`. Pass a replay resolver
only when the operation can detect a replay (refund: caller `transaction_api_id`;
capture: single-shot). The resolver must check the specific field error and
confirm the found result (amount, status) before returning it, or return null.

## Fortis answers some failures with HTTP 200
A declined refund is HTTP 200 with `status_code` 301. Never treat 2xx as success;
read the status on the DTO (`isRefunded()`, `isDeclined()`).

## Fortis returns '' for enum-like fields
Fortis sends empty strings (and sometimes unknown values) where an enum is expected; an
earlier SDK broke on exactly this. DTOs keep the raw value and expose the enum through a
method that uses `tryFromNullable()`, which returns null and never throws. Add a fixture
case for every new enum-like field.
