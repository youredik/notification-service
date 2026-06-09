<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Communication channel a notification is delivered over.
 */
enum Channel: string
{
    case Sms = 'sms';
    case Email = 'email';
}
