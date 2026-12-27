<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Trysac\PhpstanRulesPack\Configuration;

/**
 * Reports reads of the current time in the layers that must receive a clock.
 *
 * @implements Rule<CallLike>
 */
final class DirectClockRule implements Rule
{
    /** Identifier of the errors of this rule. */
    public const IDENTIFIER = 'rulesPack.directClock';

    /**
     * Creates the rule.
     *
     * @param Configuration $configuration the validated configuration
     */
    public function __construct(private readonly Configuration $configuration) {}

    /**
     * Returns the node type the rule listens to.
     */
    public function getNodeType(): string
    {
        return CallLike::class;
    }

    /**
     * Reports a direct clock access inside a configured layer.
     *
     * @param CallLike $node
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->configuration->isEnabled('directClock')) {
            return [];
        }
        $layer = $this->configuration->layerOf($scope->getNamespace() ?? '');
        if (null === $layer || !$this->configuration->isClockLayer($layer)) {
            return [];
        }
        $what = self::describe($node);
        if (null === $what) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Direct clock access (%s) in layer "%s". Inject a clock (for example a PSR-20 ClockInterface) and read the time from it.',
                $what,
                $layer,
            ))->identifier(self::IDENTIFIER)->line($node->getStartLine())->build(),
        ];
    }

    private static function describe(CallLike $node): ?string
    {
        if ($node instanceof New_ && $node->class instanceof Name) {
            $class = $node->class->toString();
            if (!in_array(strtolower($class), ['datetime', 'datetimeimmutable'], true)) {
                return null;
            }
            $first = $node->getArgs()[0] ?? null;
            if (null === $first) {
                return sprintf('new %s()', $class);
            }
            if ($first->value instanceof String_ && 'now' === strtolower(trim($first->value->value))) {
                return sprintf("new %s('now')", $class);
            }

            return null;
        }
        if ($node instanceof FuncCall && $node->name instanceof Name && !$node->isFirstClassCallable()) {
            $function = strtolower($node->name->toString());
            $count = count($node->getArgs());
            if (in_array($function, ['time', 'microtime', 'hrtime'], true)
                || (in_array($function, ['date', 'gmdate'], true) && 1 === $count)) {
                return $function . '()';
            }
        }

        return null;
    }
}
