# Architecture

The library is a set of five PHPStan rules plus one validated, immutable `Configuration`.

- `Configuration` (`src/Configuration.php`) parses the `rulesPack` options once. It rejects unknown options, malformed values, unknown layers and values beyond the limits (100 layers, 500 entries per list, 200 characters per string) with `InvalidConfigurationException`, a `RulesPackException` subclass with the code `rulesPack.invalidConfiguration`.
- Each rule in `src/Rules` receives the `Configuration`, returns no error when its flag is off, and builds errors with an identifier `rulesPack.*`.
- `LayerDependencyRule` listens to every node and reads the names that node declares directly: parameter, return and property types, `new`, static access, `instanceof`, `catch`, `extends`, `implements` and attributes. The layer of the current code comes from the namespace in the PHPStan scope; the longest matching namespace prefix wins.
- `SwallowedExceptionRule` searches the catch body for a `throw`, a `return` with a value, or a call that receives the caught variable.
- `DirectClockRule` listens to call-like nodes and checks them only inside clock layers.
- `LooseComparisonRule` listens to binary operations and compares the scope types of both operands.
- `MutableValueObjectRule` listens to class nodes and checks marked classes for public non-readonly properties.
- `src/extension.neon` declares the `rulesPack` parameter and registers the five rules as `phpstan.rules.rule` services.

The package's own `src` is checked at level `max` by `SelfAnalysisTest`, which writes a neon file at run time and starts PHPStan with `proc_open`.
