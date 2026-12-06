<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\AircraftController;
use App\Http\Controllers\Admin\CharterRequestController as AdminCharterRequestController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerQuoteController;
use App\Http\Controllers\Admin\FlightManagementController;
use App\Http\Controllers\Admin\HelicopterPackageController as AdminPackageController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MarginSettingController;
use App\Http\Controllers\Admin\OperatorController;
use App\Http\Controllers\Admin\OperatorQuoteController;
use App\Http\Controllers\Admin\PackageBookingManagementController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\Customer\CustomerOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FlightWebhookController;
use App\Http\Controllers\Operator\FlightReviewController;
use App\Http\Controllers\Public\CharterRequestController as PublicCharterRequestController;
use App\Http\Controllers\Public\FlightQuotationController;
use App\Http\Controllers\Public\LocationSearchController;
use App\Http\Controllers\Public\PackageController;
use App\Models\Aircraft;
use App\Models\AviationService;
use App\Models\HelicopterPackage;
use App\Services\MarginService;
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
    $packages = collect();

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
        if (Schema::hasTable('helicopter_packages')) {
            $marginService = app(MarginService::class);
            $packages = HelicopterPackage::query()
                ->where('is_active', true)
                ->take(4)
                ->get()
                ->map(function ($pkg) use ($marginService) {
                    $pkg->display_hourly_price = $marginService->applyMargin($pkg->hourly_price);
                    $pkg->display_total_price = $marginService->applyMargin($pkg->total_price);

                    return $pkg;
                });
        }
    } catch (Throwable) {
        // Safe fallback for unmigrated test environments
    }

    return view('welcome', compact('featuredAircraft', 'services', 'packages'));
});

Route::get('/locations/search', LocationSearchController::class)->name('locations.search');
Route::get('/get-helicopter-quote', [PublicCharterRequestController::class, 'create'])->name('charter-request.create');
Route::post('/get-helicopter-quote', [PublicCharterRequestController::class, 'store'])->middleware('throttle:10,1')->name('charter-request.store');
Route::get('/request-received', [PublicCharterRequestController::class, 'thankYou'])->name('charter-request.thank-you');
Route::get('/quotation/{customerQuote}', [CustomerQuoteController::class, 'publicShow'])->middleware('signed')->name('customer-quotes.public');
Route::post('/quotation/{customerQuote}/accept', [CustomerQuoteController::class, 'accept'])->middleware(['signed', 'throttle:10,1'])->name('customer-quotes.accept');
Route::get('/quotation-accepted', [CustomerQuoteController::class, 'accepted'])->name('customer-quotes.accepted');

Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
Route::get('/packages/{package:slug}', [PackageController::class, 'show'])->name('packages.show');
Route::post('/packages/{package:slug}/book', [PackageController::class, 'book'])->middleware('throttle:10,1')->name('packages.book');
Route::get('/packages/booking/{booking}/confirmation', [PackageController::class, 'confirmation'])->name('packages.confirmation');
Route::post('/packages/booking/{booking}/simulate-payment', [PackageController::class, 'simulatePayment'])->name('packages.simulate-payment');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/login/otp', [OtpLoginController::class, 'showRequestForm'])->name('login.otp');
    Route::post('/login/otp/send', [OtpLoginController::class, 'sendOtp'])->name('login.otp.send');
    Route::get('/login/otp/verify', [OtpLoginController::class, 'showVerifyForm'])->name('login.otp.verify');
    Route::post('/login/otp/verify', [OtpLoginController::class, 'verifyOtp'])->name('login.otp.verify.submit');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->middleware('can:'.Permission::ViewDashboard->value)->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Customer Orders & Invoice Downloads
    Route::get('/customer/orders', [CustomerOrderController::class, 'index'])->name('customer.orders.index');
    Route::get('/customer/orders/flight/{quotation}/invoice', [CustomerOrderController::class, 'downloadFlightInvoice'])->name('customer.orders.flight-invoice');
    Route::get('/customer/orders/package/{booking}/invoice', [CustomerOrderController::class, 'downloadPackageInvoice'])->name('customer.orders.package-invoice');

    // Admin & Vendor Package Management
    Route::resource('/admin/packages', AdminPackageController::class)->names('admin.packages');
    Route::get('/admin/package-bookings', [PackageBookingManagementController::class, 'index'])->name('admin.package-bookings.index');
    Route::get('/admin/package-bookings/{booking}', [PackageBookingManagementController::class, 'show'])->name('admin.package-bookings.show');
    Route::post('/admin/package-bookings/{booking}/approve', [PackageBookingManagementController::class, 'approve'])->name('admin.package-bookings.approve');
    Route::post('/admin/package-bookings/{booking}/reject', [PackageBookingManagementController::class, 'reject'])->name('admin.package-bookings.reject');
    Route::post('/admin/package-bookings/{booking}/confirm', [PackageBookingManagementController::class, 'confirmSlot'])->name('admin.package-bookings.confirm');

    // Super Admin Profit Margin Setting
    Route::get('/admin/margins', [MarginSettingController::class, 'edit'])->name('admin.margins.edit');
    Route::post('/admin/margins', [MarginSettingController::class, 'update'])->name('admin.margins.update');

    // Admin User Management & Password Control
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::get('/admin/users/create', [UserController::class, 'create'])->name('admin.users.create');
    Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');
    Route::get('/admin/users/{user}/edit', [UserController::class, 'edit'])->name('admin.users.edit');
    Route::put('/admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
    Route::post('/admin/users/{user}/password', [UserController::class, 'changePassword'])->name('admin.users.password');
    Route::delete('/admin/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');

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
