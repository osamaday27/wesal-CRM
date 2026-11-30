<?php

namespace App\Exceptions;

use DomainException;

/**
 * Thrown by services when an operation violates a business rule.
 * The message is user-facing (Arabic) and safe to display.
 */
class BusinessRuleException extends DomainException
{
    public function __construct(string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }
}
