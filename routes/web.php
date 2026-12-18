<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Api;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MfaSetupController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProcedureController;
use App\Http\Controllers\ProfileController;
use App\Livewire;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// --- Uwierzytelnianie (F-03, F-04) ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/login/mfa', [LoginController::class, 'showMfa'])->name('login.mfa');
    Route::post('/login/mfa', [LoginController::class, 'mfa']);
    Route::get('/mfa/setup', [MfaSetupController::class, 'show'])->name('mfa.setup');
    Route::post('/mfa/setup', [MfaSetupController::class, 'store']);
    Route::get('/invitation/{token}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('/invitation/{token}', [InvitationController::class, 'store'])->name('invitation.store')->middleware('throttle:10,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update')->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/mfa/recovery-codes', [MfaSetupController::class, 'recovery'])->name('mfa.recovery');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/map', Livewire\MapExplorer::class)->name('map');

    Route::get('/incidents', Livewire\IncidentList::class)->name('incidents.index');
    Route::get('/incidents/create', Livewire\IncidentForm::class)->name('incidents.create');
    Route::get('/incidents/{incident}', Livewire\IncidentShow::class)->name('incidents.show');
    Route::get('/attachments/{attachment}', AttachmentController::class)->name('attachments.show');

    Route::get('/notifications', Livewire\NotificationInbox::class)->name('notifications.index');
    Route::get('/notifications/{notification}/open', [Api\NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/procedures', [ProcedureController::class, 'index'])->name('procedures.index');
    Route::get('/procedures/{procedure}', [ProcedureController::class, 'show'])->name('procedures.show');

    Route::get('/management', Livewire\ManagementDashboard::class)->name('management')->can('view-management');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/recovery-codes', [ProfileController::class, 'recoveryCodes'])->name('profile.recovery');
    Route::delete('/profile/sessions/{session}', [ProfileController::class, 'destroySession'])->name('profile.sessions.destroy');
    Route::delete('/profile/push/{subscription}', [ProfileController::class, 'destroyPush'])->name('profile.push.destroy');

    // --- Panel administracyjny (F-20, F-22, F-08, F-17) ---
    Route::prefix('admin')->name('admin.')->middleware('can:view-admin')->group(function () {
        Route::get('/', [Admin\AdminController::class, 'index'])->name('index');
        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index')->can('view-accounts');
        Route::get('/users/create', [Admin\UserController::class, 'create'])->name('users.create')->can('manage-accounts');
        Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store')->can('manage-accounts');
        Route::get('/users/{user}', [Admin\UserController::class, 'edit'])->name('users.edit')->can('view-accounts');
        Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update')->can('manage-accounts');
        Route::post('/users/{user}/{action}', [Admin\UserController::class, 'action'])->name('users.action')
            ->whereIn('action', ['block', 'unblock', 'reinvite', 'reset-mfa'])->can('manage-accounts');

        Route::get('/config', [Admin\ConfigController::class, 'index'])->name('config')->can('manage-config');
        Route::put('/config/categories/{category}', [Admin\ConfigController::class, 'updateCategory'])->name('config.category')->can('manage-config');
        Route::post('/config/groups', [Admin\ConfigController::class, 'storeGroup'])->name('config.groups.store')->can('manage-config');
        Route::put('/config/groups/{group}', [Admin\ConfigController::class, 'updateGroup'])->name('config.groups.update')->can('manage-config');
        Route::put('/config/locations/{location}', [Admin\ConfigController::class, 'updateLocation'])->name('config.location')->can('manage-config');

        Route::get('/maps', [Admin\MapController::class, 'index'])->name('maps.index');
        Route::post('/maps', [Admin\MapController::class, 'store'])->name('maps.store')->can('upload-maps');
        Route::get('/maps/{mapVersion}/preview', [Admin\MapController::class, 'preview'])->name('maps.preview');
        Route::post('/maps/{mapVersion}/publish', [Admin\MapController::class, 'publish'])->name('maps.publish')->can('approve-maps');
        Route::post('/maps/{mapVersion}/reject', [Admin\MapController::class, 'reject'])->name('maps.reject')->can('approve-maps');

        Route::get('/procedures', [Admin\ProcedureController::class, 'index'])->name('procedures.index')->can('view-procedure-history');
        Route::get('/procedures/create', [Admin\ProcedureController::class, 'create'])->name('procedures.create')->can('publish-procedures');
        Route::post('/procedures', [Admin\ProcedureController::class, 'store'])->name('procedures.store')->can('publish-procedures');
        Route::get('/procedures/{procedure}', [Admin\ProcedureController::class, 'show'])->name('procedures.show')->can('view-procedure-history');
        Route::post('/procedures/{procedure}/versions', [Admin\ProcedureController::class, 'storeVersion'])->name('procedures.versions.store')->can('publish-procedures');
        Route::post('/procedure-versions/{version}/publish', [Admin\ProcedureController::class, 'publish'])->name('procedures.publish')->can('publish-procedures');
        Route::post('/procedure-versions/{version}/withdraw', [Admin\ProcedureController::class, 'withdraw'])->name('procedures.withdraw')->can('publish-procedures');

        Route::get('/audit', [Admin\AuditController::class, 'index'])->name('audit')->can('view-audit');
    });

    // --- Kontrakty JSON (rozdz. 12) – sesja + CSRF, bez publicznego API ---
    Route::prefix('api/v1')->middleware('throttle:120,1')->group(function () {
        Route::get('/floors/{floor}/map', [Api\MapController::class, 'show']);
        Route::get('/locations', [Api\MapController::class, 'locations']);
        Route::post('/incidents', [Api\IncidentController::class, 'store'])->middleware('throttle:20,1');
        Route::get('/incidents/{incident}', [Api\IncidentController::class, 'show']);
        Route::post('/incidents/{incident}/transition', [Api\IncidentController::class, 'transition']);
        Route::post('/incidents/{incident}/assign', [Api\IncidentController::class, 'assign']);
        Route::post('/incidents/{incident}/comments', [Api\IncidentController::class, 'comment']);
        Route::post('/incidents/{incident}/attachments', [Api\IncidentController::class, 'attachment']);
        Route::get('/notifications', [Api\NotificationController::class, 'index']);
        Route::post('/notifications/{notification}/read', [Api\NotificationController::class, 'read']);
        Route::post('/push-subscriptions', [Api\PushSubscriptionController::class, 'store']);
        Route::delete('/push-subscriptions', [Api\PushSubscriptionController::class, 'destroy']);
    });
});

Broadcast::routes(['middleware' => ['web', 'auth']]);
