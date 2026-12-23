<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\DashboardService;
use Illuminate\Support\Facades\DB;
class DashboardPageController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(int $id, DashboardService $dashboard)
    {
        abort_unless(DB::table('merchants')->where('id', $id)->exists(), 404);

        return view('dashboard', ['d' => $dashboard->get($id)]);
    }
}
