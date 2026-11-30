<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ItemCategoryController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\IndividualAssetController;
use App\Http\Controllers\AssetMovementController;
use App\Http\Controllers\AssetBarcodeController;
use App\Http\Controllers\MaintenanceReceiptController;
use App\Http\Controllers\MaintenanceWebController;
use App\Http\Controllers\MaintenanceAnalyticsController;
use App\Http\Controllers\DashboardController;





// Login routes
Route::get('/login', [
    AuthenticatedSessionController::class,
    'create'
])->name('login');

Route::post('/login', [
    AuthenticatedSessionController::class,
    'store'
])->name('login.store');

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordChangeController::class, 'create'])
        ->name('password.change');

    Route::post('/forgot-password/verify', [PasswordChangeController::class, 'verify'])
        ->middleware('throttle:5,1')
        ->name('password.change.verify');

    Route::post('/forgot-password/update', [PasswordChangeController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('password.change.update');
});



// Authenticated routes
Route::middleware(['auth', 'user.active'])->group(function () {


    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::post('/logout', [
        AuthenticatedSessionController::class,
        'destroy'
    ])->name('logout');



    // User Management
    Route::get('/users', [UserController::class, 'index'])
        ->middleware('permission:users.view')
        ->name('users.index');

    Route::get('/users/create', [UserController::class, 'create'])
        ->middleware('permission:users.create')
        ->name('users.create');

    Route::post('/users', [UserController::class, 'store'])
        ->middleware('permission:users.create')
        ->name('users.store');

    Route::get('/users/{user}', [UserController::class, 'show'])
        ->middleware('permission:users.view')
        ->name('users.show');
    
    // Edit User Roles
    Route::get('/users/{user}/roles/edit', [UserController::class, 'editRoles'])
        ->middleware('permission:roles.assign')
        ->name('users.roles.edit');

    Route::put('/users/{user}/roles', [UserController::class, 'updateRoles'])
        ->middleware('permission:roles.assign')
        ->name('users.roles.update');

    // Edit / Update User Record
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])
        ->middleware('permission:users.update')
        ->name('users.edit');

    Route::put('/users/{user}', [UserController::class, 'update'])
        ->middleware('permission:users.update')
        ->name('users.update');

    // Activate / Deactivate User
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
        ->middleware('permission:users.deactivate')
        ->name('users.toggle-status');

    // AUDIT LOGS
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('permission:audit.view')
        ->name('audit-logs.index');

    Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])
        ->middleware('permission:audit.view')
        ->name('audit-logs.show');


    // DEPARTMENT MANAGEMENT

    Route::get('/departments', [DepartmentController::class, 'index'])
        ->middleware('permission:departments.view')
        ->name('departments.index');

    Route::get('/departments/create', [DepartmentController::class, 'create'])
        ->middleware('permission:departments.create')
        ->name('departments.create');

    Route::post('/departments', [DepartmentController::class, 'store'])
        ->middleware('permission:departments.create')
        ->name('departments.store');

    Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])
        ->middleware('permission:departments.update')
        ->name('departments.edit');

    Route::put('/departments/{department}', [DepartmentController::class, 'update'])
        ->middleware('permission:departments.update')
        ->name('departments.update');

    Route::patch('/departments/{department}/toggle-status', [DepartmentController::class, 'toggleStatus'])
        ->middleware('permission:departments.update')
        ->name('departments.toggle-status');

    // Location Management
    Route::get('/locations', [LocationController::class, 'index'])
        ->middleware('permission:locations.view')
        ->name('locations.index');
    
    Route::get('/locations/create', [LocationController::class, 'create'])
        ->middleware('permission:locations.create')
        ->name('locations.create');
    
    Route::post('/locations', [LocationController::class, 'store'])
        ->middleware('permission:locations.create')
        ->name('locations.store');
    
    Route::get('/locations/{location}/edit', [LocationController::class, 'edit'])
        ->middleware('permission:locations.update')
        ->name('locations.edit');
    
    Route::put('/locations/{location}', [LocationController::class, 'update'])
        ->middleware('permission:locations.update')
        ->name('locations.update');
    
    Route::patch('/locations/{location}/toggle-status', [LocationController::class, 'toggleStatus'])
        ->middleware('permission:locations.update')
        ->name('locations.toggle-status');

    // Department Location Assignments
    Route::get('/departments/{department}/locations', [
        DepartmentController::class,
        'editLocations'
    ])
        ->middleware('permission:departments.update')
        ->name('departments.locations.edit');

    Route::put('/departments/{department}/locations', [
        DepartmentController::class,
        'updateLocations'
    ])
        ->middleware('permission:departments.update')
        ->name('departments.locations.update');

    // INVENTORY CATEGORY MANAGEMENT

    Route::get('/inventory/categories', [
        ItemCategoryController::class,
        'index'
    ])
        ->middleware('permission:inventory.categories.view')
        ->name('inventory.categories.index');

    Route::get('/inventory/categories/create', [
        ItemCategoryController::class,
        'create'
    ])
        ->middleware('permission:inventory.categories.create')
        ->name('inventory.categories.create');

    Route::post('/inventory/categories', [
        ItemCategoryController::class,
        'store'
    ])
        ->middleware('permission:inventory.categories.create')
        ->name('inventory.categories.store');

    Route::get('/inventory/categories/{category}/edit', [
        ItemCategoryController::class,
        'edit'
    ])
        ->middleware('permission:inventory.categories.update')
        ->name('inventory.categories.edit');

    Route::put('/inventory/categories/{category}', [
        ItemCategoryController::class,
        'update'
    ])
        ->middleware('permission:inventory.categories.update')
        ->name('inventory.categories.update');

    Route::patch('/inventory/categories/{category}/toggle-status', [
        ItemCategoryController::class,
        'toggleStatus'
    ])
        ->middleware('permission:inventory.categories.update')
        ->name('inventory.categories.toggle-status');


    // INVENTORY ITEM CATALOGUE
    
    Route::get('/inventory/items', [
        InventoryItemController::class,
        'index'
    ])
        ->middleware('permission:inventory.view')
        ->name('inventory.items.index');
    
    Route::get('/inventory/items/create', [
        InventoryItemController::class,
        'create'
    ])
        ->middleware('permission:inventory.create')
        ->name('inventory.items.create');
    
    Route::post('/inventory/items', [
        InventoryItemController::class,
        'store'
    ])
        ->middleware('permission:inventory.create')
        ->name('inventory.items.store');
    
    Route::get('/inventory/items/{item}/edit', [
        InventoryItemController::class,
        'edit'
    ])
        ->middleware('permission:inventory.update')
        ->name('inventory.items.edit');
    
    Route::put('/inventory/items/{item}', [
        InventoryItemController::class,
        'update'
    ])
        ->middleware('permission:inventory.update')
        ->name('inventory.items.update');
    
    Route::patch('/inventory/items/{item}/toggle-status', [
        InventoryItemController::class,
        'toggleStatus'
    ])
        ->middleware('permission:inventory.update')
        ->name('inventory.items.toggle-status');
        

    // INDIVIDUAL ASSET MANAGEMENT
    
    Route::get('/inventory/assets', [
        IndividualAssetController::class,
        'index'
    ])
        ->middleware('permission:inventory.view')
        ->name('inventory.assets.index');
    
    Route::get('/inventory/assets/create', [
        IndividualAssetController::class,
        'create'
    ])
        ->middleware('permission:inventory.create')
        ->name('inventory.assets.create');
    
    Route::post('/inventory/assets', [
        IndividualAssetController::class,
        'store'
    ])
        ->middleware('permission:inventory.create')
        ->name('inventory.assets.store');
    
    Route::get('/inventory/assets/{asset}', [
        IndividualAssetController::class,
        'show'
    ])
        ->middleware('permission:inventory.view')
        ->name('inventory.assets.show');
    
    Route::get('/inventory/assets/{asset}/edit', [
        IndividualAssetController::class,
        'edit'
    ])
        ->middleware('permission:inventory.update')
        ->name('inventory.assets.edit');
    
    Route::put('/inventory/assets/{asset}', [
        IndividualAssetController::class,
        'update'
    ])
        ->middleware('permission:inventory.update')
        ->name('inventory.assets.update');
    
    Route::get('/inventory/assets/{asset}/move', [AssetMovementController::class, 'create'])
        ->middleware('permission:inventory.transfer')
        ->name('inventory.assets.move');

    Route::post('/inventory/assets/{asset}/move', [AssetMovementController::class, 'store'])
        ->middleware('permission:inventory.transfer')
        ->name('inventory.assets.move.store');

    // Barcode Manager
    Route::get('/inventory/assets/{asset}/barcode', [
        AssetBarcodeController::class,
        'image'
    ])
        ->middleware('permission:inventory.view')
        ->name('inventory.assets.barcode.image');

    Route::get('/inventory/assets/{asset}/barcode/print', [
        AssetBarcodeController::class,
        'label'
    ])
        ->middleware('permission:inventory.view')
        ->name('inventory.assets.barcode.print');


    // MAINTENANCE MANAGEMENT

    Route::get('/maintenance', [
        MaintenanceWebController::class,
        'dashboard'
    ])
        ->middleware('permission:maintenance.view')
        ->name('maintenance.dashboard');

    Route::get('/maintenance/requests', [
        MaintenanceWebController::class,
        'index'
    ])
        ->middleware('permission:maintenance.view')
        ->name('maintenance.requests.index');

    Route::get('/maintenance/requests/{maintenanceRequest}', [
        MaintenanceWebController::class,
        'show'
    ])
        ->middleware('permission:maintenance.view')
        ->name('maintenance.requests.show');

    // MAINTENANCE RECEIPTS

    Route::get(
        '/maintenance/requests/{maintenanceRequest}/receipt',
        [MaintenanceReceiptController::class, 'show']
    )
        ->middleware('permission:maintenance.view')
        ->name('maintenance.receipt');

    Route::get(
        '/maintenance/requests/{maintenanceRequest}/photos/{photo}',
        [MaintenanceReceiptController::class, 'photo']
    )
        ->middleware('permission:maintenance.view')
        ->name('maintenance.photos.show');

    // Maintenance assignment and acknowledgement
    Route::post(
        '/maintenance/requests/{maintenanceRequest}/assign',
        [MaintenanceWebController::class, 'assign']
    )->name('maintenance.requests.assign');

    Route::post(
        '/maintenance/assignments/{assignment}/acknowledge',
        [MaintenanceWebController::class, 'acknowledge']
    )->name('maintenance.assignments.acknowledge');


    Route::get('/maintenance/analytics', [
        MaintenanceAnalyticsController::class,
        'index'
    ])
        ->middleware('permission:maintenance.view')
        ->name('maintenance.analytics');
});