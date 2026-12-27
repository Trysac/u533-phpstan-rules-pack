# Security notes

## Threat model

`trysac/u533-phpstan-rules-pack` is a library without network access, file writes or shell calls. It reads its configuration array and inspects the PHP syntax tree that PHPStan provides. It does not execute the analysed code.

Defended:

- Malformed configuration: every option is type-checked; unknown options and unknown layers are rejected with `InvalidConfigurationException`.
- Oversized configuration: at most 100 layers, 500 entries per list and 200 characters per string.
- Long hostile input in messages: names longer than 60 characters are cut before they are placed in an exception message.
- Namespace matching: prefixes match whole namespace segments, so `App\DomainX` is not treated as inside `App\Domain`.

Not defended:

- Trusted configuration: the `rulesPack` parameters are PHP values from `phpstan.neon`; the library does not authenticate their source.
- Evasion inside analysed code: dependencies reached through aliases, variables, dynamic class names or indirect calls are not reported; `layerDependency` reads only the names written directly in a node.
- Layer identity by namespace only: code whose namespace does not match a configured prefix belongs to no layer and is not checked.
- Supply chain: the package depends on `phpstan/phpstan` `>=2.1,<3`; its integrity is the responsibility of Composer and the repository owner.
- Test process: `SelfAnalysisTest` starts a child PHP process through `proc_open` on temporary files; it is a test-only path.
