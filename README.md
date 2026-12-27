# phpstan-rules-pack

PHPStan checks types, not the decisions of a team: which layer may use which, or that nobody swallows an exception. This extension adds five rules, configured in `phpstan.neon`, each with a stable error identifier and a message that says how to fix the case.

## Installation

The package is not published on Packagist. Install it from the repository:

```bash
composer config repositories.rules-pack vcs https://github.com/Trysac/u533-phpstan-rules-pack
composer require --dev trysac/u533-phpstan-rules-pack:dev-main
```

Requires PHP 8.4 or later and `phpstan/phpstan` `>=2.1,<3`.

## Configuration

Include the extension file and set the `rulesPack` parameters in `phpstan.neon`:

```neon
includes:
    - vendor/trysac/u533-phpstan-rules-pack/src/extension.neon

parameters:
    rulesPack:
        layers: {Domain: 'App\Domain', Infrastructure: 'App\Infrastructure'}
        allowed: {Domain: []}
        clockLayers: [Domain]
        valueObjectAttributes: ['App\ValueObject']
        looseComparison: false
```

Options:

- `layers`: layer name to a namespace prefix or a list of prefixes. The longest matching prefix wins, matched on segment boundaries.
- `allowed`: layer name to the layers it may use. A layer missing from the map is unrestricted; `[]` means it may use no other layer. A layer may always use itself.
- `clockLayers`: layers in which the current time must be read from an injected clock.
- `valueObjectAttributes`: fully qualified attribute names that mark a value object (case-insensitive).
- One boolean per rule (`layerDependency`, `swallowedException`, `directClock`, `looseComparison`, `mutableValueObject`); `false` switches that rule off. Every rule is on by default.

## Rules

| Identifier | Reports |
|---|---|
| `rulesPack.layerDependency` | use of a class of a forbidden layer in a parameter type, return type, property type, `new`, static call, class constant, static property, `instanceof`, `catch`, `extends`, `implements` or attribute. `self`, `static` and `parent` are ignored. |
| `rulesPack.swallowedException` | a `catch` block that does not throw, does not return a value and does not pass the caught variable to a call. |
| `rulesPack.directClock` | inside a clock layer: `new DateTime()`, `new DateTimeImmutable()` (no argument or `'now'`), `time()`, `microtime()`, `hrtime()`, and `date()` or `gmdate()` called with one argument. |
| `rulesPack.looseComparison` | `==` or `!=` between a string and an integer. |
| `rulesPack.mutableValueObject` | a public property that is not `readonly` (including promoted constructor parameters) in a class marked with a configured attribute. |

Limits of the rules: no automatic fixes; a public property with asymmetric visibility such as `public private(set)` is still reported; the layer of code is taken from its namespace, and dependencies are read only from names written directly in the node, not through aliases, variables or dynamic class names.

## Usage

```php
<?php
require 'vendor/autoload.php';

use Trysac\PhpstanRulesPack\Configuration;

$config = Configuration::fromArray([
    'layers' => ['Domain' => 'App\Domain', 'Infrastructure' => 'App\Infrastructure'],
    'allowed' => ['Domain' => []],
]);
var_dump($config->layerOf('App\Domain\Order'), $config->mayDepend('Domain', 'Infrastructure'));
```

## Public API

- `Trysac\PhpstanRulesPack\Configuration::fromArray(array $raw): Configuration` builds the validated, immutable configuration.
- `Configuration::isEnabled(string $rule): bool`, `layerOf(string $name): ?string`, `mayDepend(string $from, string $to): bool`, `isClockLayer(?string $layer): bool`, `isValueObjectAttribute(string $name): bool`.
- `Configuration::RULES`, `MAX_LAYERS` (100), `MAX_ENTRIES` (500), `MAX_LENGTH` (200 characters per string).
- Errors: `InvalidConfigurationException` is raised for an unknown or malformed option or an unknown layer; its `errorCode()` is `rulesPack.invalidConfiguration`. Both extend `RulesPackException`, which extends `\InvalidArgumentException`. Messages clip any input longer than 60 characters.

## How to verify

```bash
composer install
php vendor/bin/phpunit
```

The suite includes a test that runs PHPStan at level `max` as a separate process on the package's own `src`.

## Security

See [docs/SECURITY.md](docs/SECURITY.md).
