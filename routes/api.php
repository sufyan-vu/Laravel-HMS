<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MaintenanceRequestController;
use App\Http\Controllers\Api\MaintenanceLookupController;
use App\Http\Controllers\Api\IndividualAssetController;
use App\Http\Controllers\Api\InventoryLookupController;
use App\Http\Controllers\Api\AssetPhotoController;
use App\Http\Controllers\MaintenanceReceiptController;
use App\Http\Controllers\Api\MaintenanceAnalyticsController as ApiMaintenanceAnalyticsController;

use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\NotificationController;

// Public API authentication
Route::post('/login', [
    AuthController::class,
    'login',
])->middleware('throttle:10,1')->name('api.login');

// Authenticated API routes
Route::middleware([
    'auth:sanctum',
    'user.active',
])->group(function () {

    Route::post('/logout', [
        AuthController::class,
        'logout',
    ])->name('api.logout');

    Route::get('/user', [AuthController::class, 'me'])->name('api.user');

Route::post('/change-password', [
    AuthController::class,
    'changePassword',
])->name('api.change-password');


    // Maintenance request listing and details.
    Route::middleware('permission:maintenance.view')->group(function () {

        Route::get('/maintenance/requests', [
            MaintenanceRequestController::class,
            'index'
        ])->name('api.maintenance.requests.index');

        Route::get('/maintenance/requests/{maintenanceRequest}', [
            MaintenanceRequestController::class,
            'show'
        ])->name('api.maintenance.requests.show');

Route::get(
    '/maintenance/requests/{maintenanceRequest}/photos/{photo}',
    [MaintenanceReceiptController::class, 'photo']
)->name('api.maintenance.photos.show');

    // Maintenance assignment.
    Route::post(
        '/maintenance/requests/{maintenanceRequest}/assign',
        [MaintenanceRequestController::class, 'assign']
    )
        ->middleware('permission:maintenance.assign')
        ->name('api.maintenance.requests.assign');
    
    // Technician acknowledgement.
    Route::post(
        '/maintenance/assignments/{assignment}/acknowledge',
        [MaintenanceRequestController::class, 'acknowledge']
    )
        ->middleware('permission:maintenance.update')
        ->name('api.maintenance.assignments.acknowledge');
    });


    // Starts new Techniciain Updates
    // Technician work-update workflow

    Route::post(
        '/maintenance/assignments/{assignment}/start',
        [MaintenanceRequestController::class, 'startWork']
    )
        ->middleware('permission:maintenance.update')
        ->name('api.maintenance.assignments.start');

    Route::post(
        '/maintenance/assignments/{assignment}/inspection',
        [MaintenanceRequestController::class, 'inspection']
    )
        ->middleware('permission:maintenance.update')
        ->name('api.maintenance.assignments.inspection');

    Route::post(
        '/maintenance/assignments/{assignment}/progress',
        [MaintenanceRequestController::class, 'progress']
    )
        ->middleware('permission:maintenance.update')
        ->name('api.maintenance.assignments.progress');

    Route::post(
        '/maintenance/assignments/{assignment}/submit-for-verification',
        [MaintenanceRequestController::class, 'submitForVerification']
    )
        ->middleware('permission:maintenance.complete')
        ->name('api.maintenance.assignments.submit-verification');

Route::get('/maintenance/analytics/summary', [
    ApiMaintenanceAnalyticsController::class,
    'summary',
])->middleware('permission:maintenance.view')
  ->name('api.maintenance.analytics.summary');

  Route::get('/maintenance/analytics/breakdowns', [
    ApiMaintenanceAnalyticsController::class,
    'breakdowns',
])->middleware('permission:maintenance.view')
  ->name('api.maintenance.analytics.breakdowns');

  Route::get('/maintenance/analytics/departments', [
    ApiMaintenanceAnalyticsController::class,
    'departments',
])->middleware('permission:maintenance.view')
  ->name('api.maintenance.analytics.departments');


Route::get('/maintenance/analytics/performance', [
    ApiMaintenanceAnalyticsController::class,
    'performance',
])->middleware('permission:maintenance.view')
  ->name('api.maintenance.analytics.performance');

        // Never Batch
    // Maintenance verification and closure

    Route::post(
        '/maintenance/requests/{maintenanceRequest}/verify',
        [MaintenanceRequestController::class, 'verify']
    )
        ->middleware('permission:maintenance.verify')
        ->name('api.maintenance.requests.verify');

    Route::post(
        '/maintenance/requests/{maintenanceRequest}/reject-verification',
        [MaintenanceRequestController::class, 'rejectVerification']
    )
        ->middleware('permission:maintenance.verify')
        ->name('api.maintenance.requests.reject-verification');

    Route::post(
        '/maintenance/requests/{maintenanceRequest}/close',
        [MaintenanceRequestController::class, 'close']
    )
        ->middleware('permission:maintenance.verify')
        ->name('api.maintenance.requests.close');
        // Ends Technician Updates

    Route::get('/maintenance/lookups', [
        MaintenanceLookupController::class,
        'index'
    ])->middleware('permission:maintenance.submit');

    Route::get('/maintenance/lookups/assets', [
        MaintenanceLookupController::class,
        'assets'
    ])->middleware('permission:maintenance.submit');
Route::get('/maintenance/lookups/technicians', [
    MaintenanceLookupController::class,
    'technicians'
])->middleware('permission:maintenance.assign');
    Route::post('/inventory/assets', [
        IndividualAssetController::class,
        'store',
    ])->middleware('permission:inventory.create');


    Route::get('/inventory/lookups/items', [
        InventoryLookupController::class,
        'items',
    ])->middleware('permission:inventory.view');


// Device token management
Route::post('/device-tokens', [
    DeviceTokenController::class,
    'store',
])->name('api.device-tokens.store');

Route::get('/device-tokens', [
    DeviceTokenController::class,
    'index',
])->name('api.device-tokens.index');

Route::delete('/device-tokens', [
    DeviceTokenController::class,
    'destroy',
])->name('api.device-tokens.destroy');

// Notification management
Route::get('/notifications', [
    NotificationController::class,
    'index',
])->name('api.notifications.index');

Route::patch('/notifications/{id}/read', [
    NotificationController::class,
    'markAsRead',
])->name('api.notifications.read');

Route::patch('/notifications/read-all', [
    NotificationController::class,
    'markAllAsRead',
])->name('api.notifications.read-all');

// ASSET PHOTOGRAPHS

Route::get('/inventory/assets/{asset}/photos', [
    \App\Http\Controllers\Api\AssetPhotoController::class,
    'index'
])
    ->middleware('permission:inventory.view')
    ->name('api.inventory.assets.photos.index');

Route::post('/inventory/assets/{asset}/photos', [
    \App\Http\Controllers\Api\AssetPhotoController::class,
    'store'
])
    ->middleware('permission:inventory.update')
    ->name('api.inventory.assets.photos.store');    
});

// Maintenance API
Route::middleware([
    'auth:sanctum',
    'user.active',
    'permission:maintenance.submit',
])->group(function () {

    Route::post('/maintenance/requests', [
        MaintenanceRequestController::class,
        'store',
    ])->name('api.maintenance.requests.store');

});
