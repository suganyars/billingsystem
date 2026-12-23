<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_id')->constrained();
            $t->date('period_start');
            $t->date('period_end');
            $t->decimal('total', 14, 2);
            $t->timestamps();
            $t->unique(['subscription_id', 'period_start']); // no double billing
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
