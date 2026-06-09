<?php

declare(strict_types=1);

namespace App\Gateways\Exceptions;

/**
 * Temporary failure: the gateway is briefly unavailable (timeout, 5xx).
 * The job should be retried with back-off.
 */
final class TransientGatewayException extends GatewayException {}
