<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\AircraftController;
use App\Http\Controllers\Admin\CharterRequestController as AdminCharterRequestController;
use App\Http\Controllers\Admin\CustomerQuoteController;
use App\Http\Controllers\Admin\OperatorController;
use App\Http\Controllers\Admin\OperatorQuoteController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Public\CharterRequestController as PublicCharterRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/get-helicopter-quote', [PublicCharterRequestController::class, 'create'])->name('charter-request.create');
Route::post('/get-helicopter-quote', [PublicCharterRequestController::class, 'store'])->middleware('throttle:10,1')->name('charter-request.store');
Route::get('/request-received', [PublicCharterRequestController::class, 'thankYou'])->name('charter-request.thank-you');
Route::get('/quotation/{customerQuote}', [CustomerQuoteController::class, 'publicShow'])->middleware('signed')->name('customer-quotes.public');
Route::post('/quotation/{customerQuote}/accept', [CustomerQuoteController::class, 'accept'])->middleware(['signed', 'throttle:10,1'])->name('customer-quotes.accept');
Route::get('/quotation-accepted', [CustomerQuoteController::class, 'accepted'])->name('customer-quotes.accepted');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->middleware('can:'.Permission::ViewDashboard->value)->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/admin/charter-requests', [AdminCharterRequestController::class, 'index'])->name('admin.charter-requests.index');
    Route::get('/admin/charter-requests/{charterRequest}', [AdminCharterRequestController::class, 'show'])->name('admin.charter-requests.show');
    Route::patch('/admin/charter-requests/{charterRequest}/status', [AdminCharterRequestController::class, 'updateStatus'])->name('admin.charter-requests.status');
    Route::resource('/admin/operators', OperatorController::class)->names('admin.operators');
    Route::patch('/admin/operators/{operator}/verify', [OperatorController::class, 'verify'])->name('admin.operators.verify');
    Route::resource('/admin/aircraft', AircraftController::class)->names('admin.aircraft');
    Route::post('/admin/operator-quotes', [OperatorQuoteController::class, 'store'])->name('admin.operator-quotes.store');
    Route::post('/admin/customer-quotes', [CustomerQuoteController::class, 'store'])->name('admin.customer-quotes.store');
    Route::get('/admin/customer-quotes/{customerQuote}', [CustomerQuoteController::class, 'show'])->name('admin.customer-quotes.show');
});
