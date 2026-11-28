<?php

use App\Http\Controllers\Api\AppDownloadController;
use App\Http\Controllers\Api\AppVersionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CaptchaController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\GuestRequestController;
use App\Http\Controllers\Api\HallController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\SamadAuthenticationController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Middleware\EnsureActiveUser;
use Illuminate\Support\Facades\Route;

Route::get('/captcha', CaptchaController::class)->middleware('throttle:captcha');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login-ip');
Route::post('/auth/samad', SamadAuthenticationController::class)->middleware('throttle:samad-auth');
Route::get('/halls', [HallController::class, 'index']);
Route::get('/halls/{hall}/slots', [HallController::class, 'slots']);
Route::get('/halls/{hall}/availability', [HallController::class, 'availability'])->middleware('auth:sanctum');
Route::get('/reservations', [ReservationController::class, 'index']);
Route::post('/reservations', [ReservationController::class, 'store']);
Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);
Route::post('/guest-requests', [GuestRequestController::class, 'store']);
Route::post('/guest-requests/status', [GuestRequestController::class, 'status']);
Route::get('/app/version', AppVersionController::class)->middleware('throttle:app-release-info');
Route::get('/app/download/{version_code}', AppDownloadController::class)
    ->whereNumber('version_code')
    ->middleware('throttle:app-download')
    ->name('api.app.download');
Route::get('/categories', [CategoryController::class, 'index']);
Route::post('/tickets', [TicketController::class, 'store'])->middleware('throttle:ticket-public');
Route::get('/tickets', [TicketController::class, 'index'])->middleware('throttle:ticket-access');
Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->middleware('throttle:ticket-access');
Route::post('/tickets/{ticket}/replies', [TicketController::class, 'reply'])->middleware('throttle:ticket-access');
Route::post('/tickets/{ticket}/close', [TicketController::class, 'close'])->middleware('throttle:ticket-access');

Route::middleware(['auth:sanctum', EnsureActiveUser::class])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/notifications', [NotificationController::class, 'index'])->middleware('throttle:notifications-poll');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->middleware('throttle:notifications-poll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->middleware('throttle:notifications-poll');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->middleware('throttle:notifications-poll');

    Route::get('/guest-requests', [GuestRequestController::class, 'index']);
});
