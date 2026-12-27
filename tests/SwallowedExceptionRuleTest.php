<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Tests;

use PHPStan\Testing\RuleTestCase;
use Trysac\PhpstanRulesPack\Configuration;
use Trysac\PhpstanRulesPack\Rules\SwallowedExceptionRule;

/**
 * @extends RuleTestCase<SwallowedExceptionRule>
 *
 * @internal
 */
final class SwallowedExceptionRuleTest extends RuleTestCase
{
    private bool $enabled = true;

    public function testOnlyTheEmptyCatchIsReported(): void
    {
        $this->analyse([__DIR__ . '/fixtures/swallowed.php.txt'], [
            ['The exception caught here is swallowed. Rethrow it, wrap it as the previous exception, return a value or pass it to a handler.', 13],
        ]);
    }

    public function testEmptyCatchOfThrowableOnOneLine(): void
    {
        $code = 'catch (\Throwable $e) {}';
        $path = tempnam(sys_get_temp_dir(), 'rp');
        self::assertIsString($path);

        try {
            file_put_contents($path, implode("\n", [
                '<?php', '', 'namespace App\Sample;', '', 'function f(): void', '{', '    try {',
                '        throw new \Exception();', '    } ' . $code, '}', '',
            ]));
            $this->analyse([$path], [
                ['The exception caught here is swallowed. Rethrow it, wrap it as the previous exception, return a value or pass it to a handler.', 9],
            ]);
        } finally {
            unlink($path);
        }
    }

    public function testCanBeTurnedOff(): void
    {
        $this->enabled = false;
        $this->analyse([__DIR__ . '/fixtures/swallowed.php.txt'], []);
    }

    public function testIdentifier(): void
    {
        $errors = $this->gatherAnalyserErrors([__DIR__ . '/fixtures/swallowed.php.txt']);
        self::assertNotEmpty($errors);
        foreach ($errors as $error) {
            self::assertSame('rulesPack.swallowedException', $error->getIdentifier());
        }
    }

    protected function getRule(): SwallowedExceptionRule
    {
        return new SwallowedExceptionRule(Configuration::fromArray(['swallowedException' => $this->enabled]));
    }
}
