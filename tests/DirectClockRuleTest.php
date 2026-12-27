<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Tests;

use PHPStan\Testing\RuleTestCase;
use Trysac\PhpstanRulesPack\Configuration;
use Trysac\PhpstanRulesPack\Rules\DirectClockRule;

/**
 * @extends RuleTestCase<DirectClockRule>
 *
 * @internal
 */
final class DirectClockRuleTest extends RuleTestCase
{
    private bool $enabled = true;

    private bool $clockLayer = true;

    public function testReportsDirectClockAccessInAConfiguredLayer(): void
    {
        $this->analyse([__DIR__ . '/fixtures/clock.php.txt'], [
            [self::message('new DateTimeImmutable()'), 11],
            [self::message('time()'), 12],
            [self::message('date()'), 13],
            [self::message("new DateTime('now')"), 16],
            [self::message('microtime()'), 17],
        ]);
    }

    public function testIgnoresLayersThatAreNotConfigured(): void
    {
        $this->clockLayer = false;
        $this->analyse([__DIR__ . '/fixtures/clock.php.txt'], []);
    }

    public function testIgnoresCodeOutsideEveryLayer(): void
    {
        $this->analyse([__DIR__ . '/fixtures/loose.php.txt'], []);
    }

    public function testCanBeTurnedOff(): void
    {
        $this->enabled = false;
        $this->analyse([__DIR__ . '/fixtures/clock.php.txt'], []);
    }

    public function testIdentifier(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/fixtures/clock.php.txt']);
        self::assertNotEmpty($errors);
        foreach ($errors as $error) {
            self::assertSame('rulesPack.directClock', $error->getIdentifier());
        }
    }

    protected function getRule(): DirectClockRule
    {
        return new DirectClockRule(Configuration::fromArray([
            'layers' => ['Domain' => 'App\Domain', 'Other' => 'App\Other'],
            'clockLayers' => $this->clockLayer ? ['Domain'] : ['Other'],
            'directClock' => $this->enabled,
        ]));
    }

    private static function message(string $what): string
    {
        return sprintf('Direct clock access (%s) in layer "Domain". Inject a clock (for example a PSR-20 ClockInterface) and read the time from it.', $what);
    }
}
