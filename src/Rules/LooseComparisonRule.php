<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Trysac\PhpstanRulesPack\Configuration;

/**
 * Reports `==` and `!=` between a string and an integer.
 *
 * @implements Rule<BinaryOp>
 */
final class LooseComparisonRule implements Rule
{
    /** Identifier of the errors of this rule. */
    public const IDENTIFIER = 'rulesPack.looseComparison';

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
        return BinaryOp::class;
    }

    /**
     * Reports a loose comparison between a string and an integer.
     *
     * @param BinaryOp $node
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->configuration->isEnabled('looseComparison')) {
            return [];
        }
        if (!$node instanceof BinaryOp\Equal && !$node instanceof BinaryOp\NotEqual) {
            return [];
        }
        $left = $scope->getType($node->left);
        $right = $scope->getType($node->right);
        $mixed = ($left->isString()->yes() && $right->isInteger()->yes())
            || ($left->isInteger()->yes() && $right->isString()->yes());
        if (!$mixed) {
            return [];
        }
        $operator = $node instanceof BinaryOp\Equal ? '==' : '!=';

        return [
            RuleErrorBuilder::message(sprintf(
                'Loose comparison "%s" between string and int. Use "%s=" or cast one side explicitly.',
                $operator,
                $operator,
            ))->identifier(self::IDENTIFIER)->line($node->getStartLine())->build(),
        ];
    }
}
