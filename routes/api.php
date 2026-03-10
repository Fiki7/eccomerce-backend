<?php
// routes/api.php — AdminPanel Pro (Full Routes)
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Api\{
    DashboardController, UserController, ProductController,
    CategoryController, OrderController, CustomerController,
    FinanceController, PaymentController, DiscountController,
    ReviewController, ShipmentController, InventoryController,
    NotificationController, AuditLogController, SettingsController,
    BackupController, ReportController, RoleController, SupportController,
    BannerController, FlashSaleController, WishlistController
};

// ── Public Routes ─────────────────────────────────────────────────────────────
Route::prefix('v1')->group(function () {

    // Auth (no token)
    Route::prefix('auth')->group(function () {
        Route::post('login',          [AuthController::class, 'login']);
        Route::post('register',       [AuthController::class, 'register']);
        Route::post('forgot-password',[AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
    });

    // Public product catalog (customer-facing)
    Route::get('catalog/products',              [ProductController::class, 'index']);
    Route::get('catalog/products/{id}',         [ProductController::class, 'show']);
    Route::get('catalog/categories',            [CategoryController::class, 'index']);
    Route::get('catalog/products/{id}/reviews', [ReviewController::class,  'byProduct']);
    Route::post('catalog/discounts/validate',   [DiscountController::class,'validateCode']);

    // Payment webhook (from gateway, no auth)
    Route::post('payments/webhook', [PaymentController::class, 'webhook']);

    // ── Authenticated Routes ──────────────────────────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::prefix('auth')->group(function () {
            Route::get ('profile',         [AuthController::class, 'profile']);
            Route::put ('profile',         [AuthController::class, 'updateProfile']);
            Route::post('change-password', [AuthController::class, 'changePassword']);
            Route::post('logout',          [AuthController::class, 'logout']);
        });

        // Dashboard
        Route::prefix('dashboard')->group(function () {
            Route::get('stats',      [DashboardController::class, 'stats']);
            Route::get('charts',     [DashboardController::class, 'charts']);
            Route::get('activities', [DashboardController::class, 'activities']);
        });

        // Products
        Route::apiResource('products', ProductController::class);
        Route::patch('products/{id}/stock',  [ProductController::class, 'updateStock']);
        Route::get('inventory/alerts',       [ProductController::class, 'stockAlerts']);

        // Categories
        Route::apiResource('categories', CategoryController::class);

        // Orders
        Route::apiResource('orders', OrderController::class)->except(['update','destroy']);
        Route::patch('orders/{id}/status', [OrderController::class, 'updateStatus']);

        // Customers
        Route::apiResource('customers', CustomerController::class);

        // Finance
        Route::prefix('finance')->group(function () {
            Route::get ('summary',          [FinanceController::class, 'summary']);
            Route::get ('transactions',     [FinanceController::class, 'transactions']);
            Route::post('transactions',     [FinanceController::class, 'createTransaction']);
            Route::get ('export',           [FinanceController::class, 'export']);
        });

        // Payments
        Route::prefix('payments')->group(function () {
            Route::get ('methods',           [PaymentController::class, 'methods']);
            Route::post('',                  [PaymentController::class, 'create']);
            Route::get ('{id}/status',       [PaymentController::class, 'status']);
            Route::post('{id}/confirm',      [PaymentController::class, 'confirm']);
            Route::post('{id}/cancel',       [PaymentController::class, 'cancel']);
            Route::get ('order/{orderId}',   [PaymentController::class, 'byOrder']);
        });

        // Discounts & Vouchers
        Route::apiResource('discounts', DiscountController::class);
        Route::post('discounts/validate',   [DiscountController::class, 'validateCode']);

        // Reviews
        Route::get ('reviews',              [ReviewController::class, 'index']);
        Route::get ('reviews/{id}',         [ReviewController::class, 'show']);
        Route::patch('reviews/{id}/status', [ReviewController::class, 'updateStatus']);
        Route::post ('reviews/{id}/reply',  [ReviewController::class, 'reply']);
        Route::delete('reviews/{id}',       [ReviewController::class, 'destroy']);
        Route::post ('products/{id}/reviews',[ReviewController::class,'store']);

        // Shipments
        Route::apiResource('shipments', ShipmentController::class)->except(['update','destroy']);
        Route::patch('shipments/{id}/status', [ShipmentController::class, 'updateStatus']);
        Route::get ('shipments/{id}/track',   [ShipmentController::class, 'track']);
        Route::post('shipments/rates',        [ShipmentController::class, 'rates']);

        // Notifications
        Route::prefix('notifications')->group(function () {
            Route::get ('',          [NotificationController::class, 'index']);
            Route::patch('{id}/read',[NotificationController::class, 'markRead']);
            Route::patch('read-all', [NotificationController::class, 'markAllRead']);
            Route::delete('{id}',    [NotificationController::class, 'destroy']);
        });

        // Reports
        Route::prefix('reports')->group(function () {
            Route::get('sales',          [ReportController::class, 'sales']);
            Route::get('finance',        [ReportController::class, 'finance']);
            Route::get('inventory',      [ReportController::class, 'inventory']);
            Route::get('users',          [ReportController::class, 'users']);
            Route::get('export/{type}',  [ReportController::class, 'export']);
        });

        // Inventory
        Route::prefix('inventory')->group(function () {
            Route::get ('',                  [InventoryController::class, 'index']);
            Route::get ('alerts',            [InventoryController::class, 'alerts']);
            Route::get ('{productId}/logs',  [InventoryController::class, 'logs']);
            Route::post('adjust',            [InventoryController::class, 'adjust']);
            Route::post('bulk-adjust',       [InventoryController::class, 'bulkAdjust']);
        });

        // Banners
        Route::prefix('banners')->group(function () {
            Route::get   ('',            [BannerController::class, 'index']);
            Route::get   ('{id}',        [BannerController::class, 'show']);
            Route::post  ('',            [BannerController::class, 'store']);
            Route::put   ('{id}',        [BannerController::class, 'update']);
            Route::patch ('{id}/toggle', [BannerController::class, 'toggle']);
            Route::patch ('reorder',     [BannerController::class, 'reorder']);
            Route::delete('{id}',        [BannerController::class, 'destroy']);
        });

        // Flash Sales
        Route::prefix('flash-sales')->group(function () {
            Route::get   ('',                [FlashSaleController::class, 'index']);
            Route::get   ('{id}',            [FlashSaleController::class, 'show']);
            Route::post  ('',                [FlashSaleController::class, 'store']);
            Route::put   ('{id}',            [FlashSaleController::class, 'update']);
            Route::patch ('{id}/items',      [FlashSaleController::class, 'updateItems']);
            Route::patch ('{id}/end',        [FlashSaleController::class, 'end']);
            Route::delete('{id}',            [FlashSaleController::class, 'destroy']);
        });

        // Wishlist (customer)
        Route::prefix('wishlist')->group(function () {
            Route::get   ('',                    [WishlistController::class, 'index']);
            Route::post  ('',                    [WishlistController::class, 'store']);
            Route::delete('clear',               [WishlistController::class, 'clear']);
            Route::post  ('move-to-cart',        [WishlistController::class, 'moveToCart']);
            Route::get   ('check/{productId}',   [WishlistController::class, 'check']);
            Route::delete('{productId}',         [WishlistController::class, 'destroy']);
        });

        // Support Tickets
        Route::prefix('support/tickets')->group(function () {
            Route::get ('',          [SupportController::class, 'index']);
            Route::post('',          [SupportController::class, 'store']);
            Route::get ('{id}',      [SupportController::class, 'show']);
            Route::post('{id}/reply',[SupportController::class, 'reply']);
            Route::patch('{id}/close',[SupportController::class,'close']);
        });

        // ── Super Admin Only ──────────────────────────────────────────────────
        Route::middleware('role:super_admin')->group(function () {

            // Users management
            Route::apiResource('users', UserController::class);
            Route::patch('users/{id}/toggle-status',     [UserController::class, 'toggleStatus']);
            Route::delete('users/bulk',                  [UserController::class, 'bulkDelete']);
            Route::put('users/{id}/permissions',         [UserController::class, 'updatePermissions']);

            // Roles & Permissions
            Route::get ('roles',                         [RoleController::class, 'index']);
            Route::post('roles',                         [RoleController::class, 'store']);
            Route::get ('roles/{id}',                    [RoleController::class, 'show']);
            Route::put ('roles/{id}',                    [RoleController::class, 'update']);
            Route::delete('roles/{id}',                  [RoleController::class, 'destroy']);
            Route::get ('permissions',                   [RoleController::class, 'permissions']);
            Route::post('roles/{id}/permissions',        [RoleController::class, 'assignPermissions']);

            // Audit Logs
            Route::get('audit-logs',  [AuditLogController::class, 'index']);
            Route::get('system-logs', [AuditLogController::class, 'systemLogs']);

            // Settings
            Route::get ('settings',             [SettingsController::class, 'index']);
            Route::put ('settings',             [SettingsController::class, 'update']);
            Route::get ('settings/system-info', [SettingsController::class, 'systemInfo']);

            // Backup
            Route::get ('backup/list',    [BackupController::class, 'index']);
            Route::post('backup/create',  [BackupController::class, 'create']);
            Route::post('backup/restore', [BackupController::class, 'restore']);
        });
    });
});