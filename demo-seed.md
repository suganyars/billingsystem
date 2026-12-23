use Carbon\CarbonImmutable;

$m = 1;
DB::table('merchants')->updateOrInsert(['id' => $m], ['name' => 'Acme Corp']);
$tok = Str::random(32);
DB::table('api_keys')->insert(['merchant_id' => $m, 'key_hash' => hash('sha256', $tok)]);
$tok;

$basic = App\Models\Plan::create(['merchant_id' => $m, 'name' => 'Basic', 'base_price' => 1000, 'included_units' => 10000, 'overage_rate' => 0.10]);
$pro = App\Models\Plan::create(['merchant_id' => $m, 'name' => 'Pro', 'base_price' => 3000, 'included_units' => 50000, 'overage_rate' => 0.08]);

$today = CarbonImmutable::today();
$prevStart = $today->startOfMonth()->subMonthNoOverflow();
$thisStart = $today->startOfMonth();

$customers = [
    'Beta Retail Pvt Ltd' => ['cur' => 3000, 'prev' => 3000, 'plan' => $pro],
    'Craft Foods Co.'     => ['cur' => 1000, 'prev' => 1000, 'plan' => $basic],
    'Nova Traders'        => ['cur' => 400,  'prev' => 1000, 'plan' => $basic],
    'Delta Mart'          => ['cur' => 2500, 'prev' => 2000, 'plan' => $pro],
];

$ids = [];
$subs = [];

foreach ($customers as $name => $cfg) {
    $c = DB::table('customers')->insertGetId(['merchant_id' => $m, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
    $sub = DB::table('subscriptions')->insertGetId(['customer_id' => $c, 'starts_on' => $prevStart->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
    $plan = $cfg['plan'];
    $seg = ['subscription_id' => $sub, 'created_at' => now(), 'updated_at' => now()];

    if ($name === 'Delta Mart') {
        DB::table('subscription_segments')->insert($seg + ['plan_id' => $basic->id, 'starts_on' => $prevStart->toDateString(), 'ends_on' => $prevStart->addDays(13)->toDateString(), 'base_price' => 1000, 'included_units' => 10000, 'overage_rate' => 0.10]);
        DB::table('subscription_segments')->insert($seg + ['plan_id' => $pro->id, 'starts_on' => $prevStart->addDays(14)->toDateString(), 'base_price' => 3000, 'included_units' => 50000, 'overage_rate' => 0.08]);
    } else {
        DB::table('subscription_segments')->insert($seg + ['plan_id' => $plan->id, 'starts_on' => $prevStart->toDateString(), 'base_price' => $plan->base_price, 'included_units' => $plan->included_units, 'overage_rate' => $plan->overage_rate]);
    }

    $events = [];
    for ($d = $prevStart; $d < $today; $d = $d->addDay()) {
        $base = $d >= $thisStart ? $cfg['cur'] : $cfg['prev'];
        $events[] = ['merchant_id' => $m, 'customer_id' => $c, 'idempotency_key' => "seed-$c-".$d->toDateString(), 'units' => $base + ($d->day % 5) * 10, 'usage_date' => $d->toDateString()];
    }
    DB::table('usage_events')->insertOrIgnore($events);

    $ids[] = $c;
    $subs[] = $sub;
}

(new App\Jobs\AggregateUsage($ids, $prevStart->toDateString(), $today->subDay()->toDateString()))->handle();

App\Jobs\GenerateInvoices::dispatchSync($subs, $prevStart->toDateString());

Cache::forget("dashboard:v2:$m");