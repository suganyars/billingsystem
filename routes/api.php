<?php
use App\Http\Controllers\UsageController;
use App\Http\Middleware\AuthenticateApiKey;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PlanChangeController;
use App\Http\Controllers\InvoicePdfController;
use App\Http\Controllers\DashboardController;

Route::post('/usage', UsageController::class)
    ->middleware([AuthenticateApiKey::class, 'throttle:usage']);
    Route::post('/customers/{customer}/plan', PlanChangeController::class)
    ->middleware(AuthenticateApiKey::class);

    Route::get('/invoices/{invoice}/pdf', InvoicePdfController::class)
    ->middleware(AuthenticateApiKey::class);

    Route::get('/merchants/{id}/dashboard', DashboardController::class)
    ->middleware(AuthenticateApiKey::class);