<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
class AggregateUsage implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public $tries = 3;

    public function __construct(public array $customerIds, public string $from, public string $to)
    {
    }


    /**
     * Execute the job.
     */
    public function handle(): void
    {

        $rows = DB::table('usage_events')
            ->whereIn('customer_id', $this->customerIds)
            ->whereBetween('usage_date', [$this->from, $this->to])
            ->groupBy('merchant_id', 'customer_id', 'usage_date')
            ->selectRaw('merchant_id, customer_id, usage_date, SUM(units) as units')
            ->get()->map(fn($r) => (array) $r)->all();

        // Overwrites totals, so running twice is safe.
        DB::table('daily_usage')->upsert($rows, ['customer_id', 'usage_date'], ['units']);
    }
}
