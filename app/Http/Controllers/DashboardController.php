<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Services\DashboardService;
class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
   public function __invoke(Request $request, int $id, DashboardService $dashboard)
{
    abort_unless((int) $request->attributes->get('merchant_id') === $id, 403, 'Forbidden.');

    return $dashboard->get($id);
}
}
