<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\BillstackWebhookController;
use App\Http\Controllers\BvnVerificationResultController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NinVerificationResultController;
use App\Http\Controllers\PersonalizationSlipController;
use App\Http\Controllers\RegisteredUserController;
use App\Http\Controllers\ServiceRequestProofController;
use App\Http\Controllers\Services;
use App\Http\Middleware\EnsureServiceIsAvailable;
use App\Models\BvnVerificationRecord;
use App\Models\NinVerificationRecord;
use App\Models\ServiceRequest;
use Illuminate\Support\Facades\Route;

Route::get('/site-logo', [Admin\SettingsController::class, 'logo'])->name('site.logo');

Route::middleware('guest')->group(function (): void {
    Route::view('/', 'auth.register')->name('home');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:10,1,register')
        ->name('register.store');

    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::post('/api/payments/billstack/webhook', BillstackWebhookController::class)->name('billstack.webhook');

Route::middleware([EnsureServiceIsAvailable::class])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'show'])->middleware('auth')->name('dashboard');

    Route::get('/demographics/search', [Services\DemographicsSearchController::class, 'show'])->middleware('auth')->name('demographics.search');
    Route::post('/demographics/search', [Services\DemographicsSearchController::class, 'handleSubmit'])->middleware('auth')->name('demographics.search.submit');
    Route::get('/personalization', [Services\PersonalizationController::class, 'show'])->middleware('auth')->name('personalization');
    Route::post('/personalization', [Services\PersonalizationController::class, 'handleSubmit'])->middleware('auth')->name('personalization.submit');
    Route::get('/personalization/{personalization:reference}/slips/{slip}', PersonalizationSlipController::class)->middleware('auth')->whereIn('slip', array_keys(NinVerificationRecord::SLIPS))->name('personalization.slip');
    Route::post('/personalization/{personalization:reference}/slips/{slip}', PersonalizationSlipController::class)->middleware('auth')->whereIn('slip', array_keys(NinVerificationRecord::SLIPS))->name('personalization.slip.purchase');
    Route::get('/nin/modification', [Services\NinModificationController::class, 'show'])->middleware('auth')->name('nin.modification');
    Route::post('/nin/modification', [Services\NinModificationController::class, 'handleSubmit'])->middleware('auth')->name('nin.modification.submit');
    Route::get('/nin/v1', [Services\NinVerificationController::class, 'show'])->middleware('auth')->defaults('version', 'v1')->name('nin.v1');
    Route::post('/nin/v1', [Services\NinVerificationController::class, 'handleVerify'])->middleware('auth')->defaults('version', 'v1')->name('nin.v1.submit');
    Route::get('/nin/v1/results/{verification:reference}', [NinVerificationResultController::class, 'show'])->middleware('auth')->name('nin.v1.result');
    Route::get('/nin/v1/results/{verification:reference}/slips/{slip}', [NinVerificationResultController::class, 'download'])->middleware('auth')->whereIn('slip', array_keys(NinVerificationRecord::SLIPS))->name('nin.v1.slip');
    Route::post('/nin/v1/results/{verification:reference}/slips/{slip}', [NinVerificationResultController::class, 'download'])->middleware('auth')->whereIn('slip', array_keys(NinVerificationRecord::SLIPS))->name('nin.v1.slip.purchase');
    Route::get('/nin/v2', [Services\NinVerificationController::class, 'show'])->middleware('auth')->defaults('version', 'v2')->name('nin.v2');
    Route::post('/nin/v2', [Services\NinVerificationController::class, 'handleVerify'])->middleware('auth')->defaults('version', 'v2')->name('nin.v2.submit');
    Route::get('/nin/v2/results/{verification:reference}', [NinVerificationResultController::class, 'show'])->middleware('auth')->name('nin.v2.result');
    Route::get('/nin/v2/results/{verification:reference}/slips/{slip}', [NinVerificationResultController::class, 'download'])->middleware('auth')->whereIn('slip', array_keys(NinVerificationRecord::SLIPS))->name('nin.v2.slip');
    Route::post('/nin/v2/results/{verification:reference}/slips/{slip}', [NinVerificationResultController::class, 'download'])->middleware('auth')->whereIn('slip', array_keys(NinVerificationRecord::SLIPS))->name('nin.v2.slip.purchase');
    Route::get('/bvn/license-onboarding', [Services\BvnLicenseOnboardingController::class, 'show'])->middleware('auth')->name('bvn.onboarding');
    Route::post('/bvn/license-onboarding', [Services\BvnLicenseOnboardingController::class, 'handleSubmit'])->middleware('auth')->name('bvn.onboarding.submit');
    Route::get('/bvn/modification', [Services\BvnModificationController::class, 'show'])->middleware('auth')->name('bvn.modification');
    Route::post('/bvn/modification', [Services\BvnModificationController::class, 'handleSubmit'])->middleware('auth')->name('bvn.modification.submit');
    Route::get('/bvn/verification', [Services\BvnVerificationController::class, 'show'])->middleware('auth')->name('bvn.verify');
    Route::post('/bvn/verification', [Services\BvnVerificationController::class, 'handleVerify'])->middleware('auth')->name('bvn.verify.submit');
    Route::get('/bvn/verification-2', [Services\BvnVerificationController::class, 'show'])->middleware('auth')->defaults('version', 'v2')->name('bvn.v2');
    Route::post('/bvn/verification-2', [Services\BvnVerificationController::class, 'handleVerify'])->middleware('auth')->defaults('version', 'v2')->name('bvn.v2.submit');
    Route::get('/bvn/verification/results/{verification:reference}', [BvnVerificationResultController::class, 'show'])->middleware('auth')->name('bvn.result');
    Route::get('/bvn/verification/results/{verification:reference}/slips/{slip}', [BvnVerificationResultController::class, 'download'])->middleware('auth')->whereIn('slip', array_keys(BvnVerificationRecord::SLIPS))->name('bvn.slip');
    Route::post('/bvn/verification/results/{verification:reference}/slips/{slip}', [BvnVerificationResultController::class, 'download'])->middleware('auth')->whereIn('slip', array_keys(BvnVerificationRecord::SLIPS))->name('bvn.slip.purchase');

    Route::get('/ipe/clearing', [Services\IpeRequestController::class, 'show'])->middleware('auth')->name('ipe.clearing');
    Route::post('/ipe/clearing', [Services\IpeRequestController::class, 'handleSubmit'])->middleware('auth')->name('ipe.clearing.submit');
    Route::get('/ipe/mod', [Services\IpeRequestController::class, 'show'])->middleware('auth')->defaults('serviceKey', 'mod-ipe')->name('ipe.mod');
    Route::post('/ipe/mod', [Services\IpeRequestController::class, 'handleSubmit'])->middleware('auth')->defaults('serviceKey', 'mod-ipe')->name('ipe.mod.submit');

    Route::get('/bvn/retrieval', [Services\BvnRetrievalController::class, 'show'])->middleware('auth')->name('bvn.retrieval');
    Route::post('/bvn/retrieval', [Services\BvnRetrievalController::class, 'handleSubmit'])->middleware('auth')->name('bvn.retrieval.submit');

    Route::get('/validations', [Services\NinValidationController::class, 'show'])->middleware('auth')->name('validations');
    Route::post('/validations', [Services\NinValidationController::class, 'handleSubmit'])->middleware('auth')->name('validations.submit');

    Route::get('/delinking', [Services\DelinkingController::class, 'show'])->middleware('auth')->name('delinking');
    Route::post('/delinking', [Services\DelinkingController::class, 'handleSubmit'])->middleware('auth')->name('delinking.submit');

    Route::get('/ipe/instant', [Services\InstantIpeController::class, 'show'])->middleware('auth')->name('ipe.instant');
    Route::post('/ipe/instant', [Services\InstantIpeController::class, 'handleSubmit'])->middleware('auth')->name('ipe.instant.submit');

    Route::get('/transactions', [DashboardController::class, 'transactions'])->middleware('auth')->name('transactions');
    Route::get('/complaints', [Services\ComplaintsController::class, 'show'])->middleware('auth')->name('complaints');
    Route::post('/complaints', [Services\ComplaintsController::class, 'handleSubmit'])->middleware('auth')->name('complaints.submit');

    Route::get('/service-requests/{serviceRequest}/proof', ServiceRequestProofController::class)->middleware('auth')->name('service-requests.proof');

    Route::middleware('auth')->group(function (): void {
        Route::post('/personalization/{reference}/check', [Services\PersonalizationController::class, 'handleCheckResult'])->name('personalization.check');
        Route::post('/ipe/instant/{entry}/check', [Services\InstantIpeController::class, 'handleCheckStatus'])->whereNumber('entry')->name('ipe.instant.check');
        Route::post('/wallet/billstack/{bank}', Services\BillstackFundingController::class)->whereIn('bank', ['PALMPAY', '9PSB'])->middleware('throttle:6,1,billstack')->name('wallet.billstack.reserve');
    });

    Route::middleware(['auth', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', [Admin\OverviewController::class, 'show'])->name('dashboard');
        Route::get('/requests', [Admin\RequestsController::class, 'show'])->middleware('can:requests.view')->name('requests');
        Route::get('/requests/service/{service}', [Admin\RequestsController::class, 'show'])->whereIn('service', ServiceRequest::ADMIN_SERVICES)->middleware('can:requests.view')->name('requests.service');
        Route::get('/requests/{requestId}', [Admin\RequestsController::class, 'show'])->whereNumber('requestId')->middleware('can:requests.view')->name('requests.show');
        Route::get('/transactions/{transactionGroup?}', [Admin\TransactionsController::class, 'show'])->whereIn('transactionGroup', array_keys(Admin\TransactionsController::GROUPS))->middleware('can:transactions.view')->name('transactions');
        Route::get('/prices', [Admin\PricesController::class, 'show'])->middleware('can:prices.view')->name('prices');
        Route::get('/availability', [Admin\AvailabilityController::class, 'show'])->middleware('can:availability.view')->name('availability');
        Route::get('/settings', [Admin\SettingsController::class, 'show'])->middleware('can:settings.view')->name('settings');
        Route::get('/users', [Admin\UsersController::class, 'show'])->middleware('can:users.view')->name('users');
        Route::get('/users/{userId}', [Admin\UsersController::class, 'show'])->whereNumber('userId')->middleware('can:users.view')->name('users.show');

        Route::post('/prices', [Admin\PricesController::class, 'handleSave'])->middleware('can:prices.edit')->name('prices.save');
        Route::post('/availability', [Admin\AvailabilityController::class, 'handleSave'])->middleware('can:availability.edit')->name('availability.save');
        Route::post('/settings', [Admin\SettingsController::class, 'handleSave'])->middleware('can:settings.edit')->name('settings.save');
        Route::post('/requests/{requestId}', [Admin\RequestsController::class, 'handleSave'])->whereNumber('requestId')->middleware('can:requests.manage')->name('requests.save');
        Route::post('/requests/{entry}/reply', [Admin\RequestsController::class, 'handleSaveReply'])->whereNumber('entry')->middleware('can:requests.manage')->name('requests.reply');
        Route::post('/requests/{entry}/refund', [Admin\RequestsController::class, 'handleRefund'])->whereNumber('entry')->middleware('can:requests.refund')->name('requests.refund');
        Route::post('/transactions/instant-ipe/{entry}/reply', [Admin\TransactionsController::class, 'handleSaveReply'])->whereNumber('entry')->defaults('transactionGroup', 'instant-ipe')->middleware('can:requests.manage')->name('transactions.reply');
        Route::post('/transactions/instant-ipe/{entry}/complete', [Admin\TransactionsController::class, 'handleComplete'])->whereNumber('entry')->defaults('transactionGroup', 'instant-ipe')->middleware('can:requests.manage')->name('transactions.complete');
        Route::post('/transactions/instant-ipe/{entry}/refund', [Admin\TransactionsController::class, 'handleRefund'])->whereNumber('entry')->defaults('transactionGroup', 'instant-ipe')->middleware('can:requests.refund')->name('transactions.refund');
        Route::post('/users/{userId}/profile', [Admin\UsersController::class, 'handleSaveProfile'])->whereNumber('userId')->middleware('can:users.edit')->name('users.profile');
        Route::post('/users/{userId}/wallet', [Admin\UsersController::class, 'handleAdjustWallet'])->whereNumber('userId')->middleware('can:wallet.adjust')->name('users.wallet');
        Route::post('/users/{userId}/status', [Admin\UsersController::class, 'handleToggleStatus'])->whereNumber('userId')->middleware('can:users.status')->name('users.status');
        Route::post('/users/{userId}/password', [Admin\UsersController::class, 'handleResetPassword'])->whereNumber('userId')->middleware('can:users.password')->name('users.password');
        Route::post('/users/{userId}/role', [Admin\UsersController::class, 'handleSaveAccess'])->whereNumber('userId')->middleware('can:roles.manage')->name('users.role');
    });

});
