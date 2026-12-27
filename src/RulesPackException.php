<?php

declare(strict_types=1);

namespace Trysac\PhpstanRulesPack;

/**
 * Base class of every error raised by this library.
 */
class RulesPackException extends \InvalidArgumentException
{
    /**
     * Creates the error.
     *
     * @param string $message the human readable message, with at most a short excerpt of any input
     * @param string $errorCode the stable machine-readable code
     * @param null|\Throwable $previous the previous error, if any
     */
    public function __construct(string $message, private readonly string $errorCode = 'rulesPack.error', ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    /**
     * Returns the stable machine-readable code of the error.
     */
    public function errorCode(): string
    {
        return $this->errorCode;
    }
}
