<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack\Rules;

use PhpParser\Node;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Trysac\PhpstanRulesPack\Configuration;

/**
 * Reports the use of a class of a layer that the current layer may not use.
 *
 * @implements Rule<Node>
 */
final class LayerDependencyRule implements Rule
{
    /** Identifier of the errors of this rule. */
    public const IDENTIFIER = 'rulesPack.layerDependency';

    private const SPECIAL = ['self', 'static', 'parent'];

    private const MAX_TYPE_DEPTH = 8;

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
        return Node::class;
    }

    /**
     * Reports every forbidden dependency found directly in the node.
     *
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->configuration->isEnabled('layerDependency')) {
            return [];
        }
        $from = $this->configuration->layerOf($scope->getNamespace() ?? '');
        if (null === $from) {
            return [];
        }

        $errors = [];
        foreach (self::referencedNames($node) as $name) {
            $target = $name->toString();
            if (in_array(strtolower($target), self::SPECIAL, true)) {
                continue;
            }
            $to = $this->configuration->layerOf($target);
            if (null === $to || $this->configuration->mayDepend($from, $to)) {
                continue;
            }
            $errors[] = RuleErrorBuilder::message(sprintf(
                'Layer "%s" must not depend on layer "%s" (%s). Depend on an abstraction that "%s" owns, or move the code to an allowed layer.',
                $from,
                $to,
                $target,
                $from,
            ))->identifier(self::IDENTIFIER)->line($name->getStartLine())->build();
        }

        return $errors;
    }

    /**
     * @return array<Name>
     */
    private static function referencedNames(Node $node): array
    {
        if ($node instanceof Node\Stmt\ClassLike) {
            $names = self::attributeNames($node->attrGroups);
            if ($node instanceof Node\Stmt\Class_) {
                if (null !== $node->extends) {
                    $names[] = $node->extends;
                }
                $names = array_merge($names, $node->implements);
            } elseif ($node instanceof Node\Stmt\Interface_) {
                $names = array_merge($names, $node->extends);
            } elseif ($node instanceof Node\Stmt\Enum_) {
                $names = array_merge($names, $node->implements);
            }

            return $names;
        }
        if ($node instanceof Node\FunctionLike) {
            return array_merge(
                self::attributeNames($node->getAttrGroups()),
                self::typeNames($node->getReturnType(), 0),
                self::parameterNames($node->getParams()),
            );
        }
        if ($node instanceof Node\Stmt\Property) {
            return array_merge(self::attributeNames($node->attrGroups), self::typeNames($node->type, 0));
        }
        if ($node instanceof Node\Expr\New_
            || $node instanceof Node\Expr\StaticCall
            || $node instanceof Node\Expr\ClassConstFetch
            || $node instanceof Node\Expr\StaticPropertyFetch
            || $node instanceof Node\Expr\Instanceof_) {
            return $node->class instanceof Name ? [$node->class] : [];
        }
        if ($node instanceof Node\Stmt\Catch_) {
            return $node->types;
        }

        return [];
    }

    /**
     * @param array<Node\Param> $params
     *
     * @return array<Name>
     */
    private static function parameterNames(array $params): array
    {
        $names = [];
        foreach ($params as $param) {
            $names = array_merge($names, self::typeNames($param->type, 0), self::attributeNames($param->attrGroups));
        }

        return $names;
    }

    /**
     * @param array<Node\AttributeGroup> $groups
     *
     * @return array<Name>
     */
    private static function attributeNames(array $groups): array
    {
        $names = [];
        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                $names[] = $attribute->name;
            }
        }

        return $names;
    }

    /**
     * @return array<Name>
     */
    private static function typeNames(?Node $type, int $depth): array
    {
        if (null === $type || $depth > self::MAX_TYPE_DEPTH) {
            return [];
        }
        if ($type instanceof Name) {
            return [$type];
        }
        if ($type instanceof Node\NullableType) {
            return self::typeNames($type->type, $depth + 1);
        }
        if ($type instanceof Node\UnionType || $type instanceof Node\IntersectionType) {
            $names = [];
            foreach ($type->types as $inner) {
                $names = array_merge($names, self::typeNames($inner, $depth + 1));
            }

            return $names;
        }

        return [];
    }
}
