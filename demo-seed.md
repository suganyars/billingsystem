use Carbon\CarbonImmutable;

$tz = config('app.timezone');
$switchTime = [9, 35];     // Delta Mart's Basic to Pro change on the 15th of last month
$eventTime = [9, 30];      // time of day of each seeded usage event

$m = 1;
DB::table('merchants')->updateOrInsert(['id' => $m], ['name' => 'Acme Corp']);
$tok = 'merchant123';
DB::table('api_keys')->updateOrInsert(['key_hash' => hash('sha256', $tok)], ['merchant_id' => $m]);

$basic = App\Models\Plan::firstOrCreate(['merchant_id' => $m, 'name' => 'Basic'], ['base_price' => 100, 'included_units' => 100, 'overage_rate' => 0.10]);
$pro = App\Models\Plan::firstOrCreate(['merchant_id' => $m, 'name' => 'Pro'], ['base_price' => 200, 'included_units' => 200, 'overage_rate' => 0.08]);

$today = CarbonImmutable::today($tz);
$thisStart = $today->startOfMonth();
$prevStart = $thisStart->subMonthNoOverflow();

$customers = [
    'Beta Retail Pvt Ltd' => ['prev' => 8, 'plan' => $basic],
    'Craft Foods Co.'     => ['prev' => 3, 'plan' => $basic],
    'Nova Traders'        => ['prev' => 4, 'plan' => $basic],
    'Delta Mart'          => ['prev' => 5, 'plan' => $pro],
];

$ids = [];

foreach ($customers as $name => $cfg) {
    $plan = $cfg['plan'];
    $c = DB::table('customers')->insertGetId(['merchant_id' => $m, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
    $sub = DB::table('subscriptions')->insertGetId(['customer_id' => $c, 'starts_on' => $prevStart->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
    $seg = ['subscription_id' => $sub, 'created_at' => now(), 'updated_at' => now()];

    if ($name === 'Delta Mart') {
        $switch = $prevStart->addDays(14)->setTime(...$switchTime);
        DB::table('subscription_segments')->insert($seg + [
            'plan_id' => $basic->id,
            'starts_on' => $prevStart->toDateString(), 'starts_at' => $prevStart->toDateTimeString(),
            'ends_on' => $switch->toDateString(), 'ends_at' => $switch->toDateTimeString(),
            'base_price' => $basic->base_price, 'included_units' => $basic->included_units, 'overage_rate' => $basic->overage_rate,
        ]);
        DB::table('subscription_segments')->insert($seg + [
            'plan_id' => $pro->id,
            'starts_on' => $switch->toDateString(), 'starts_at' => $switch->toDateTimeString(),
            'base_price' => $pro->base_price, 'included_units' => $pro->included_units, 'overage_rate' => $pro->overage_rate,
        ]);
    } else {
        DB::table('subscription_segments')->insert($seg + [
            'plan_id' => $plan->id,
            'starts_on' => $prevStart->toDateString(), 'starts_at' => $prevStart->toDateTimeString(),
            'base_price' => $plan->base_price, 'included_units' => $plan->included_units, 'overage_rate' => $plan->overage_rate,
        ]);
    }

    // Last month only: from the 1st to the last day, nothing for this month
    $events = [];
    for ($d = $prevStart; $d < $thisStart; $d = $d->addDay()) {
        $events[] = [
            'merchant_id' => $m,
            'customer_id' => $c,
            'idempotency_key' => "seed-$c-" . $d->toDateString(),
            'units' => $cfg['prev'],
            'usage_date' => $d->toDateString(),
            'created_at' => $d->setTime(...$eventTime)->toDateTimeString(),
        ];
    }
    DB::table('usage_events')->insertOrIgnore($events);

    $ids[] = $c;
}

// Daily totals for last month, so the dashboard can compare against it
(new App\Jobs\AggregateUsage($ids, $prevStart->toDateString(), $thisStart->subDay()->toDateString()))->handle();

Cache::forget("dashboard:v2:$m");

DB::table('customers')->where('merchant_id', $m)->get(['id', 'name']);
DB::table('plans')->get(['id', 'name']);