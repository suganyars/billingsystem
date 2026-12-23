<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
class InvoicePdfController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, int $invoice)
    {
        $merchantId = $request->attributes->get('merchant_id');

        // Only the merchant's own invoices
        $inv = DB::table('invoices as i')
            ->join('subscriptions as s', 's.id', '=', 'i.subscription_id')
            ->join('customers as c', 'c.id', '=', 's.customer_id')
            ->join('merchants as m', 'm.id', '=', 'c.merchant_id')
            ->where('i.id', $invoice)
            ->where('c.merchant_id', $merchantId)
            ->select('i.*', 'c.name as customer', 'm.name as merchant')
            ->first();

        abort_unless($inv, 404, 'Invoice not found.');

        $lines = DB::table('invoice_lines as l')
            ->join('subscription_segments as ss', 'ss.id', '=', 'l.subscription_segment_id')
            ->join('plans as p', 'p.id', '=', 'ss.plan_id')
            ->where('l.invoice_id', $inv->id)
            ->select('l.*', 'p.name as plan', 'ss.starts_on', 'ss.ends_on')
            ->get();

        return Pdf::loadView('invoices.pdf', compact('inv', 'lines'))
            ->download("invoice-{$inv->id}.pdf");
    }
}
