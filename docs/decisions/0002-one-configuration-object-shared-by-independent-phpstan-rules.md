# One configuration object shared by independent PHPStan rules

Status: accepted (generated, pending human review)

## Context

The rules need shared, validated settings (layers, allowed dependencies, clock layers, value object attributes, switches). PHPStan parameters are untyped arrays, and a typo in a layer name would silently disable a rule.

## Decision

A single immutable Configuration is built from the rulesPack parameters by Configuration::fromArray, which rejects unknown options and unknown layers with a typed error that names the offender and lists the known layers, and enforces size limits. Each rule is a separate class taking the Configuration and checking its own on/off flag. The layer of the code is derived from the scope namespace and the dependency rule resolves names of the AST nodes with a longest-prefix match.

## Consequences

Misconfiguration fails fast with a clear message and rules are independently testable with RuleTestCase. LayerDependencyRule listens to every node, which costs a little speed. No extension.neon is shipped because .neon is not an allowed output type, so users copy the neon block from the README.
