<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

/**
 * Authentication Routes (Public)
 */
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

/**
 * Invitation acceptance (supports unauthenticated users for registration flow)
 */
Route::get('/invitations/{token}', [InvitationController::class, 'show']);
Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept']);

/**
 * Authenticated Routes
 */
Route::middleware('auth:sanctum')->group(function () {
    // User endpoints
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::patch('/user/profile', [AuthController::class, 'updateProfile']);
    Route::put('/user/password', [AuthController::class, 'updatePassword']);
    Route::delete('/tokens', [AuthController::class, 'revokeOtherTokens']);
    Route::delete('/user', [AuthController::class, 'deleteAccount']);
    Route::post('/user/two-factor', [AuthController::class, 'enableTwoFactor']);
    Route::post('/user/two-factor/confirm', [AuthController::class, 'confirmTwoFactor']);
    Route::delete('/user/two-factor', [AuthController::class, 'disableTwoFactor']);

    // Token management endpoints
    Route::get('/tokens', [AuthController::class, 'listTokens']);
    Route::delete('/tokens/current', [AuthController::class, 'revokeCurrentToken']);
    Route::delete('/tokens/{tokenId}', [AuthController::class, 'revokeToken']);

    // Organization CRUD (does not require org.selected)
    Route::get('/organizations/suggested', [OrganizationController::class, 'suggested']);
    Route::apiResource('organizations', OrganizationController::class);
    Route::post('/organizations/{organization}/switch', [OrganizationController::class, 'switch']);
    Route::post('/organizations/{organization}/join', [OrganizationController::class, 'join']);
    Route::get('/organizations/{organization}/join-requests', [OrganizationController::class, 'joinRequests']);
    Route::post('/join-requests/{joinRequest}/approve', [OrganizationController::class, 'approveJoinRequest']);
    Route::post('/join-requests/{joinRequest}/reject', [OrganizationController::class, 'rejectJoinRequest']);

    // Organization membership management
    Route::apiResource('organizations.members', MemberController::class)
        ->only(['index', 'update', 'destroy']);
    Route::apiResource('organizations.invitations', InvitationController::class)
        ->only(['index', 'store', 'destroy']);

    /**
     * Tenant-scoped routes (require an active organization)
     */
    Route::middleware('org.selected')->group(function () {
        // Dashboard Stats
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Notifications API
        Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index']);
        Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead']);
        Route::delete('/notifications/{id}', [\App\Http\Controllers\NotificationController::class, 'destroy']);

        // Project CRUD
        Route::apiResource('projects', ProjectController::class);

        // Nested resources under projects
        Route::apiResource('projects.categories', CategoryController::class)->scoped();
        Route::post('projects/{project}/assets/import', [AssetController::class, 'import']);
        Route::apiResource('projects.assets', AssetController::class)->scoped();
        Route::apiResource('projects.activities', ActivityController::class)
            ->scoped()
            ->only(['index', 'show']);
    });
});
