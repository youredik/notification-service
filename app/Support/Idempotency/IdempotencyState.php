<?php

declare(strict_types=1);

namespace App\Support\Idempotency;

enum IdempotencyState
{
    /** Key seen for the first time — caller should process the request. */
    case New;

    /** An identical request is still being processed. */
    case InProgress;

    /** Request already finished — a stored response is available. */
    case Completed;

    /** Key was reused with a different request body. */
    case Mismatch;
}
