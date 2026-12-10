<?php

use App\Http\Controllers\AcceptedInvitationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\NewPasswordController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetLinkController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\RegisteredUserController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => inertia('home'))->name('home');

Route::get('/invitations/{invitation}', [AcceptedInvitationController::class, 'show'])->name('invitation.accept');
Route::patch('/invitations/{invitation}', [AcceptedInvitationController::class, 'update']);

Route::get('/email/verify/{id}/{hash}', EmailVerificationController::class)
    ->middleware(['auth', 'signed', 'throttle:6,1'])
    ->name('verification.verify');
Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

Route::middleware('auth')->group(function (): void {
    Route::prefix('/dashboard')->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::controller(NotificationController::class)->prefix('/notifications')->name('notifications.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/{notification}/read', 'markAsRead')->name('read');
            Route::post('/read-all', 'markAllAsRead')->name('read-all');
            Route::delete('/{notification}', 'destroy')->name('destroy');
            Route::delete('/', 'destroyAll')->name('destroy-all');
        });

        Route::post('/projects', [ProjectController::class, 'store'])->name('project.store');
        Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('project.show');
        Route::get('/projects/{project}/permissions', [ProjectController::class, 'permissions'])->name('project.permissions');
        Route::patch('/projects/{project}', [ProjectController::class, 'update'])->name('project.update');
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('project.destroy');

        Route::get('/projects/{project}/members', [ProjectMemberController::class, 'index'])->name('project.members.index');
        Route::delete('/projects/{project}/members/{user}', [ProjectMemberController::class, 'destroy'])->name('project.members.destroy');

        Route::post('/projects/{project}/invitations', [InvitationController::class, 'store'])->name('invitation.store');

        Route::post('/projects/{project}/tickets', [TicketController::class, 'store'])->name('ticket.store');
        Route::get('/projects/{project}/tickets', [TicketController::class, 'index'])->name('ticket.index');
        Route::get('/projects/{project}/tickets/{ticket}', [TicketController::class, 'show'])->name('ticket.show');
        Route::put('/projects/{project}/tickets/{ticket}', [TicketController::class, 'update'])->name('ticket.update');
        Route::delete('/projects/{project}/tickets/{ticket}', [TicketController::class, 'destroy'])->name('ticket.delete');
    });

    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
    Route::post('/quick-login', [SessionController::class, 'quickLogin'])
        ->middleware('throttle:10,1')
        ->name('quick-login');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
});
