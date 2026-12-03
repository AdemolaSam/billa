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
        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('subscription_id')->constrained();
            $table->foreignUuid('tenant_id')->constrained();
            $table->string('period_start');
            $table->string('period_end');
            $table->string('kind')->default('renewal');
            $table->string('status')->default('draft');
            $table->integer('subtotal');
            $table->integer('total');
            $table->integer('number');
            $table->timestamps();
            // Indexes
            $table->index(['tenant_id', 'status']);
            $table->unique(['subscription_id', 'period_start', 'kind']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
