<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->string('description')->nullable();            // plan name at billing time
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->unsignedSmallInteger('days')->default(0);
            $table->unsignedBigInteger('units_used')->default(0);
            $table->unsignedBigInteger('included_units')->default(0); // prorated allowance

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->dropColumn(['description', 'period_start', 'period_end', 'days', 'units_used', 'included_units']);

        });
    }
};
