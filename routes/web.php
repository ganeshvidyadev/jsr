<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\AircraftController;
use App\Http\Controllers\Admin\CommunicationController;
use App\Http\Controllers\Admin\CommunicationTemplateController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\FlightManagementController;
use App\Http\Controllers\Admin\HelicopterPackageController as AdminPackageController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MailAccountController;
use App\Http\Controllers\Admin\MarginSettingController;
use App\Http\Controllers\Admin\OperatorController;
use App\Http\Controllers\Admin\PackageBookingManagementController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\Customer\CustomerOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FlightWebhookController;
use App\Http\Controllers\Operator\FlightReviewController;
use App\Http\Controllers\Public\AvailableAircraftTypeController;
use App\Http\Controllers\Public\FlightQuotationController;
use App\Http\Controllers\Public\LocationSearchController;
use App\Http\Controllers\Public\PackageController;
use App\Http\Controllers\Public\ServiceLandingController;
use App\Http\Controllers\Public\SitemapController;
use App\Models\Aircraft;
use App\Models\AviationService;
use App\Models\HelicopterPackage;
use App\Services\MarginService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/helicopter-quotation', [FlightQuotationController::class, 'create'])->name('flights.create');
Route::post('/helicopter-quotation', [FlightQuotationController::class, 'store'])->middleware('throttle:10,1')->name('flights.store');
Route::get('/helicopter-quotation/available-types', AvailableAircraftTypeController::class)->middleware('throttle:60,1')->name('flights.available-types');
Route::middleware('signed')->prefix('flight-quotation/{quotation}')->group(function (): void {
    Route::get('/', [FlightQuotationController::class, 'show'])->name('flights.show');
    Route::get('/modify', [FlightQuotationController::class, 'modify'])->name('flights.modify');
    Route::post('/submit', [FlightQuotationController::class, 'submit'])->middleware('throttle:10,1')->name('flights.submit');
    Route::post('/accept', [FlightQuotationController::class, 'accept'])->middleware('throttle:10,1')->name('flights.accept');
    Route::post('/verify-payment', [FlightQuotationController::class, 'verifyPayment'])->middleware('throttle:15,1')->name('flights.verify-payment');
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
    Route::post('/admin/flight-aircraft-types/{aircraftType}', [FlightManagementController::class, 'aircraftType'])->name('admin.flights.aircraft-type');
    Route::post('/admin/flight-services', [FlightManagementController::class, 'service'])->name('admin.flights.service');
    Route::post('/admin/flight-aircraft/{aircraft}', [FlightManagementController::class, 'aircraft'])->name('admin.flights.aircraft');
    Route::post('/admin/flight-locations/{location}', [FlightManagementController::class, 'location'])->name('admin.flights.location');
    Route::post('/admin/flight-operators/{operator}', [FlightManagementController::class, 'operatorAccount'])->name('admin.flights.operator-account');
    Route::get('/admin/flight-requests/{quotation}', [FlightManagementController::class, 'show'])->name('admin.flights.show');
    Route::get('/admin/flight-requests/{quotation}/emails/{delivery}/preview', [FlightManagementController::class, 'previewEmail'])->whereNumber('delivery')->name('admin.flights.email-preview');
    foreach (['assign', 'cancel', 'refund', 'reconcile', 'resend'] as $action) {
        Route::post('/admin/flight-requests/{quotation}/'.$action, [FlightManagementController::class, $action])->name('admin.flights.'.$action);
    }
    Route::post('/admin/flight-requests/{quotation}/operator-quote', [FlightManagementController::class, 'acceptOnBehalfOfOperator'])->name('admin.flights.operator-quote');
    Route::post('/admin/flight-requests/{quotation}/mark-payment-done', [FlightManagementController::class, 'markPaymentDone'])->name('admin.flights.mark-payment-done');
    Route::post('/admin/flight-requests/{quotation}/vendor-payment', [FlightManagementController::class, 'recordVendorPayment'])->name('admin.flights.vendor-payment');
    Route::get('/admin/flight-requests/{quotation}/invoice', [FlightManagementController::class, 'downloadInvoice'])->name('admin.flights.invoice');
});

$websiteHome = function () {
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
};

Route::get('/', $websiteHome);
Route::get('/website', $websiteHome)->name('website');
Route::view('/about-us', 'public.about')->name('about');
foreach (ServiceLandingController::routeMap() as $serviceSlug => $serviceRouteName) {
    Route::get('/'.$serviceSlug, [ServiceLandingController::class, 'show'])
        ->defaults('slug', $serviceSlug)
        ->name($serviceRouteName);
}
Route::view('/terms-and-conditions', 'public.legal.terms')->name('terms');
Route::view('/privacy-policy', 'public.legal.privacy')->name('privacy');
Route::get('/sitemap.xml', [SitemapController::class, 'xml'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::get('/locations/search', LocationSearchController::class)->name('locations.search');
Route::get('/get-helicopter-quote', function (Request $request) {
    return redirect()->route('flights.create', array_filter([
        'stops' => array_values(array_filter([
            array_filter(['location_id' => $request->query('origin_location_id'), 'name' => $request->query('origin')]),
            array_filter(['location_id' => $request->query('destination_location_id'), 'name' => $request->query('destination')]),
        ])),
        'departure_date' => $request->query('departure_date'),
        'passengers' => $request->query('passengers'),
    ]), 301);
})->name('charter-request.create');

Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
Route::get('/packages/{package:slug}', [PackageController::class, 'show'])->name('packages.show');
Route::post('/packages/{package:slug}/book', [PackageController::class, 'book'])->middleware('throttle:10,1')->name('packages.book');
Route::get('/packages/booking/{booking}/confirmation', [PackageController::class, 'confirmation'])->name('packages.confirmation');
Route::post('/packages/booking/{booking}/razorpay-order', [PackageController::class, 'createRazorpayOrder'])->middleware('throttle:15,1')->name('packages.razorpay-order');
Route::post('/packages/booking/{booking}/razorpay-verify', [PackageController::class, 'verifyRazorpayPayment'])->middleware('throttle:15,1')->name('packages.razorpay-verify');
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
    Route::redirect('/admin/package-bookings', '/admin/flight-requests?type=package')->name('admin.package-bookings.index');
    Route::get('/admin/package-bookings/{booking}', [PackageBookingManagementController::class, 'show'])->name('admin.package-bookings.show');
    Route::post('/admin/package-bookings/{booking}/approve', [PackageBookingManagementController::class, 'approve'])->name('admin.package-bookings.approve');
    Route::post('/admin/package-bookings/{booking}/reject', [PackageBookingManagementController::class, 'reject'])->name('admin.package-bookings.reject');
    Route::post('/admin/package-bookings/{booking}/confirm', [PackageBookingManagementController::class, 'confirmSlot'])->name('admin.package-bookings.confirm');

    // Super Admin Profit Margin Setting
    Route::get('/admin/margins', [MarginSettingController::class, 'edit'])->name('admin.margins.edit');
    Route::put('/admin/margins', [MarginSettingController::class, 'update'])->name('admin.margins.update');

    // Admin User Management & Password Control
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::get('/admin/users/create', [UserController::class, 'create'])->name('admin.users.create');
    Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');
    Route::get('/admin/users/{user}/edit', [UserController::class, 'edit'])->name('admin.users.edit');
    Route::put('/admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
    Route::post('/admin/users/{user}/password', [UserController::class, 'changePassword'])->name('admin.users.password');
    Route::delete('/admin/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');

    Route::post('/admin/operators/import', [OperatorController::class, 'import'])->name('admin.operators.import');
    Route::get('/admin/operators/import/sample', [OperatorController::class, 'importSample'])->name('admin.operators.import-sample');
    Route::resource('/admin/operators', OperatorController::class)->names('admin.operators');
    Route::resource('/admin/customers', CustomerController::class)->names('admin.customers');
    Route::post('/admin/locations/import', [LocationController::class, 'import'])->name('admin.locations.import');
    Route::get('/admin/locations/import/sample', [LocationController::class, 'importSample'])->name('admin.locations.import-sample');
    Route::resource('/admin/locations', LocationController::class)->names('admin.locations');
    Route::post('/admin/operators/{operator}/users', [OperatorController::class, 'storeUser'])->name('admin.operators.users.store');
    Route::patch('/admin/operators/{operator}/users/{user}', [OperatorController::class, 'updateUserRole'])->name('admin.operators.users.update');
    Route::delete('/admin/operators/{operator}/users/{user}', [OperatorController::class, 'destroyUser'])->name('admin.operators.users.destroy');
    Route::patch('/admin/operators/{operator}/commercial-terms', [OperatorController::class, 'updateCommercialTerms'])->name('admin.operators.commercial-terms.update');
    Route::post('/admin/operators/{operator}/quick-aircraft', [OperatorController::class, 'storeQuickAircraft'])->name('admin.operators.quick-aircraft.store');
    Route::patch('/admin/operators/{operator}/verify', [OperatorController::class, 'verify'])->name('admin.operators.verify');
    Route::post('/admin/aircraft/import', [AircraftController::class, 'import'])->name('admin.aircraft.import');
    Route::get('/admin/aircraft/import/sample', [AircraftController::class, 'importSample'])->name('admin.aircraft.import-sample');
    Route::patch('/admin/aircraft/{aircraft}/pricing', [AircraftController::class, 'updatePricing'])->name('admin.aircraft.pricing.update');
    Route::resource('/admin/aircraft', AircraftController::class)->names('admin.aircraft');

    // Admin Communication (multi-account Gmail-like inbox, sent, drafts, starred, archive, trash, templates, workflows, bulk mail)
    Route::prefix('admin/communications')->name('admin.communications.')->group(function (): void {
        Route::controller(CommunicationController::class)->group(function (): void {
            Route::get('/', 'inbox')->name('inbox');
            Route::get('/starred', 'starred')->name('starred');
            Route::get('/sent', 'sent')->name('sent');
            Route::get('/drafts', 'drafts')->name('drafts');
            Route::get('/archive', 'archive')->name('archive');
            Route::get('/trash', 'trash')->name('trash');
            Route::get('/compose', 'create')->name('create');
            Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
            Route::post('/bulk-action', 'bulkAction')->name('bulk-action');
            Route::post('/trash/empty', 'emptyTrash')->name('trash.empty');
            Route::post('/sync', 'sync')->middleware('throttle:6,1')->name('sync');
            Route::post('/run-reminders', 'runReminders')->name('run-reminders');
            Route::get('/{message}', 'show')->whereNumber('message')->name('show');
            Route::post('/{message}/read', 'toggleRead')->whereNumber('message')->name('toggle-read');
            Route::post('/{message}/star', 'toggleStar')->whereNumber('message')->name('toggle-star');
            Route::post('/{message}/archive', 'toggleArchive')->whereNumber('message')->name('toggle-archive');
            Route::post('/{message}/labels', 'updateLabels')->whereNumber('message')->name('labels.update');
            Route::post('/{message}/trash', 'moveToTrash')->whereNumber('message')->name('trash.move');
            Route::post('/{message}/restore', 'restore')->whereNumber('message')->name('restore');
            Route::delete('/{message}', 'forceDelete')->whereNumber('message')->name('force-delete');
            Route::get('/{message}/attachments/{attachment}', 'downloadAttachment')->whereNumber(['message', 'attachment'])->name('attachments.download');
            Route::delete('/{message}/attachments/{attachment}', 'deleteAttachment')->whereNumber(['message', 'attachment'])->name('attachments.destroy');
            Route::post('/{message}/retry', 'retry')->whereNumber('message')->name('retry');
        });

        Route::controller(MailAccountController::class)->prefix('accounts')->name('accounts.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/switch', 'switchActive')->name('switch');
            Route::get('/{account}/edit', 'edit')->whereNumber('account')->name('edit');
            Route::put('/{account}', 'update')->whereNumber('account')->name('update');
            Route::delete('/{account}', 'destroy')->whereNumber('account')->name('destroy');
            Route::post('/{account}/default', 'makeDefault')->whereNumber('account')->name('default');
            Route::post('/{account}/sync', 'syncAccount')->whereNumber('account')->middleware('throttle:6,1')->name('sync');
        });

        Route::controller(CommunicationTemplateController::class)->group(function (): void {
            Route::get('/workflows', 'workflows')->name('workflows');
            Route::get('/templates', 'index')->name('templates.index');
            Route::get('/templates/create', 'create')->name('templates.create');
            Route::post('/templates', 'store')->name('templates.store');
            Route::get('/templates/{template}/edit', 'edit')->name('templates.edit');
            Route::put('/templates/{template}', 'update')->name('templates.update');
            Route::delete('/templates/{template}', 'destroy')->name('templates.destroy');
        });
    });
});
