<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subscription_segment_id')->constrained();
            $t->string('type', 20); // base or overage
            $t->unsignedBigInteger('units')->default(0);
            $t->decimal('amount', 14, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_lines');
    }
};
