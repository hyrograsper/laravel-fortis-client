---
paths:
  - 'tests/**'
---

# Tests

## TDD, and every test must be able to fail
Write the failing test first and watch it fail for the right reason. Mutation testing
(`--everything --covered-only`, minimum 95) is the objective check that tests assert behavior.

Never `expect(...)->not->toThrow(Throwable::class)` (permanently green) and never
`expect(true)->toBeTrue()`. To assert that something does not throw, just call it.

## HTTP is always faked
`Http::preventStrayRequests()` is on in `TestCase`. Use `Http::fake()` with fixtures from
`tests/Fixtures` via `fortisFixture('domain/name')`. Assert the exact request: method, full
URL and the complete body with `$request->data() === [...]`, so an extra or missing field fails.
Connection failures are not recorded by `Http::assertSentCount()`; count attempts in the fake.

## Fixtures are public
Fixtures hold only fake ids from `FixtureLint::ALLOWED_IDS`, placeholder names and test
values. Never paste a recorded sandbox response without scrubbing every id, key, email,
name and address.

## Octane
Configuration is resolved per use. `OctaneTest` runs the same action twice in one process
with changed config and asserts the second request uses the new values. Keep it that way
for every new action that reads config.
