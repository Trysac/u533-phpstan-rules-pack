<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Trysac\PhpstanRulesPack\Configuration;

/**
 * Reports a catch block that neither throws, returns a value nor hands the exception to a call.
 *
 * @implements Rule<Catch_>
 */
final class SwallowedExceptionRule implements Rule
{
    /** Identifier of the errors of this rule. */
    public const IDENTIFIER = 'rulesPack.swallowedException';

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
        return Catch_::class;
    }

    /**
     * Reports the catch block when the exception is swallowed.
     *
     * @param Catch_ $node
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->configuration->isEnabled('swallowedException') || self::isHandled($node)) {
            return [];
        }

        return [
            RuleErrorBuilder::message('The exception caught here is swallowed. Rethrow it, wrap it as the previous exception, return a value or pass it to a handler.')
                ->identifier(self::IDENTIFIER)
                ->line($node->getStartLine())
                ->build(),
        ];
    }

    private static function isHandled(Catch_ $catch): bool
    {
        $variable = null !== $catch->var && is_string($catch->var->name) ? $catch->var->name : null;
        $found = new NodeFinder()->findFirst(
            $catch->stmts,
            static function (Node $inner) use ($variable): bool {
                if ($inner instanceof Node\Expr\Throw_) {
                    return true;
                }
                if ($inner instanceof Node\Stmt\Return_) {
                    return null !== $inner->expr;
                }
                if (null !== $variable && $inner instanceof Node\Expr\CallLike) {
                    return self::passesVariable($inner, $variable);
                }

                return false;
            },
        );

        return null !== $found;
    }

    private static function passesVariable(Node\Expr\CallLike $call, string $variable): bool
    {
        if ($call->isFirstClassCallable()) {
            return false;
        }
        $finder = new NodeFinder();
        foreach ($call->getArgs() as $argument) {
            $found = $finder->findFirst(
                $argument->value,
                static fn(Node $inner): bool => $inner instanceof Variable && $inner->name === $variable,
            );
            if (null !== $found) {
                return true;
            }
        }

        return false;
    }
}
