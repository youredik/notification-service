<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Backstop for permanently-failed jobs (an infrastructure-level dead-letter
 * record), pruned weekly by the scheduler. The domain notification is also
 * moved to the "rejected" status separately by the job's failed() hook.
 *
 * The default users/cache/sessions/jobs tables that ship with Laravel are
 * intentionally not present: this service has no users, caches in Redis and
 * queues on RabbitMQ.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('failed_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('failed_jobs');
    }
};
