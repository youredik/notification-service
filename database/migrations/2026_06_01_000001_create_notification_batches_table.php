<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A batch is one dispatch request: a single channel/type/message fanned
 * out to many recipients. The unique idempotency_key is the data-layer
 * backstop for request deduplication (Redis is the fast path).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_batches', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('idempotency_key')->nullable()->unique();
            $table->string('channel');
            $table->string('type');
            $table->jsonb('payload');
            $table->unsignedInteger('total');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_batches');
    }
};
