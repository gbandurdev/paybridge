<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * Every exception PayBridge throws on purpose implements this interface.
 */
interface PaymentException extends \Throwable {}
