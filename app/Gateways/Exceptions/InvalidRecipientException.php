<?php

declare(strict_types=1);

namespace App\Gateways\Exceptions;

/**
 * Permanent failure: the recipient address is not valid (bad phone/email).
 * Retrying will never help, so the notification is rejected immediately.
 */
final class InvalidRecipientException extends GatewayException {}
