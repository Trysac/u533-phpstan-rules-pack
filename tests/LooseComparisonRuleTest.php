<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Tests;

use PHPStan\Testing\RuleTestCase;
use Trysac\PhpstanRulesPack\Configuration;
use Trysac\PhpstanRulesPack\Rules\LooseComparisonRule;

/**
 * @extends RuleTestCase<LooseComparisonRule>
 *
 * @internal
 */
final class LooseComparisonRuleTest extends RuleTestCase
{
    private bool $enabled = true;

    public function testReportsOnlyLooseStringToIntegerComparisons(): void
    {
        $this->analyse([__DIR__ . '/fixtures/loose.php.txt'], [
            ['Loose comparison "==" between string and int. Use "===" or cast one side explicitly.', 11],
            ['Loose comparison "!=" between string and int. Use "!==" or cast one side explicitly.', 13],
        ]);
    }

    public function testCanBeTurnedOff(): void
    {
        $this->enabled = false;
        $this->analyse([__DIR__ . '/fixtures/loose.php.txt'], []);
    }

    public function testIdentifier(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/fixtures/loose.php.txt']);
        self::assertNotEmpty($errors);
        foreach ($errors as $error) {
            self::assertSame('rulesPack.looseComparison', $error->getIdentifier());
        }
    }

    protected function getRule(): LooseComparisonRule
    {
        return new LooseComparisonRule(Configuration::fromArray(['looseComparison' => $this->enabled]));
    }
}
