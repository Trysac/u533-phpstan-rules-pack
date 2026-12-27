<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Tests;

use PHPStan\Testing\RuleTestCase;
use Trysac\PhpstanRulesPack\Configuration;
use Trysac\PhpstanRulesPack\Rules\MutableValueObjectRule;

/**
 * @extends RuleTestCase<MutableValueObjectRule>
 *
 * @internal
 */
final class MutableValueObjectRuleTest extends RuleTestCase
{
    private bool $enabled = true;

    public function testReportsPublicMutablePropertiesOfMarkedClassesOnly(): void
    {
        $this->analyse([__DIR__ . '/fixtures/mutable.php.txt'], [
            ['Property $amount of value object Money is public and mutable. Declare it readonly.', 10],
            ['Property $label of value object Money is public and mutable. Declare it readonly.', 14],
        ]);
    }

    public function testCanBeTurnedOff(): void
    {
        $this->enabled = false;
        $this->analyse([__DIR__ . '/fixtures/mutable.php.txt'], []);
    }

    public function testIdentifier(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/fixtures/mutable.php.txt']);
        self::assertNotEmpty($errors);
        foreach ($errors as $error) {
            self::assertSame('rulesPack.mutableValueObject', $error->getIdentifier());
        }
    }

    protected function getRule(): MutableValueObjectRule
    {
        return new MutableValueObjectRule(Configuration::fromArray([
            'valueObjectAttributes' => ['App\Marker\ValueObject'],
            'mutableValueObject' => $this->enabled,
        ]));
    }
}
