<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack;

/**
 * Raised when the `rulesPack` configuration is invalid.
 */
final class InvalidConfigurationException extends RulesPackException
{
    /**
     * Creates the error with the code `rulesPack.invalidConfiguration`.
     *
     * @param string $message the message, which names the faulty option
     * @param null|\Throwable $previous the previous error, if any
     */
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 'rulesPack.invalidConfiguration', $previous);
    }
}
