# Stack

## Used

| Tool | Why |
|---|---|
| PHP 8.4 | Runtime; the code uses `declare(strict_types=1)` in every file, typed class constants and `new` without parentheses. |
| Composer | Installs the package and its dev dependencies; PSR-4 autoloading of `Trysac\PhpstanRulesPack`. |
| PHPStan `>=2.1,<3` | Required dependency. Provides the `Rule`, `RuleErrorBuilder`, `Scope` and `RuleTestCase` APIs. |
| PHP-Parser (through PHPStan) | Provides the node classes the rules inspect and `NodeFinder`. |
| PHPUnit | Test framework; the tests use attributes such as `#[DataProvider]`. |

## Discarded

| Tool | Why not |
|---|---|
| None recorded | No alternative tool is documented for this project. |
