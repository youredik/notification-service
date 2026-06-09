<?php

declare(strict_types=1);

namespace App\Gateways\Mock;

use App\Enums\Channel;

final class MockSmsGateway extends MockGateway
{
    public function channel(): Channel
    {
        return Channel::Sms;
    }

    protected function provider(): string
    {
        return 'mock-sms';
    }

    protected function isValidRecipient(string $recipient): bool
    {
        // Loosely E.164: optional leading +, 8..15 digits.
        return preg_match('/^\+?[1-9]\d{7,14}$/', $recipient) === 1;
    }
}
