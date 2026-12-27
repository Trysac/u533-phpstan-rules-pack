<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Tests;

use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Trysac\PhpstanRulesPack\Configuration;
use Trysac\PhpstanRulesPack\Rules\LayerDependencyRule;

/**
 * @extends RuleTestCase<LayerDependencyRule>
 *
 * @internal
 */
final class LayerDependencyRuleTest extends RuleTestCase
{
    private bool $enabled = true;

    private bool $domainMayUseInfrastructure = false;

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function forms(): iterable
    {
        yield 'parameter type' => [implode("\n", ['final class FormParam', '{', '    public function run(Db $db): void', '    {', '    }', '}', '']), 11];

        yield 'return type' => [implode("\n", ['final class FormReturn', '{', '    public function run(): Db', '    {', '        throw new \LogicException();', '    }', '}', '']), 11];

        yield 'new' => [implode("\n", ['final class FormNew', '{', '    public function run(): void', '    {', '        new Db();', '    }', '}', '']), 13];

        yield 'static call' => [implode("\n", ['final class FormStatic', '{', '    public function run(): void', '    {', '        Db::open();', '    }', '}', '']), 13];

        yield 'extends' => [implode("\n", ['final class FormExtends extends Db', '{', '}', '']), 9];

        yield 'attribute' => [implode("\n", ['#[Db]', 'final class FormAttribute', '{', '}', '']), 9];
    }

    public function testReportsTheUseAtItsLine(): void
    {
        $this->analyse([__DIR__ . '/fixtures/order.php.txt'], [[self::message(), 13]]);
    }

    #[DataProvider('forms')]
    public function testDetectsTheDependencyInEveryForm(string $body, int $line): void
    {
        $this->analyseSource($body, [[self::message(), $line]]);
    }

    public function testAllowedDependencyGivesNoError(): void
    {
        $this->domainMayUseInfrastructure = true;
        $this->analyse([__DIR__ . '/fixtures/order.php.txt'], []);
    }

    public function testCanBeTurnedOff(): void
    {
        $this->enabled = false;
        $this->analyse([__DIR__ . '/fixtures/order.php.txt'], []);
    }

    public function testIdentifier(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/fixtures/order.php.txt']);
        self::assertNotEmpty($errors);
        foreach ($errors as $error) {
            self::assertSame('rulesPack.layerDependency', $error->getIdentifier());
        }
    }

    protected function getRule(): LayerDependencyRule
    {
        return new LayerDependencyRule(Configuration::fromArray([
            'layers' => ['Domain' => 'App\Domain', 'Infrastructure' => 'App\Infrastructure'],
            'allowed' => ['Domain' => $this->domainMayUseInfrastructure ? ['Infrastructure'] : []],
            'layerDependency' => $this->enabled,
        ]));
    }

    private static function message(): string
    {
        return 'Layer "Domain" must not depend on layer "Infrastructure" (App\Infrastructure\Db). Depend on an abstraction that "Domain" owns, or move the code to an allowed layer.';
    }

    /**
     * @param list<array{0: string, 1: int}> $expected
     */
    private function analyseSource(string $body, array $expected): void
    {
        $header = implode("\n", ['<?php', '', 'declare(strict_types=1);', '', 'namespace App\Domain;', '', 'use App\Infrastructure\Db;', '']);
        $path = tempnam(sys_get_temp_dir(), 'rp');
        self::assertIsString($path);

        try {
            file_put_contents($path, $header . "\n" . $body);
            $this->analyse([$path], $expected);
        } finally {
            unlink($path);
        }
    }
}
