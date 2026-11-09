<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\AircraftController;
use App\Http\Controllers\Admin\CharterRequestController as AdminCharterRequestController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerQuoteController;
use App\Http\Controllers\Admin\FlightManagementController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\OperatorController;
use App\Http\Controllers\Admin\OperatorQuoteController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FlightWebhookController;
use App\Http\Controllers\Operator\FlightReviewController;
use App\Http\Controllers\Public\CharterRequestController as PublicCharterRequestController;
use App\Http\Controllers\Public\FlightQuotationController;
use App\Models\Aircraft;
use App\Models\AviationService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/helicopter-quotation', [FlightQuotationController::class, 'create'])->name('flights.create');
Route::post('/helicopter-quotation', [FlightQuotationController::class, 'store'])->middleware('throttle:10,1')->name('flights.store');
Route::middleware('signed')->prefix('flight-quotation/{quotation}')->group(function (): void {
    Route::get('/', [FlightQuotationController::class, 'show'])->name('flights.show');
    Route::get('/modify', [FlightQuotationController::class, 'modify'])->name('flights.modify');
    Route::post('/submit', [FlightQuotationController::class, 'submit'])->middleware('throttle:10,1')->name('flights.submit');
    Route::post('/accept', [FlightQuotationController::class, 'accept'])->middleware('throttle:10,1')->name('flights.accept');
    Route::post('/reject', [FlightQuotationController::class, 'reject'])->name('flights.reject');
    Route::get('/documents/{kind}', [FlightQuotationController::class, 'document'])->name('flights.document');
    Route::get('/supporting/{document}', [FlightQuotationController::class, 'supporting'])->name('flights.supporting');
});
Route::post('/webhooks/razorpay', FlightWebhookController::class)->name('flights.webhook');
Route::middleware('auth')->group(function (): void {
    Route::get('/my-flight-requests', [FlightQuotationController::class, 'index'])->name('flights.index');
    Route::get('/operator/flight-requests', [FlightReviewController::class, 'index'])->name('operator.flights.index');
    Route::middleware('signed')->prefix('operator/flight-requests/{assignment}')->group(function (): void {
        Route::get('/', [FlightReviewController::class, 'show'])->name('operator.flights.show');
        Route::post('/review', [FlightReviewController::class, 'review'])->name('operator.flights.review');
        Route::post('/confirm', [FlightReviewController::class, 'confirm'])->name('operator.flights.confirm');
        Route::get('/documents/{document}', [FlightReviewController::class, 'document'])->name('operator.flights.document');
    });
    Route::get('/admin/flight-requests', [FlightManagementController::class, 'index'])->name('admin.flights.index');
    Route::get('/admin/flight-settings', [FlightManagementController::class, 'setup'])->name('admin.flights.setup');
    Route::post('/admin/flight-settings', [FlightManagementController::class, 'settings'])->name('admin.flights.settings');
    Route::post('/admin/flight-services', [FlightManagementController::class, 'service'])->name('admin.flights.service');
    Route::post('/admin/flight-aircraft/{aircraft}', [FlightManagementController::class, 'aircraft'])->name('admin.flights.aircraft');
    Route::post('/admin/flight-locations/{location}', [FlightManagementController::class, 'location'])->name('admin.flights.location');
    Route::post('/admin/flight-operators/{operator}', [FlightManagementController::class, 'operatorAccount'])->name('admin.flights.operator-account');
    Route::get('/admin/flight-requests/{quotation}', [FlightManagementController::class, 'show'])->name('admin.flights.show');
    Route::get('/admin/flight-requests/{quotation}/emails/{delivery}/preview', [FlightManagementController::class, 'previewEmail'])->whereNumber('delivery')->name('admin.flights.email-preview');
    foreach (['assign', 'cancel', 'refund', 'reconcile', 'resend'] as $action) {
        Route::post('/admin/flight-requests/{quotation}/'.$action, [FlightManagementController::class, $action])->name('admin.flights.'.$action);
    }
});

Route::get('/', function () {
    $featuredAircraft = collect();
    $services = collect();

    try {
        if (Schema::hasTable('aircraft')) {
            $featuredAircraft = Aircraft::query()
                ->with(['type', 'operator', 'services', 'base'])
                ->where('status', 'active')
                ->whereNotNull('hourly_price')
                ->take(8)
                ->get();
        }
        if (Schema::hasTable('aviation_services')) {
            $services = AviationService::query()
                ->where('is_active', true)
                ->get();
        }
    } catch (Throwable) {
        // Safe fallback for unmigrated test environments
    }

    return view('welcome', compact('featuredAircraft', 'services'));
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
    Route::resource('/admin/customers', CustomerController::class)->names('admin.customers');
    Route::resource('/admin/locations', LocationController::class)->names('admin.locations');
    Route::patch('/admin/operators/{operator}/verify', [OperatorController::class, 'verify'])->name('admin.operators.verify');
    Route::resource('/admin/aircraft', AircraftController::class)->names('admin.aircraft');
    Route::post('/admin/operator-quotes', [OperatorQuoteController::class, 'store'])->name('admin.operator-quotes.store');
    Route::post('/admin/customer-quotes', [CustomerQuoteController::class, 'store'])->name('admin.customer-quotes.store');
    Route::get('/admin/customer-quotes/{customerQuote}', [CustomerQuoteController::class, 'show'])->name('admin.customer-quotes.show');
});
