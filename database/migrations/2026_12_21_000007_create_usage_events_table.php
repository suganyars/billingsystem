<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // High write volume: no foreign keys, few indexes.
        Schema::create('usage_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('merchant_id');
            $t->unsignedBigInteger('customer_id');
            $t->string('idempotency_key', 64);
            $t->unsignedInteger('units');
            $t->date('usage_date');
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['merchant_id', 'idempotency_key']);
            $t->index(['customer_id', 'usage_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_events');
    }
};
