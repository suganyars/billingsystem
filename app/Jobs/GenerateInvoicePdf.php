<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
class GenerateInvoicePdf implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public $tries = 3;

    public function __construct(public int $invoiceId)
    {
    }


    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $inv = DB::table('invoices as i')
            ->join('subscriptions as s', 's.id', '=', 'i.subscription_id')
            ->join('customers as c', 'c.id', '=', 's.customer_id')
            ->join('merchants as m', 'm.id', '=', 'c.merchant_id')
            ->where('i.id', $this->invoiceId)
            ->select('i.*', 'c.name as customer', 'm.name as merchant')
            ->first();

        if (!$inv) {
            return;
        }

        // Everything needed is saved on the line, so no join to plans is needed
        $lines = DB::table('invoice_lines')
            ->where('invoice_id', $inv->id)
            ->orderBy('period_start')
            ->orderBy('id')
            ->get();

        $path = "invoices/invoice-{$inv->id}.pdf";

        // Same path every time, so a retry overwrites instead of duplicating.
        $pdf = Pdf::loadView('invoices.pdf', compact('inv', 'lines'))
            ->setPaper('a4', 'landscape'); // 8 columns need the width

        Storage::put($path, $pdf->output());

        DB::table('invoices')->where('id', $inv->id)->update(['pdf_path' => $path]);
    }
}
