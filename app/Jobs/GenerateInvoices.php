<?php

namespace App\Jobs;

use App\Services\BillingCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class GenerateInvoices implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public function __construct(public array $subscriptionIds, public string $month)
    {
    }

    public function handle(BillingCalculator $calc): void
    {
        $start = CarbonImmutable::parse($this->month)->startOfMonth();
        $monthStart = $start;
        $monthEnd = $start->addMonthNoOverflow();   // exclusive end
        [$from, $to] = [$start->toDateString(), $start->endOfMonth()->toDateString()];

        $subs = DB::table('subscriptions')->whereIn('id', $this->subscriptionIds)->get();
        (new AggregateUsage($subs->pluck('customer_id')->all(), $from, $to))->handle();

        foreach ($subs as $sub) {
            DB::transaction(function () use ($sub, $calc, $start, $monthStart, $monthEnd, $from, $to) {
                $key = ['subscription_id' => $sub->id, 'period_start' => $from];

                // 1. Create the invoice row first. Already invoiced? Then skip.
                if (!DB::table('invoices')->insertOrIgnore($key + ['period_end' => $to, 'total' => 0])) {
                    return;
                }

                // 2. Now the id exists
                $invoiceId = DB::table('invoices')->where($key)->value('id');
                $total = '0';

                $subEnd = $sub->ends_on
                    ? CarbonImmutable::parse($sub->ends_on)->addDay()->startOfDay()
                    : $monthEnd;

                $segments = DB::table('subscription_segments as ss')
                    ->join('plans as p', 'p.id', '=', 'ss.plan_id')
                    ->where('ss.subscription_id', $sub->id)
                    ->where('ss.starts_at', '<', $monthEnd)
                    ->where(fn($q) => $q->whereNull('ss.ends_at')->orWhere('ss.ends_at', '>', $monthStart))
                    ->orderBy('ss.starts_at')
                    ->select('ss.*', 'p.name as plan_name')
                    ->get();

                foreach ($segments as $s) {
                    $segStart = max(CarbonImmutable::parse($s->starts_at), $monthStart);
                    $segEnd = min(
                        $s->ends_at ? CarbonImmutable::parse($s->ends_at) : $monthEnd,
                        $monthEnd,
                        $subEnd
                    );

                    if ($segStart >= $segEnd) {
                        continue;
                    }

                    $days = (int) $segStart->startOfDay()->diffInDays($segEnd->subSecond()->startOfDay()) + 1;

                    // Only events recorded while this plan was active: [start, end)
                    $used = (int) DB::table('usage_events')
                        ->where('customer_id', $sub->customer_id)
                        ->where('created_at', '>=', $segStart)
                        ->where('created_at', '<', $segEnd)
                        ->sum('units');

                    $line = $calc->line(
                        $s->base_price,
                        $s->included_units,
                        $s->overage_rate,
                        $used,
                        $days,
                        $start->daysInMonth
                    );

                    $common = [
                        'invoice_id' => $invoiceId,
                        'subscription_segment_id' => $s->id,
                        'description' => $s->plan_name,
                        'period_start' => $segStart->toDateString(),
                        'period_end' => $segEnd->subSecond()->toDateString(),
                        'starts_at' => $segStart,
                        'ends_at' => $segEnd,
                        'days' => $days,
                        'units_used' => $used,
                        'included_units' => $line['allowance'],
                        'overage_rate' => $s->overage_rate,
                    ];

                    DB::table('invoice_lines')->insert([
                        $common + ['type' => 'base', 'units' => $used, 'amount' => $line['base']],
                        $common + ['type' => 'extra_base', 'units' => $line['extra'], 'amount' => $line['extraBase']],
                        $common + ['type' => 'overage', 'units' => $line['extra'], 'amount' => $line['overage']],
                    ]);
                    $total = bcadd($total, $line['base'], 2);
                    $total = bcadd($total, $line['extraBase'], 2);
                    $total = bcadd($total, $line['overage'], 2);

                }

                DB::table('invoices')->where('id', $invoiceId)->update(['total' => $total]);

                GenerateInvoicePdf::dispatch($invoiceId)->afterCommit();
            });
        }
    }
}