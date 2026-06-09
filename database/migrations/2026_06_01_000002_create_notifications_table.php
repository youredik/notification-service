<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per recipient. `status` is the source of truth for the
 * delivery lifecycle; `dedup_key` enforces message-level idempotency so
 * a redelivered broker message can never create a second send.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('batch_id')->constrained('notification_batches')->cascadeOnDelete();
            $table->string('recipient');
            $table->string('channel');
            $table->string('type');
            $table->string('status')->default('queued');
            $table->string('dedup_key')->unique();
            $table->string('provider')->nullable();
            $table->string('provider_message_id')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['recipient', 'created_at']); // subscriber status history API
            $table->index(['status', 'created_at']);     // reconcile sweeper
            $table->unique('provider_message_id');       // delivery-receipt lookup; unique so a DLR can never hit the wrong row
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
