<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per plan period. Price and limits are copied here,
        // so editing a plan never changes what was already agreed.
        Schema::create('subscription_segments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_id')->constrained();
            $t->foreignId('plan_id')->constrained();
            $t->date('starts_on');
            $t->date('ends_on')->nullable(); // inclusive; null = current
            $t->decimal('base_price', 12, 2);
            $t->unsignedBigInteger('included_units');
            $t->decimal('overage_rate', 12, 4);
            $t->timestamps();
            $t->unique(['subscription_id', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_segments');
    }
};
