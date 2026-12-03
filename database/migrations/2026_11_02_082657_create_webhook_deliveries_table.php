<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('webhook_endpoint_id')->constrained();
            $table->foreignUuid('tenant_id')->constrained();
            $table->string('event');
            $table->json('payload');
            $table->integer('attempt');
            $table->string('status');
            $table->string('response_code');
            $table->string('next_attempt_at');
            $table->timestamps();
            // Index
            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'next_attempt_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
    }
};
