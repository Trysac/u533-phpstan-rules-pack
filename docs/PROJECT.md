# Project record

## Objective

PHPStan rules for layered PHP code: forbidden dependencies between layers, swallowed exceptions, clock access and loose comparisons. PHPStan checks types but not a team's architecture decisions; this extension adds those checks with configuration, stable identifiers and messages that say how to fix each case.

## Scope

- In scope: the five rules `rulesPack.layerDependency`, `rulesPack.swallowedException`, `rulesPack.directClock`, `rulesPack.looseComparison` and `rulesPack.mutableValueObject`, their configuration, and the public API documented in [README.md](../README.md).
- Out of scope: automatic fixes, framework-specific rules, and types that PHPStan already checks.

## Timeline

| Date | Event                                                 |
| ---- | ----------------------------------------------------- |
| 2026 | Repository created from the factory utility template. |

## Effort metrics

Values that have not been measured are shown as pending measurement.

| Metric                  | Value               |
| ----------------------- | ------------------- |
| Tokens (input / output) | 399938 / 89639      |
| Hours (human)           | pending measurement |
| Cost (USD)              | 0.6289              |
