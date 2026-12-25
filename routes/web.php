<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\DepositRequestController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\EmployeeIncentiveController;
use App\Http\Controllers\Admin\PerformanceWarningController;
use App\Http\Controllers\Admin\PopupQuestionController;
use App\Http\Controllers\Admin\PaymentQrCodeController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TradingRequestController;
use App\Http\Controllers\Admin\WalletController;
use App\Http\Controllers\Admin\WithdrawalChargeController;
use App\Http\Controllers\Admin\WithdrawalRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Models\Permission;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| These are the back-office panel. Everything a customer does — wallet,
| deposits, AI trading and withdrawals — is served from routes/api.php.
|
*/

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Staff only: a customer who somehow holds a session has nothing to see here.
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'role:admin,manager'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/security-question', [ProfileController::class, 'updateSecurityQuestion'])->name('profile.security-question.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Access is decided by UserPolicy / RoleController, which both read the
    // permissions granted to the signed-in user's roles.
    Route::resource('users', UserController::class)->except('show');

    Route::resource('roles', RoleController::class)->except('show');

    // One customer's money. Reading the ledger and moving it by hand are
    // separate permissions — a manual adjustment is the only way into a wallet
    // that no customer action explains, so it is held more tightly.
    Route::middleware('can:'.Permission::WALLET_VIEW)
        ->controller(WalletController::class)
        ->group(function () {
            Route::get('users/{user}/wallet', 'show')->name('wallets.show');

            Route::post('users/{user}/wallet', 'store')
                ->middleware('can:'.Permission::WALLET_ADJUST)
                ->name('wallets.adjust');
        });

    // The QR customers scan to pay in.
    Route::middleware('can:'.Permission::PAYMENTS_QR_MANAGE)
        ->controller(PaymentQrCodeController::class)
        ->group(function () {
            Route::get('payment-qr', 'index')->name('payment-qr.index');
            Route::post('payment-qr', 'store')->name('payment-qr.store');
            Route::post('payment-qr/{paymentQrCode}/activate', 'activate')->name('payment-qr.activate');
            Route::delete('payment-qr/{paymentQrCode}', 'destroy')->name('payment-qr.destroy');
        });

    // Pay-ins waiting to be checked against the bank statement. Viewing and
    // acting are separate permissions, so a manager can watch the queue
    // without being able to move money.
    Route::middleware('can:'.Permission::DEPOSITS_VIEW)
        ->controller(DepositRequestController::class)
        ->group(function () {
            Route::get('deposits', 'index')->name('deposits.index');
            Route::get('deposits/{depositRequest}', 'show')->name('deposits.show');

            Route::middleware('can:'.Permission::DEPOSITS_REVIEW)->group(function () {
                Route::post('deposits/{depositRequest}/approve', 'approve')->name('deposits.approve');
                Route::post('deposits/{depositRequest}/reject', 'reject')->name('deposits.reject');
            });
        });

    // AI trading runs.
    Route::middleware('can:'.Permission::TRADING_VIEW)
        ->controller(TradingRequestController::class)
        ->group(function () {
            Route::get('trading', 'index')->name('trading.index');
            Route::get('trading/{tradingRequest}', 'show')->name('trading.show');

            Route::middleware('can:'.Permission::TRADING_MANAGE)->group(function () {
                Route::post('trading/{tradingRequest}/start', 'start')->name('trading.start');
                Route::post('trading/{tradingRequest}/complete', 'complete')->name('trading.complete');
                Route::post('trading/{tradingRequest}/reject', 'reject')->name('trading.reject');
            });
        });

    // Payouts.
    Route::middleware('can:'.Permission::WITHDRAWALS_VIEW)
        ->controller(WithdrawalRequestController::class)
        ->group(function () {
            Route::get('withdrawals', 'index')->name('withdrawals.index');
            Route::get('withdrawals/{withdrawalRequest}', 'show')->name('withdrawals.show');

            Route::middleware('can:'.Permission::WITHDRAWALS_REVIEW)->group(function () {
                Route::post('withdrawals/{withdrawalRequest}/approve', 'approve')->name('withdrawals.approve');
                Route::post('withdrawals/{withdrawalRequest}/pay', 'pay')->name('withdrawals.pay');
                Route::post('withdrawals/{withdrawalRequest}/reject', 'reject')->name('withdrawals.reject');

                // Checking off the GST / platform fee the customer paid into
                // the charge QRs, one line at a time.
                Route::post('withdrawals/{withdrawalRequest}/charges/{chargePayment}', 'verifyCharge')
                    ->name('withdrawals.charges.verify');
            });
        });

    // The charges collected before a payout — one popup each, each with its
    // own QR. Held apart from reviewing payouts: writing what customers are
    // charged is a different job from approving one.
    Route::middleware('can:'.Permission::WITHDRAWALS_CHARGES_MANAGE)
        ->controller(WithdrawalChargeController::class)
        ->group(function () {
            Route::get('withdrawal-charges', 'index')->name('withdrawal-charges.index');
            Route::get('withdrawal-charges/create', 'create')->name('withdrawal-charges.create');
            Route::post('withdrawal-charges', 'store')->name('withdrawal-charges.store');
            Route::get('withdrawal-charges/{withdrawalCharge}/edit', 'edit')->name('withdrawal-charges.edit');
            Route::put('withdrawal-charges/{withdrawalCharge}', 'update')->name('withdrawal-charges.update');
            Route::post('withdrawal-charges/{withdrawalCharge}/toggle', 'toggle')->name('withdrawal-charges.toggle');
            Route::delete('withdrawal-charges/{withdrawalCharge}', 'destroy')->name('withdrawal-charges.destroy');
        });

    // The questions and answers shown in the popup when the customer opens the app.
    // whereNumber: Postgres errors on comparing a bigint id with text, so a
    // malformed id has to be stopped at the router to stay a 404.
    Route::middleware('can:'.Permission::POPUP_QUESTIONS_MANAGE)
        ->whereNumber('popupQuestion')
        ->controller(PopupQuestionController::class)
        ->group(function () {
            Route::get('popup-questions', 'index')->name('popup-questions.index');
            Route::get('popup-questions/create', 'create')->name('popup-questions.create');
            Route::post('popup-questions', 'store')->name('popup-questions.store');
            Route::get('popup-questions/{popupQuestion}/edit', 'edit')->name('popup-questions.edit');
            Route::put('popup-questions/{popupQuestion}', 'update')->name('popup-questions.update');
            Route::post('popup-questions/{popupQuestion}/toggle', 'toggle')->name('popup-questions.toggle');
            Route::delete('popup-questions/{popupQuestion}', 'destroy')->name('popup-questions.destroy');
        });

    // Employees: their attendance, the performance warnings issued to them and
    // their incentive count (no limit on either). Seeing them and warning them are separate
    // permissions, so a manager can watch attendance without issuing warnings.
    Route::middleware('can:'.Permission::EMPLOYEES_VIEW)
        ->whereNumber(['user', 'performanceWarning'])
        ->group(function () {
            // All employees' attendance for one day, ?date=YYYY-MM-DD (default today).
            Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');

            Route::get('employees', [EmployeeController::class, 'index'])->name('employees.index');
            Route::get('employees/{user}', [EmployeeController::class, 'show'])->name('employees.show');

            Route::middleware('can:'.Permission::EMPLOYEES_WARNINGS_MANAGE)
                ->controller(PerformanceWarningController::class)
                ->group(function () {
                    Route::post('employees/{user}/warnings', 'store')->name('employees.warnings.store');
                    Route::delete('employees/{user}/warnings/{performanceWarning}', 'destroy')->name('employees.warnings.destroy');
                });

            // Incentives are a count only: add one, or take the latest off.
            Route::middleware('can:'.Permission::EMPLOYEES_INCENTIVES_MANAGE)
                ->controller(EmployeeIncentiveController::class)
                ->group(function () {
                    Route::post('employees/{user}/incentives', 'store')->name('employees.incentives.store');
                    Route::delete('employees/{user}/incentives', 'destroy')->name('employees.incentives.destroy');
                });
        });

    // Site settings (WhatsApp support number, etc.)
    Route::middleware('can:'.Permission::SETTINGS_MANAGE)
        ->prefix('settings')
        ->name('settings.')
        ->controller(SettingController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/', 'update')->name('update');
        });
});

require __DIR__.'/auth.php';
