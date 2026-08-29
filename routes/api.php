<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InvitationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ReminderController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TaskCommentController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TimeTrackingController;
use App\Http\Controllers\Api\UserController;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// Public: list all active companies (for registration selection)
Route::get('/companies/all', [CompanyController::class, 'listAll']);

// Public: list roles available for registration (exclude Owner)
Route::get('/roles', function () {
    return ['data' => Role::where('name', '!=', 'Owner')->get(['id', 'name', 'description'])];
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Profile
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::put('/profile/password', [ProfileController::class, 'updatePassword']);

    // Company
    Route::get('/company', [CompanyController::class, 'show']);
    Route::post('/companies', [CompanyController::class, 'store']);
    Route::put('/company', [CompanyController::class, 'update']);

    // Users (Company members)
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Activity Logs
    Route::get('/activity-logs', [ActivityLogController::class, 'index']);

    // Projects
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::get('/projects/{id}', [ProjectController::class, 'show']);
    Route::put('/projects/{id}', [ProjectController::class, 'update']);
    Route::delete('/projects/{id}', [ProjectController::class, 'destroy']);

    // Tasks (global)
    Route::get('/tasks', [TaskController::class, 'index']);
    Route::get('/tasks/{id}', [TaskController::class, 'show']);
    Route::put('/tasks/{id}', [TaskController::class, 'update']);
    Route::delete('/tasks/{id}', [TaskController::class, 'destroy']);

    // Tasks (nested under project)
    Route::get('/projects/{projectId}/tasks', [TaskController::class, 'index']);
    Route::post('/projects/{projectId}/tasks', [TaskController::class, 'store']);

    // Task Comments
    Route::get('/tasks/{taskId}/comments', [TaskCommentController::class, 'index']);
    Route::post('/tasks/{taskId}/comments', [TaskCommentController::class, 'store']);
    Route::delete('/tasks/{taskId}/comments/{commentId}', [TaskCommentController::class, 'destroy']);

    // Attachments
    Route::get('/tasks/{taskId}/attachments', [AttachmentController::class, 'index']);
    Route::post('/tasks/{taskId}/attachments', [AttachmentController::class, 'store']);
    Route::delete('/attachments/{id}', [AttachmentController::class, 'destroy']);

    // Invitations
    Route::get('/invitations', [InvitationController::class, 'index']);
    Route::post('/invitations', [InvitationController::class, 'store']);
    Route::delete('/invitations/{id}', [InvitationController::class, 'revoke']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::put('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

    // Time Tracking
    Route::get('/time-logs/running', [TimeTrackingController::class, 'running']);
    Route::get('/tasks/{taskId}/time-logs', [TimeTrackingController::class, 'index']);
    Route::post('/tasks/{taskId}/time-logs', [TimeTrackingController::class, 'store']);
    Route::put('/time-logs/{id}/stop', [TimeTrackingController::class, 'stop']);
    Route::put('/time-logs/{id}', [TimeTrackingController::class, 'update']);
    Route::delete('/time-logs/{id}', [TimeTrackingController::class, 'destroy']);

    // Tags
    Route::get('/tags', [TagController::class, 'index']);
    Route::post('/tags', [TagController::class, 'store']);
    Route::put('/tags/{id}', [TagController::class, 'update']);
    Route::delete('/tags/{id}', [TagController::class, 'destroy']);
    Route::post('/tasks/{taskId}/tags', [TagController::class, 'attachToTask']);
    Route::delete('/tasks/{taskId}/tags', [TagController::class, 'detachFromTask']);

    // Reminders
    Route::get('/tasks/{taskId}/reminders', [ReminderController::class, 'index']);
    Route::post('/tasks/{taskId}/reminders', [ReminderController::class, 'store']);
    Route::put('/tasks/{taskId}/reminders/{reminderId}', [ReminderController::class, 'update']);
    Route::delete('/tasks/{taskId}/reminders/{reminderId}', [ReminderController::class, 'destroy']);
    Route::get('/reminders/upcoming', [ReminderController::class, 'upcoming']);

    // Reports
    Route::get('/reports/project/{projectId}', [ReportController::class, 'project']);
    Route::get('/reports/time-summary', [ReportController::class, 'timeSummary']);
    Route::get('/reports/user-workload', [ReportController::class, 'userWorkload']);
    Route::get('/reports/user-workload/{userId}', [ReportController::class, 'userWorkload']);
});

// Public invitation accept (requires auth check inside controller)
Route::post('/invitations/accept', [InvitationController::class, 'accept']);
