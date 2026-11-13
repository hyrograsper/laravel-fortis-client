# laravel-fortis-client

Public package `hyrograsper/laravel-fortis-client`, namespace `Hyrograsper\Fortis\`.
A pure Fortis API client for Laravel 12/13 on PHP 8.4+.

## Repo rules
- No Lunar, Livewire, Filament or Inertia; no database. Arch tests enforce it.
- Public repo: no real Fortis ids, API keys, emails, names or card numbers anywhere,
  including fixtures and commit messages. `tests/Fixtures` is linted (`FixtureLint`).
- Never read `.env*`, `.envrc` or Postman files. All HTTP in tests is faked;
  `Http::preventStrayRequests()` is on in the base TestCase.
- Do not invent Fortis fields or endpoints. Only add what you can confirm from the
  Fortis docs or a recorded, scrubbed response, and add a fixture for it.
- Code style: Spatie Laravel guidelines, Pint strict rules (`declare(strict_types=1)`,
  strict comparisons, final classes), imports over FQCNs, early returns, no else.

## Layout
- `src/Actions/<Domain>/<VerbNoun>.php`: one action per API operation (see `.ai/rules/actions.md`).
- `src/Fortis.php` + `src/Facades/Fortis.php`: thin entry point composing the actions.
- `src/Http/FortisHttpClient.php`: the only class that talks HTTP (read retries with
  the status allowlist, backoff, timeouts, uncached polling, debug logging without
  secrets). Writes (POST/PATCH) are sent once; their failures carry a `RequestOutcome`
  (`ConnectionFailure` maps the cURL errno).
- `src/Http/WriteRetry.php`: resends a write only when provably safe and resolves
  replays through a callback from the action; otherwise `FortisOutcomeUnknown`.
- `src/Config/FortisConfig.php`: validated config value object, resolved per use.
- `src/Data`, `src/Enums`, `src/Exceptions`: typed DTOs, tolerant enums, typed errors.

## Commands
- `composer check` is the one gate: `composer validate --strict`, Pint `--test`,
  PHPStan level max (no baseline), Rector dry-run, Pest, type coverage 100,
  mutation testing (min 95, `--everything --covered-only`).
- Mutation testing needs a coverage driver. CI uses pcov. Under Laravel Herd, run that
  step as `herd coverage vendor/bin/pest --mutate --everything --covered-only --parallel --min=95`
  (Herd's PHP binary ignores ini overrides, so `composer test:mutate` finds no driver).
- `composer lint` and `composer refactor` apply fixes.

## Rule files
See `.ai/rules/` for actions, arch and tests.
