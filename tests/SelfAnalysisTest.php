<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Runs PHPStan as a separate process with the rules of this package registered.
 *
 * @internal
 */
final class SelfAnalysisTest extends TestCase
{
    private const TEMPLATE = <<<'NEON'
        parametersSchema:
            rulesPack: arrayOf(mixed())
        parameters:
            level: max
            paths:
                - '__PATH__'
            rulesPack: __OPTIONS__
        services:
            rulesPackConfiguration:
                factory: Trysac\PhpstanRulesPack\Configuration::fromArray(%rulesPack%)
            rulesPackLayerDependency:
                class: Trysac\PhpstanRulesPack\Rules\LayerDependencyRule
                tags: [phpstan.rules.rule]
            rulesPackSwallowedException:
                class: Trysac\PhpstanRulesPack\Rules\SwallowedExceptionRule
                tags: [phpstan.rules.rule]
            rulesPackDirectClock:
                class: Trysac\PhpstanRulesPack\Rules\DirectClockRule
                tags: [phpstan.rules.rule]
            rulesPackLooseComparison:
                class: Trysac\PhpstanRulesPack\Rules\LooseComparisonRule
                tags: [phpstan.rules.rule]
            rulesPackMutableValueObject:
                class: Trysac\PhpstanRulesPack\Rules\MutableValueObjectRule
                tags: [phpstan.rules.rule]
        NEON;

    private const OWN_OPTIONS = <<<'NEON'
        {layers: {Core: 'Trysac\PhpstanRulesPack', Rules: 'Trysac\PhpstanRulesPack\Rules'}, allowed: {Core: [], Rules: [Core]}, clockLayers: [Rules, Core]}
        NEON;

    private const BAD_OPTIONS = <<<'NEON'
        {layers: {Domain: 'App\Domain', Infrastructure: 'App\Infrastructure'}, allowed: {Domain: []}, clockLayers: [Domain], valueObjectAttributes: ['App\ValueObject']}
        NEON;

    public function testThePackagesOwnSourcePassesItsRulesAtLevelMax(): void
    {
        [$code, $output] = $this->analyse(dirname(__DIR__) . '/src', self::OWN_OPTIONS);

        self::assertSame(0, $code, $output);
    }

    public function testTheRulesRunInTheSeparateProcess(): void
    {
        $source = implode("\n", [
            '<?php', '', 'declare(strict_types=1);', '', 'namespace App\Domain;', '', 'use App\Infrastructure\Db;', '',
            '#[\App\ValueObject]', 'final class Order', '{', '    public int $id = 0;', '',
            '    public function run(string $s, int $i): bool', '    {', '        try {', '            new Db();',
            '        } catch (\Throwable $e) {', '        }', '        time();', '', '        return $s == $i;', '    }', '}', '',
        ]);
        $file = sys_get_temp_dir() . '/rules-pack-' . bin2hex(random_bytes(6)) . '.php';
        file_put_contents($file, $source);

        try {
            [$code, $output] = $this->analyse($file, self::BAD_OPTIONS);
        } finally {
            unlink($file);
        }

        self::assertSame(1, $code, $output);
        foreach (['must not depend on layer', 'is swallowed', 'Direct clock access', 'Loose comparison', 'is public and mutable'] as $fragment) {
            self::assertStringContainsString($fragment, $output);
        }
    }

    public function testARuleIsTurnedOffInTheNeonParameters(): void
    {
        $source = implode("\n", [
            '<?php', '', 'declare(strict_types=1);', '', 'namespace App\Domain;', '',
            'final class Cmp', '{', '    public function run(string $s, int $i): bool', '    {', '        return $s == $i;', '    }', '}', '',
        ]);
        $file = sys_get_temp_dir() . '/rules-pack-' . bin2hex(random_bytes(6)) . '.php';
        file_put_contents($file, $source);

        try {
            [$on] = $this->analyse($file, '{looseComparison: true}');
            $line = 'rulesPack: {looseComparison: false}';
            [$code, $output] = $this->analyse($file, substr($line, strlen('rulesPack: ')));
        } finally {
            unlink($file);
        }

        self::assertSame(1, $on);
        self::assertSame(0, $code, $output);
    }

    /**
     * @return array{int, string}
     */
    private function analyse(string $path, string $options): array
    {
        $root = dirname(__DIR__);
        $binary = $root . '/vendor/bin/phpstan';
        self::assertFileExists($binary);

        $config = sys_get_temp_dir() . '/rules-pack-' . bin2hex(random_bytes(6)) . '.neon';
        file_put_contents($config, str_replace(['__PATH__', '__OPTIONS__'], [$path, $options], self::TEMPLATE));

        try {
            $pipes = [];
            $process = proc_open(
                [PHP_BINARY, $binary, 'analyse', '--configuration=' . $config, '--no-progress', '--error-format=json', '--memory-limit=1G'],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                $root,
            );
            self::assertIsResource($process);
            $out = $pipes[1] ?? null;
            $err = $pipes[2] ?? null;
            self::assertIsResource($out);
            self::assertIsResource($err);
            $stdout = stream_get_contents($out);
            $stderr = stream_get_contents($err);
            fclose($out);
            fclose($err);
            $code = proc_close($process);
        } finally {
            unlink($config);
        }

        return [$code, (false === $stdout ? '' : $stdout) . (false === $stderr ? '' : $stderr)];
    }
}
