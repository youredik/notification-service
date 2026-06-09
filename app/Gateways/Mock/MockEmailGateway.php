<?php

declare(strict_types=1);

namespace App\Gateways\Mock;

use App\Enums\Channel;

final class MockEmailGateway extends MockGateway
{
    public function channel(): Channel
    {
        return Channel::Email;
    }

    protected function provider(): string
    {
        return 'mock-email';
    }

    protected function isValidRecipient(string $recipient): bool
    {
        return filter_var($recipient, FILTER_VALIDATE_EMAIL) !== false;
    }
}
