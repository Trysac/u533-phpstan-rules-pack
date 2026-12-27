# Testing

## Running

```sh
php vendor/bin/phpunit
```

## Test files

- `tests/ConfigurationTest.php`: defaults, layer resolution by longest prefix on segment boundaries, dependency and clock decisions, rejection of unknown or malformed options and layers, size limits, clipping of long input in messages, the base exception code and cause. It includes a property-style test that compares `layerOf()` with a naive longest-prefix search over 200 names generated with `mt_srand(42)`.
- `tests/LayerDependencyRuleTest.php`: the dependency in `tests/fixtures/order.php.txt` at its line; six forms (parameter type, return type, `new`, static call, `extends`, attribute) through a data provider that writes temporary files; an allowed dependency; the rule turned off; the identifier.
- `tests/SwallowedExceptionRuleTest.php`: only the empty catch in `tests/fixtures/swallowed.php.txt` is reported; an empty one-line catch; the rule turned off; the identifier.
- `tests/DirectClockRuleTest.php`: the clock calls in `tests/fixtures/clock.php.txt`; no report outside a configured clock layer; code outside every layer; the rule turned off; the identifier.
- `tests/LooseComparisonRuleTest.php`: the loose comparisons in `tests/fixtures/loose.php.txt`; the rule turned off; the identifier.
- `tests/MutableValueObjectRuleTest.php`: public mutable properties of the marked class in `tests/fixtures/mutable.php.txt`, and none in an unmarked class; the rule turned off; the identifier.
- `tests/SelfAnalysisTest.php`: runs PHPStan at level `max` as a separate process on `src` with the package's rules; a file with several violations must fail with all five messages; a rule turned off through the neon parameters.

Each rule test extends PHPStan's `RuleTestCase` and checks exact messages and lines.

## Fixtures

`tests/fixtures/` holds `clock.php.txt`, `loose.php.txt`, `mutable.php.txt`, `order.php.txt` and `swallowed.php.txt`. Tests read them with `__DIR__ . '/fixtures/...'`.

## Policy

- Tests make no network calls and do not depend on the wall clock.
- `SelfAnalysisTest` requires `vendor/bin/phpstan` to be installed.
