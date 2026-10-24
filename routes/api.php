<?php

use App\Http\Controllers\Api\AppVersionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CaptchaController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\GuestRequestController;
use App\Http\Controllers\Api\HallController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Middleware\EnsureActiveUser;
use Illuminate\Support\Facades\Route;

Route::get('/captcha', CaptchaController::class)->middleware('throttle:captcha');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login-ip');
Route::post('/guest-requests', [GuestRequestController::class, 'store'])->middleware('throttle:guest-requests');
Route::get('/app/version', AppVersionController::class);

Route::middleware(['auth:sanctum', EnsureActiveUser::class])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/tickets', [TicketController::class, 'index']);
    Route::post('/tickets', [TicketController::class, 'store']);
    Route::get('/tickets/{ticket}', [TicketController::class, 'show']);
    Route::post('/tickets/{ticket}/replies', [TicketController::class, 'reply']);
    Route::post('/tickets/{ticket}/close', [TicketController::class, 'close']);

    Route::get('/halls', [HallController::class, 'index']);
    Route::get('/halls/{hall}/slots', [HallController::class, 'slots']);

    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);
    Route::get('/guest-requests', [GuestRequestController::class, 'index']);
});
