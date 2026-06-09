<?php

declare(strict_types=1);

use App\Enums\NotificationStatus;
use App\Support\StatusMachine;

it('allows the forward lifecycle transitions', function (): void {
    expect(StatusMachine::canTransition(NotificationStatus::Queued, NotificationStatus::Sent))->toBeTrue()
        ->and(StatusMachine::canTransition(NotificationStatus::Queued, NotificationStatus::Rejected))->toBeTrue()
        ->and(StatusMachine::canTransition(NotificationStatus::Sent, NotificationStatus::Delivered))->toBeTrue()
        ->and(StatusMachine::canTransition(NotificationStatus::Sent, NotificationStatus::Rejected))->toBeTrue();
});

it('forbids backward and out-of-terminal transitions', function (): void {
    expect(StatusMachine::canTransition(NotificationStatus::Sent, NotificationStatus::Queued))->toBeFalse()
        ->and(StatusMachine::canTransition(NotificationStatus::Delivered, NotificationStatus::Sent))->toBeFalse()
        ->and(StatusMachine::canTransition(NotificationStatus::Rejected, NotificationStatus::Delivered))->toBeFalse()
        ->and(StatusMachine::canTransition(NotificationStatus::Delivered, NotificationStatus::Delivered))->toBeFalse();
});

it('identifies terminal statuses', function (): void {
    expect(NotificationStatus::Delivered->isTerminal())->toBeTrue()
        ->and(NotificationStatus::Rejected->isTerminal())->toBeTrue()
        ->and(NotificationStatus::Queued->isTerminal())->toBeFalse()
        ->and(NotificationStatus::Sent->isTerminal())->toBeFalse();
});
