<?php

use App\Http\Controllers\Api\AppDownloadController;
use App\Http\Controllers\Api\AppVersionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CaptchaController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DormitoryController;
use App\Http\Controllers\Api\GuestRequestController;
use App\Http\Controllers\Api\HallController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\NotificationPreferenceController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\SamadAuthenticationController;
use App\Http\Controllers\Api\StaffUserReportController;
use App\Http\Controllers\Api\TeamController;
use App\Http\Controllers\Api\TeamInvitationController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\TournamentController;
use App\Http\Controllers\Api\TournamentMatchController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsurePasswordChanged;
use Illuminate\Support\Facades\Route;

Route::get('/captcha', CaptchaController::class)->middleware('throttle:captcha');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::get('/auth/methods', [AuthController::class, 'methods'])->middleware('throttle:60,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login-ip');
Route::post('/auth/samad', SamadAuthenticationController::class)->middleware('throttle:samad-auth');
Route::get('/halls', [HallController::class, 'index']);
Route::get('/halls/{hall}/slots', [HallController::class, 'slots']);
Route::get('/halls/{hall}/availability', [HallController::class, 'availability'])->middleware('auth:sanctum');
Route::get('/reservations', [ReservationController::class, 'index']);
Route::post('/reservations', [ReservationController::class, 'store']);
Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);
Route::post('/guest-requests', [GuestRequestController::class, 'store'])->middleware('throttle:guest-request');
Route::post('/guest-requests/status', [GuestRequestController::class, 'status']);
Route::get('/dormitories', [DormitoryController::class, 'index'])->middleware('throttle:guest-availability');
Route::get('/dormitories/{dormitory}/availability', [DormitoryController::class, 'availability'])
    ->whereNumber('dormitory')
    ->middleware('throttle:guest-availability');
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

Route::middleware(['auth:sanctum', EnsureActiveUser::class, EnsurePasswordChanged::class])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::patch('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);

    Route::get('/notifications', [NotificationController::class, 'index'])->middleware('throttle:notifications-poll');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->middleware('throttle:notifications-poll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->middleware('throttle:notifications-poll');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->middleware('throttle:notifications-poll');
    Route::get('/notification-settings', [NotificationPreferenceController::class, 'index'])->middleware('throttle:notifications-poll');
    Route::put('/notification-settings', [NotificationPreferenceController::class, 'update'])->middleware('throttle:notifications-poll');

    Route::get('/guest-requests', [GuestRequestController::class, 'index']);

    Route::get('/tournaments', [TournamentController::class, 'index'])->middleware('throttle:tournaments');
    Route::get('/tournaments/{tournament}', [TournamentController::class, 'show'])->middleware('throttle:tournaments');
    Route::get('/tournaments/{tournament}/matches', [TournamentMatchController::class, 'index'])->middleware('throttle:tournaments');
    Route::get('/tournaments/{tournament}/standings', [TournamentMatchController::class, 'standings'])->middleware('throttle:tournaments');
    Route::get('/tournaments/{tournament}/bracket', [TournamentMatchController::class, 'bracket'])->middleware('throttle:tournaments');
    Route::get('/my/matches', [TournamentMatchController::class, 'myMatches'])->middleware('throttle:tournaments');
    Route::post('/tournaments/{tournament}/teams', [TeamController::class, 'store'])->middleware('throttle:team-actions');
    Route::get('/tournaments/{tournament}/teams/{team}', [TeamController::class, 'roster'])->middleware('throttle:tournaments');
    Route::get('/my/teams', [TeamController::class, 'myTeams'])->middleware('throttle:tournaments');
    Route::get('/my/team-invitations', [TeamController::class, 'invitations'])->middleware('throttle:tournaments');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->middleware('throttle:tournaments');
    Route::patch('/teams/{team}', [TeamController::class, 'update'])->middleware('throttle:team-actions');
    Route::post('/teams/{team}/submit', [TeamController::class, 'submit'])->middleware('throttle:team-actions');
    Route::post('/teams/{team}/withdraw', [TeamController::class, 'withdraw'])->middleware('throttle:team-actions');
    Route::post('/teams/{team}/members', [TeamController::class, 'addMember'])->middleware('throttle:team-actions');
    Route::delete('/teams/{team}/members/{member}', [TeamController::class, 'removeMember'])->middleware('throttle:team-actions');
    Route::post('/team-members/{member}/accept', [TeamInvitationController::class, 'accept'])->middleware('throttle:team-actions');
    Route::post('/team-members/{member}/decline', [TeamInvitationController::class, 'decline'])->middleware('throttle:team-actions');

    Route::middleware('can:user_reports.view')->group(function (): void {
        Route::get('/staff/users', [StaffUserReportController::class, 'users'])->middleware('throttle:staff-user-reports');
    });

    // A student may read their own report history; staff access is checked in the controller.
    Route::get('/staff/users/{user}', [StaffUserReportController::class, 'showUser'])->middleware('throttle:staff-user-reports');
    Route::get('/staff/users/{user}/reports', [StaffUserReportController::class, 'reports'])->middleware('throttle:staff-user-reports');
});
