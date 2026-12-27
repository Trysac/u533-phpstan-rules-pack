<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\PhpstanRulesPack\Configuration;
use Trysac\PhpstanRulesPack\InvalidConfigurationException;
use Trysac\PhpstanRulesPack\RulesPackException;

/**
 * @internal
 */
final class ConfigurationTest extends TestCase
{
    public function testEveryRuleIsEnabledByDefault(): void
    {
        $config = Configuration::fromArray([]);
        foreach (Configuration::RULES as $rule) {
            self::assertTrue($config->isEnabled($rule));
        }
        self::assertNull($config->layerOf('Any\Name'));
    }

    public function testOrderClassResolvesToItsLayer(): void
    {
        $config = Configuration::fromArray(['layers' => ['Domain' => 'App\Domain']]);
        self::assertSame('Domain', $config->layerOf('App\Domain\Order'));
    }

    public function testARuleCanBeTurnedOff(): void
    {
        $config = Configuration::fromArray(['looseComparison' => false]);
        self::assertFalse($config->isEnabled('looseComparison'));
        self::assertTrue($config->isEnabled('directClock'));
    }

    public function testAnUnknownLayerNamesItAndTheKnownLayers(): void
    {
        try {
            Configuration::fromArray([
                'layers' => ['Domain' => 'App\Domain', 'Infrastructure' => 'App\Infrastructure'],
                'allowed' => ['Domian' => []],
            ]);
            self::fail('An exception was expected.');
        } catch (InvalidConfigurationException $error) {
            self::assertStringContainsString('Domian', $error->getMessage());
            self::assertStringContainsString('Domain, Infrastructure', $error->getMessage());
            self::assertSame('rulesPack.invalidConfiguration', $error->errorCode());
        }
    }

    public function testAnUnknownTargetAndClockLayerAreRejected(): void
    {
        $layers = ['Domain' => 'App\Domain'];
        $this->assertInvalid(['layers' => $layers, 'allowed' => ['Domain' => ['Nope']]], 'Nope');
        $this->assertInvalid(['layers' => $layers, 'clockLayers' => ['Nope']], 'Nope');
    }

    public function testAnUnknownOptionIsRejected(): void
    {
        $this->assertInvalid(['looseComparsion' => false], 'looseComparsion');
    }

    public function testMalformedOptionsAreRejected(): void
    {
        $this->assertInvalid(['looseComparison' => 'no'], 'looseComparison');
        $this->assertInvalid(['layers' => 'x'], 'layers');
        $this->assertInvalid(['allowed' => 'x'], 'allowed');
        $this->assertInvalid(['layers' => ['A' => [1]]], 'layers');
        $this->assertInvalid(['layers' => ['A' => 5]], 'layers');
        $this->assertInvalid(['layers' => ['A' => ['']]], 'layers');
        $this->assertInvalid(['layers' => ['' => 'X']], 'layers');
    }

    public function testSizeLimitsAreEnforced(): void
    {
        $many = [];
        for ($i = 0; $i <= Configuration::MAX_LAYERS; ++$i) {
            $many['L' . $i] = 'N' . $i;
        }
        $this->assertInvalid(['layers' => $many], 'layers');
        $this->assertInvalid(['valueObjectAttributes' => array_fill(0, Configuration::MAX_ENTRIES + 1, 'A')], 'valueObjectAttributes');
        $this->assertInvalid(['valueObjectAttributes' => [str_repeat('a', Configuration::MAX_LENGTH + 1)]], 'valueObjectAttributes');
    }

    public function testLongInputIsClippedInMessages(): void
    {
        $long = str_repeat('x', 150);
        try {
            Configuration::fromArray(['allowed' => [$long => []]]);
            self::fail('An exception was expected.');
        } catch (InvalidConfigurationException $error) {
            self::assertStringNotContainsString($long, $error->getMessage());
            self::assertLessThan(200, strlen($error->getMessage()));
        }
    }

    public function testNullListsAndSingleStringsAreAccepted(): void
    {
        $config = Configuration::fromArray([
            'layers' => ['Domain' => 'App\Domain'],
            'allowed' => ['Domain' => null],
            'valueObjectAttributes' => '\App\Vo',
        ]);
        self::assertSame('Domain', $config->layerOf('\App\Domain\X'));
        self::assertTrue($config->isValueObjectAttribute('app\vo'));
        self::assertFalse($config->isValueObjectAttribute('App\Other'));
    }

    public function testLayerResolutionUsesTheLongestPrefixOnSegmentBoundaries(): void
    {
        $config = Configuration::fromArray([
            'layers' => ['Domain' => 'App\Domain', 'Sub' => 'App\Domain\Sub'],
        ]);
        self::assertSame('Domain', $config->layerOf('App\Domain'));
        self::assertSame('Sub', $config->layerOf('app\domain\sub\Y'));
        self::assertNull($config->layerOf('App\DomainX\Y'));
    }

    public function testDependencyDecisions(): void
    {
        $config = Configuration::fromArray([
            'layers' => ['Domain' => 'App\Domain', 'Infrastructure' => 'App\Infrastructure', 'Ui' => 'App\Ui'],
            'allowed' => ['Domain' => [], 'Ui' => ['Domain']],
            'clockLayers' => ['Domain'],
        ]);
        self::assertFalse($config->mayDepend('Domain', 'Infrastructure'));
        self::assertTrue($config->mayDepend('Domain', 'Domain'));
        self::assertTrue($config->mayDepend('Ui', 'Domain'));
        self::assertFalse($config->mayDepend('Ui', 'Infrastructure'));
        self::assertTrue($config->mayDepend('Infrastructure', 'Domain'));
        self::assertTrue($config->isClockLayer('Domain'));
        self::assertFalse($config->isClockLayer('Ui'));
        self::assertFalse($config->isClockLayer(null));
    }

    public function testLayerOfMatchesANaiveLongestPrefixSearch(): void
    {
        mt_srand(42);
        $prefixes = ['App\Domain' => 'Domain', 'App\Domain\Sub' => 'Sub', 'App' => 'Root', 'Lib\Core' => 'Core'];
        $config = Configuration::fromArray([
            'layers' => ['Domain' => 'App\Domain', 'Sub' => 'App\Domain\Sub', 'Root' => 'App', 'Core' => 'Lib\Core'],
        ]);
        $parts = ['App', 'Domain', 'Sub', 'Lib', 'Core', 'Other', 'DomainX'];
        for ($i = 0; $i < 200; ++$i) {
            $segments = [];
            for ($j = mt_rand(1, 4); $j > 0; --$j) {
                $segments[] = $parts[mt_rand(0, count($parts) - 1)];
            }
            $name = implode('\\', $segments);
            self::assertSame(self::naive($prefixes, $name), $config->layerOf($name), $name);
        }
    }

    public function testTheBaseExceptionKeepsItsCodeAndCause(): void
    {
        $cause = new \RuntimeException('cause');
        $error = new RulesPackException('boom', 'rulesPack.custom', $cause);
        self::assertSame('rulesPack.custom', $error->errorCode());
        self::assertSame($cause, $error->getPrevious());
        self::assertSame('rulesPack.error', new RulesPackException('x')->errorCode());
    }

    /**
     * @param array<string, string> $prefixes
     */
    private static function naive(array $prefixes, string $name): ?string
    {
        $best = null;
        $length = -1;
        foreach ($prefixes as $prefix => $layer) {
            $matches = $name === $prefix || str_starts_with($name, $prefix . '\\');
            if ($matches && strlen($prefix) > $length) {
                $best = $layer;
                $length = strlen($prefix);
            }
        }

        return $best;
    }

    /**
     * @param array<array-key, mixed> $raw
     */
    private function assertInvalid(array $raw, string $fragment): void
    {
        try {
            Configuration::fromArray($raw);
            self::fail('An exception was expected.');
        } catch (InvalidConfigurationException $error) {
            self::assertStringContainsString($fragment, $error->getMessage());
        }
    }
}
