<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * Why a card was declined, normalised across providers.
 */
enum DeclineReason: string
{
    case InsufficientFunds = 'insufficient_funds';
    case ExpiredCard = 'expired_card';
    case IncorrectCvc = 'incorrect_cvc';
    case SuspectedFraud = 'suspected_fraud';
    case Unknown = 'unknown';
}
