<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Trysac\PhpstanRulesPack\Configuration;

/**
 * Reports public mutable properties in classes marked with a configured attribute.
 *
 * @implements Rule<Class_>
 */
final class MutableValueObjectRule implements Rule
{
    /** Identifier of the errors of this rule. */
    public const IDENTIFIER = 'rulesPack.mutableValueObject';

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
        return Class_::class;
    }

    /**
     * Reports every public property of a marked class that is not readonly.
     *
     * @param Class_ $node
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->configuration->isEnabled('mutableValueObject') || $node->isReadonly() || !$this->isMarked($node)) {
            return [];
        }
        $label = null !== $node->name ? $node->name->toString() : 'anonymous class';
        $errors = [];
        foreach ($node->stmts as $statement) {
            if ($statement instanceof Property && $statement->isPublic() && !$statement->isReadonly()) {
                foreach ($statement->props as $property) {
                    $errors[] = self::error($property->name->toString(), $label, $property->getStartLine());
                }
            }
            if ($statement instanceof ClassMethod && '__construct' === strtolower($statement->name->toString())) {
                foreach ($statement->params as $param) {
                    if ($param->isPromoted() && $param->isPublic() && !$param->isReadonly()
                        && $param->var instanceof Variable && is_string($param->var->name)) {
                        $errors[] = self::error($param->var->name, $label, $param->getStartLine());
                    }
                }
            }
        }

        return $errors;
    }

    private function isMarked(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($this->configuration->isValueObjectAttribute($attribute->name->toString())) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function error(string $property, string $class, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message(sprintf(
            'Property $%s of value object %s is public and mutable. Declare it readonly.',
            $property,
            $class,
        ))->identifier(self::IDENTIFIER)->line($line)->build();
    }
}
