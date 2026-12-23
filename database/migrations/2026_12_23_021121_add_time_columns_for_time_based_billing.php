<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private function hasIndex(string $table, array $columns): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if ($index['columns'] === $columns) {
                return true;
            }
        }

        return false;
    }

    public function up(): void
    {
        Schema::table('subscription_segments', function (Blueprint $table) {
            if (!Schema::hasColumn('subscription_segments', 'starts_at')) {
                $table->dateTime('starts_at')->nullable()->after('plan_id');
            }
            if (!Schema::hasColumn('subscription_segments', 'ends_at')) {
                $table->dateTime('ends_at')->nullable()->after('starts_at');
            }
        });

        // Two changes on the same day must be possible
        if (!$this->hasIndex('subscription_segments', ['subscription_id', 'starts_at'])) {
            Schema::table('subscription_segments', function (Blueprint $table) {
                $table->index(['subscription_id', 'starts_at']);
            });
        }
        if ($this->hasIndex('subscription_segments', ['subscription_id', 'starts_on'])) {
            Schema::table('subscription_segments', function (Blueprint $table) {
                $table->dropUnique(['subscription_id', 'starts_on']);
            });
        }

        Schema::table('invoice_lines', function (Blueprint $table) {
            if (!Schema::hasColumn('invoice_lines', 'starts_at')) {
                $table->dateTime('starts_at')->nullable();
            }
            if (!Schema::hasColumn('invoice_lines', 'ends_at')) {
                $table->dateTime('ends_at')->nullable();
            }
        });

        if (!$this->hasIndex('usage_events', ['customer_id', 'created_at'])) {
            Schema::table('usage_events', function (Blueprint $table) {
                $table->index(['customer_id', 'created_at']);
            });
        }

        // Fill the new columns for existing rows: whole days become midnight to midnight
        DB::table('subscription_segments')->whereNull('starts_at')->orderBy('id')->each(function ($s) {
            DB::table('subscription_segments')->where('id', $s->id)->update([
                'starts_at' => $s->starts_on . ' 00:00:00',
                'ends_at' => $s->ends_on
                    ? \Carbon\Carbon::parse($s->ends_on)->addDay()->toDateString() . ' 00:00:00'
                    : null,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('usage_events', fn(Blueprint $t) => $t->dropIndex(['customer_id', 'created_at']));
        Schema::table('invoice_lines', fn(Blueprint $t) => $t->dropColumn(['starts_at', 'ends_at']));
        Schema::table('subscription_segments', function (Blueprint $t) {
            $t->unique(['subscription_id', 'starts_on']);
            $t->dropIndex(['subscription_id', 'starts_at']);
            $t->dropColumn(['starts_at', 'ends_at']);
        });
    }
};