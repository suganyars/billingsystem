<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function get(int $id): array
    {
        // New key, so old cached results without the extra fields are not reused
        return $this->build($id);
        // return Cache::remember("dashboard:v2:$id", 300, fn () => $this->build($id));
    }

    private function build(int $id): array
    {
        $today = CarbonImmutable::today();
        $start = $today->startOfMonth();
        $days = $today->day;
        $monthDays = $today->daysInMonth;

        $plan = $this->activeSegments($id)
            ->groupBy('p.name', 'p.billing_cycle')
            ->orderByRaw('COUNT(*) desc')
            ->selectRaw('p.name, p.billing_cycle')
            ->first();

        $data = [
            'merchant' => DB::table('merchants')->where('id', $id)->value('name'),
            'plan' => $plan ? $plan->name . ' — ' . $plan->billing_cycle : 'No active plan',
            'summary' => [
                'used' => 0,
                'allowance' => (int) $this->activeSegments($id)->sum('ss.included_units'),
            ],
            'top_customers' => [],
            'projected_overage_revenue' => '0.00',
            'churn_risk' => [],
            'trend' => $this->trend($id, $today),
        ];

        if ($days < 1) {
            return $data;
        }

        $end = $start->addDays($days);

        $rows = DB::table('daily_usage as d')
            ->join('customers as c', 'c.id', '=', 'd.customer_id')
            ->leftJoin('subscriptions as s', fn($j) => $j->on('s.customer_id', '=', 'c.id')->whereNull('s.ends_on'))
            ->leftJoin('subscription_segments as ss', fn($j) => $j->on('ss.subscription_id', '=', 's.id')->whereNull('ss.ends_on'))
            ->where('d.merchant_id', $id)
            ->whereBetween('d.usage_date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('c.id', 'c.name', 'ss.included_units', 'ss.overage_rate')
            ->selectRaw('c.id, c.name, SUM(d.units) as used, ss.included_units, ss.overage_rate')
            ->get();

        $data['summary']['used'] = (int) $rows->sum('used');

        $data['top_customers'] = $rows->sortByDesc('used')->take(5)->map(fn($r) => [
            'customer_id' => $r->id,
            'customer' => $r->name,
            'usage' => (int) $r->used,
            'percent_of_allowance' => $r->included_units
                ? round($r->used / $r->included_units * 100, 1)
                : null,
        ])->values()->all();

        $projected = '0';
        foreach ($rows as $r) {
            if ($r->included_units === null) {
                continue;
            }
            $monthly = intdiv((int) $r->used * $monthDays, $days);
            $extra = max(0, $monthly - (int) $r->included_units);
            $projected = bcadd($projected, bcmul((string) $r->overage_rate, (string) $extra, 6), 6);
        }
        $data['projected_overage_revenue'] = bcadd($projected, '0.005', 2);

        $prevStart = $start->subMonthNoOverflow();
        $prevEnd = $prevStart->addDays($days);
        if ($prevEnd > $prevStart->endOfMonth()) {
            $prevEnd = $prevStart->endOfMonth();
        }

        $data['churn_risk'] = DB::table('daily_usage as d')
            ->join('customers as c', 'c.id', '=', 'd.customer_id')
            ->where('d.merchant_id', $id)
            ->whereBetween('d.usage_date', [$prevStart->toDateString(), $end->toDateString()])
            ->groupBy('c.id', 'c.name')
            ->selectRaw(
                'c.id, c.name,
                 SUM(CASE WHEN d.usage_date BETWEEN ? AND ? THEN d.units ELSE 0 END) as current_usage,
                 SUM(CASE WHEN d.usage_date BETWEEN ? AND ? THEN d.units ELSE 0 END) as previous_usage',
                [$start->toDateString(), $end->toDateString(), $prevStart->toDateString(), $prevEnd->toDateString()]
            )
            ->havingRaw('previous_usage > 0 AND current_usage * 2 < previous_usage')
            ->get()
            ->map(fn($r) => [
                'customer_id' => $r->id,
                'customer' => $r->name,
                'drop_percent' => round((1 - $r->current_usage / $r->previous_usage) * 100, 1),
            ])->values()->all();

        return $data;
    }

    // Open (current) plan segments of this merchant's customers
    private function activeSegments(int $id)
    {
        return DB::table('subscription_segments as ss')
            ->join('subscriptions as s', 's.id', '=', 'ss.subscription_id')
            ->join('customers as c', 'c.id', '=', 's.customer_id')
            ->join('plans as p', 'p.id', '=', 'ss.plan_id')
            ->where('c.merchant_id', $id)
            ->whereNull('ss.ends_on');
    }

    // Total usage per day for the last 30 days, with 0 for days without data
    private function trend(int $id, CarbonImmutable $today): array
    {
        $from = $today->subDays(30);
        $to = $today;

        $sums = DB::table('daily_usage')
            ->where('merchant_id', $id)
            ->whereBetween('usage_date', [$from->toDateString(), $to->toDateString()])
            ->groupBy('usage_date')
            ->selectRaw('usage_date, SUM(units) as units')
            ->pluck('units', 'usage_date');

        $out = [];
        for ($d = $from; $d <= $to; $d = $d->addDay()) {
            $key = $d->toDateString();
            $out[] = ['date' => $key, 'units' => (int) ($sums[$key] ?? 0)];
        }

        return $out;
    }
}