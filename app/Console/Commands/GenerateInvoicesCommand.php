<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\GenerateInvoices;
use Illuminate\Support\Facades\DB;

class GenerateInvoicesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:invoice {month : First day of the month, e.g. 2026-12-01} {--subscription= : One subscription ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate invoices for a month';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $month = $this->argument('month');

        $query = DB::table('subscriptions');
        if ($this->option('subscription')) {
            $query->where('id', $this->option('subscription'));
        }

        $query->chunkById(500, fn($rows) =>
            GenerateInvoices::dispatch($rows->pluck('id')->all(), $month));

        $this->info('Invoice jobs queued.');

        return self::SUCCESS;
    }
}
