<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * The input is wrong. Sending the same input again can never succeed.
 */
class InvalidRequest extends \InvalidArgumentException implements PaymentException {}
