<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only audit trail of every status transition — this is what the
 * status API exposes as a notification's "history".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_status_events', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignUuid('notification_id')->constrained('notifications')->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->string('reason')->nullable();
            $table->jsonb('context')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['notification_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_status_events');
    }
};
