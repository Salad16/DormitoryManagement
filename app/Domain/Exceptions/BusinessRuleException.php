<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use RuntimeException;

/**
 * Base class for every violated business rule. Controllers catch this single
 * type and turn the message into a user-friendly error (see HandlesBusinessRules).
 */
class BusinessRuleException extends RuntimeException
{
}
