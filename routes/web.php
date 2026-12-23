<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardPageController;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/merchants/{id}/dashboard', DashboardPageController::class);