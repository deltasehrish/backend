<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DepositController;
use App\Http\Controllers\Api\EmployeeIncentiveController;
use App\Http\Controllers\Api\PerformanceWarningController;
use App\Http\Controllers\Api\PopupQuestionController;
use App\Http\Controllers\Api\PaymentQrController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\StatusController;
use App\Http\Controllers\Api\TradingController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\WithdrawalChargeController;
use App\Http\Controllers\Api\WithdrawalController;
use App\Support\SecurityQuestion;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes
|--------------------------------------------------------------------------
|
| Consumed by the React frontend. Authentication is JWT: /register and /login
| hand back a token, and every guarded route expects it as
| `Authorization: Bearer <token>`.
|
| This is the whole customer-facing product. The admin side that services
| these requests is the Blade panel in routes/web.php.
|
*/

Route::prefix('auth')->group(function () {
    // Sign-up creates a wallet-bearing account.
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:30,1');
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgot-password/question', [AuthController::class, 'forgotPasswordQuestion'])->middleware('throttle:10,1');
    Route::post('forgot-password/reset', [AuthController::class, 'forgotPasswordReset'])->middleware('throttle:10,1');

    // Refresh accepts an expired-but-refreshable token, so it sits outside the
    // auth:api guard, which would reject the request before it got here.
    Route::post('refresh', [AuthController::class, 'refresh']);

    // Shared by customers and employees: both sign in through these.
    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::get('security-question', [AuthController::class, 'securityQuestion']);
        Route::post('security-question', [AuthController::class, 'updateSecurityQuestion'])->middleware('throttle:10,1');
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// Preset security questions for signup, profile, and password recovery.
Route::get('security-questions', fn () => response()->json(['data' => SecurityQuestion::LIST]));

// Public platform settings (WhatsApp support number, etc.)
Route::get('settings', SettingController::class);

// Questions and answers for the popup shown when the app opens, readable
// before sign-in.
Route::get('popup-questions', PopupQuestionController::class);

// Public uploaded files served from PostgreSQL.
Route::get('/uploads/{path}', [\App\Http\Controllers\Api\UploadController::class, 'show'])
    ->where('path', '.*');

// Customers only. An employee holds a valid token but is answered 403 here.
Route::middleware(['auth:api', 'customer'])->group(function () {
    // One call that drives every "waiting on the admin" indicator in the app,
    // so the frontend can poll a single endpoint instead of four.
    Route::get('status', StatusController::class);

    Route::get('wallet', [WalletController::class, 'show']);
    Route::get('wallet/transactions', [WalletController::class, 'transactions']);

    // The QR to scan, and the "I have paid" form that follows it.
    Route::get('payment-qr', PaymentQrController::class);
    Route::get('deposits', [DepositController::class, 'index']);
    Route::post('deposits', [DepositController::class, 'store'])->middleware('throttle:30,1');

    // Starting a run takes no amount: it commits the whole spendable balance.
    Route::get('trading', [TradingController::class, 'index']);
    Route::post('trading/start', [TradingController::class, 'start'])->middleware('throttle:30,1');

    // The charge popups shown before the payout form is accepted: one GET for
    // the whole sequence resolved against the amount, then one POST per popup
    // as the customer pays each charge into its own QR.
    Route::get('withdrawals/charges', [WithdrawalChargeController::class, 'index']);
    Route::post('withdrawals/charges/{withdrawalCharge}/pay', [WithdrawalChargeController::class, 'pay'])
        ->middleware('throttle:60,1');

    Route::get('withdrawals', [WithdrawalController::class, 'index']);
    Route::post('withdrawals', [WithdrawalController::class, 'store'])->middleware('throttle:30,1');
});

// Employees only. A customer holds a valid token but is answered 403 here.
Route::middleware(['auth:api', 'employee'])->prefix('employee')->group(function () {
    // One row per day: check-in marks the employee present, check-out closes
    // the day. "Today" is the date in config('app.attendance_timezone').
    Route::get('attendance', [AttendanceController::class, 'index']);
    Route::get('attendance/today', [AttendanceController::class, 'today']);
    Route::post('attendance/check-in', [AttendanceController::class, 'checkIn'])->middleware('throttle:30,1');
    Route::post('attendance/check-out', [AttendanceController::class, 'checkOut'])->middleware('throttle:30,1');

    // Warnings the admin has issued, however many there are.
    Route::get('performance-warnings', PerformanceWarningController::class);

    // How many incentives the admin has given. A count only.
    Route::get('incentives', EmployeeIncentiveController::class);
});
