---
paths:
  - 'tests/Arch/**'
---

# Arch

## Mutation-check every arch rule
Before adding an arch rule, add a throwaway file with the exact violation, watch the rule
fail, then delete the file (do not use git to restore). A rule that cannot fail is worse than
no rule.

## Pest Arch cannot see what it cannot autoload, traits or inline FQCNs
`->not->toUse('Lunar')` stays green when Lunar is not installed, which is always the case
here. That is why `ArchTest` also scans name tokens of every `src` file for Lunar, Livewire,
Filament and Inertia. For ambient-state rules, assert on function names
(`->not->toUse(['config', 'app', ...])`): those do fail.

## Fixture lint is an arch rule too
`FixtureLintTest` fails on any 24-hex id not in `FixtureLint::ALLOWED_IDS`, email addresses,
13 to 19 digit runs and key-shaped strings. Mutation-check changes to it the same way.
