<?php 
use App\Jobs\{AggregateUsage, GenerateInvoices};
use Illuminate\Support\Facades\{DB, Schedule};

Schedule::call(function () {
    $day = now()->subDay()->toDateString();
    DB::table('customers')->chunkById(500, fn ($rows) =>
        AggregateUsage::dispatch($rows->pluck('id')->all(), $day, $day));
})->dailyAt('00:15');

Schedule::call(function () {
    $month = now()->subMonthNoOverflow()->startOfMonth();
    DB::table('subscriptions')
        ->where('starts_on', '<=', $month->copy()->endOfMonth()->toDateString())
        ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $month->toDateString()))
        ->chunkById(500, fn ($rows) =>
            GenerateInvoices::dispatch($rows->pluck('id')->all(), $month->toDateString()));
})->monthlyOn(1, '01:00');