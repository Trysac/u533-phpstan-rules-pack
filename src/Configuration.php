<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack;

/**
 * Validated, immutable configuration of the rules pack.
 */
final class Configuration
{
    /** Names of the rules; each one is also the option that switches the rule on or off. */
    public const RULES = ['layerDependency', 'swallowedException', 'directClock', 'looseComparison', 'mutableValueObject'];

    /** Maximum number of layers. */
    public const MAX_LAYERS = 100;

    /** Maximum number of entries of any list of the configuration. */
    public const MAX_ENTRIES = 500;

    /** Maximum length of any configured string. */
    public const MAX_LENGTH = 200;

    /**
     * @param array<string, list<string>> $layers layer name to namespace prefixes
     * @param array<string, list<string>> $allowed layer name to the layers it may use
     * @param list<string> $clockLayers layers in which the clock must be injected
     * @param list<string> $valueObjectAttributes attributes that mark a value object
     * @param list<string> $disabled names of the disabled rules
     */
    private function __construct(
        private readonly array $layers,
        private readonly array $allowed,
        private readonly array $clockLayers,
        private readonly array $valueObjectAttributes,
        private readonly array $disabled,
    ) {}

    /**
     * Builds the configuration from the `rulesPack` neon parameters.
     *
     * @param array<array-key, mixed> $raw the raw options
     *
     * @throws InvalidConfigurationException when an option is unknown or malformed, or names an unknown layer
     */
    public static function fromArray(array $raw): self
    {
        $known = ['layers', 'allowed', 'clockLayers', 'valueObjectAttributes', ...self::RULES];
        foreach (array_keys($raw) as $key) {
            if (!in_array($key, $known, true)) {
                throw new InvalidConfigurationException(sprintf('Unknown option "%s"; known options: %s', self::clip((string) $key), implode(', ', $known)));
            }
        }

        $layers = self::parseLayers($raw['layers'] ?? []);
        $allowed = self::parseAllowed($raw['allowed'] ?? [], $layers);
        $clockLayers = self::stringList($raw['clockLayers'] ?? [], 'clockLayers');
        foreach ($clockLayers as $layer) {
            self::requireLayer($layer, $layers);
        }
        $attributes = array_map(
            static fn(string $attribute): string => ltrim($attribute, '\\'),
            self::stringList($raw['valueObjectAttributes'] ?? [], 'valueObjectAttributes'),
        );

        $disabled = [];
        foreach (self::RULES as $rule) {
            if (!array_key_exists($rule, $raw)) {
                continue;
            }
            $flag = $raw[$rule];
            if (!is_bool($flag)) {
                throw new InvalidConfigurationException(sprintf('Option "%s" must be true or false.', $rule));
            }
            if (!$flag) {
                $disabled[] = $rule;
            }
        }

        return new self($layers, $allowed, $clockLayers, $attributes, $disabled);
    }

    /**
     * Tells whether a rule is switched on.
     *
     * @param string $rule one of {@see self::RULES}
     */
    public function isEnabled(string $rule): bool
    {
        return !in_array($rule, $this->disabled, true);
    }

    /**
     * Returns the layer of a namespace or class name, using the longest matching prefix, or null.
     *
     * @param string $name a namespace or fully qualified class name
     */
    public function layerOf(string $name): ?string
    {
        $name = strtolower(ltrim($name, '\\'));
        $best = null;
        $bestLength = -1;
        foreach ($this->layers as $layer => $prefixes) {
            foreach ($prefixes as $prefix) {
                $prefix = strtolower($prefix);
                if (($name === $prefix || str_starts_with($name, $prefix . '\\')) && strlen($prefix) > $bestLength) {
                    $best = (string) $layer;
                    $bestLength = strlen($prefix);
                }
            }
        }

        return $best;
    }

    /**
     * Tells whether code of layer `$from` may use code of layer `$to`.
     *
     * @param string $from the layer of the using code
     * @param string $to the layer of the used code
     */
    public function mayDepend(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }
        $list = $this->allowed[$from] ?? null;
        if (null === $list) {
            return true;
        }

        return in_array($to, $list, true);
    }

    /**
     * Tells whether the clock must be injected in a layer.
     *
     * @param null|string $layer the layer name, or null when the code belongs to no layer
     */
    public function isClockLayer(?string $layer): bool
    {
        return null !== $layer && in_array($layer, $this->clockLayers, true);
    }

    /**
     * Tells whether an attribute marks a value object (case-insensitive).
     *
     * @param string $name the fully qualified attribute name
     */
    public function isValueObjectAttribute(string $name): bool
    {
        $name = ltrim($name, '\\');
        foreach ($this->valueObjectAttributes as $attribute) {
            if (0 === strcasecmp($attribute, $name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, list<string>>
     */
    private static function parseLayers(mixed $value): array
    {
        if (!is_array($value) || count($value) > self::MAX_LAYERS) {
            throw new InvalidConfigurationException(sprintf('Option "layers" must be a map of at most %d layers.', self::MAX_LAYERS));
        }
        $layers = [];
        foreach ($value as $name => $prefixes) {
            $layer = (string) $name;
            if ('' === $layer || strlen($layer) > self::MAX_LENGTH) {
                throw new InvalidConfigurationException('Option "layers" has an empty or too long layer name.');
            }
            $layers[$layer] = array_map(
                static fn(string $prefix): string => trim($prefix, '\\'),
                self::stringList($prefixes, 'layers'),
            );
        }

        return $layers;
    }

    /**
     * @param array<string, list<string>> $layers
     *
     * @return array<string, list<string>>
     */
    private static function parseAllowed(mixed $value, array $layers): array
    {
        if (!is_array($value) || count($value) > self::MAX_LAYERS) {
            throw new InvalidConfigurationException('Option "allowed" must be a map of layer name to the list of layers it may use.');
        }
        $allowed = [];
        foreach ($value as $name => $targets) {
            $from = (string) $name;
            self::requireLayer($from, $layers);
            $list = self::stringList($targets, 'allowed');
            foreach ($list as $target) {
                self::requireLayer($target, $layers);
            }
            $allowed[$from] = $list;
        }

        return $allowed;
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $value, string $option): array
    {
        if (null === $value) {
            return [];
        }
        if (is_string($value)) {
            $value = [$value];
        }
        if (!is_array($value) || count($value) > self::MAX_ENTRIES) {
            throw new InvalidConfigurationException(sprintf('Option "%s" must be a string or a list of at most %d strings.', $option, self::MAX_ENTRIES));
        }
        $list = [];
        foreach ($value as $item) {
            if (!is_string($item) || '' === trim($item) || strlen($item) > self::MAX_LENGTH) {
                throw new InvalidConfigurationException(sprintf('Option "%s" must contain only non-empty strings of at most %d characters.', $option, self::MAX_LENGTH));
            }
            $list[] = $item;
        }

        return $list;
    }

    /**
     * @param array<string, list<string>> $layers
     */
    private static function requireLayer(string $name, array $layers): void
    {
        if (!array_key_exists($name, $layers)) {
            throw new InvalidConfigurationException(sprintf(
                'Unknown layer "%s"; known layers: %s',
                self::clip($name),
                implode(', ', array_map('strval', array_keys($layers))),
            ));
        }
    }

    private static function clip(string $text): string
    {
        return strlen($text) > 60 ? substr($text, 0, 60) . '...' : $text;
    }
}
