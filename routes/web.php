<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Retailer;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MAX HEALTH CARE — web routes
|--------------------------------------------------------------------------
| There are intentionally NO registration, sign-up or self-service password
| reset routes. Retailer accounts are created only by the Super Admin.
*/

Route::get('/', function () {
    $user = auth()->user();
    if ($user) {
        return redirect()->route($user->isSuperAdmin() ? 'admin.dashboard' : 'retailer.dashboard');
    }

    return redirect()->route('retailer.login');
})->name('home');

/* ---------------------------------------------------------------- Admin */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'showAdmin'])->name('login');
        Route::post('login', [LoginController::class, 'loginAdmin'])->middleware('throttle:20,1')->name('login.attempt');
    });

    Route::middleware(['auth', 'role:super_admin', 'active'])->group(function () {
        Route::post('logout', [LoginController::class, 'logout'])->name('logout');

        // Two-factor authentication (reachable before 2FA is passed)
        Route::get('two-factor/setup', [TwoFactorController::class, 'setup'])->name('2fa.setup');
        Route::post('two-factor/setup', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('2fa.confirm');
        Route::get('two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('2fa.challenge');
        Route::post('two-factor/challenge', [TwoFactorController::class, 'verify'])->middleware('throttle:10,1')->name('2fa.verify');

        Route::middleware(['admin.2fa', 'password.changed'])->group(function () {
            Route::get('password', [PasswordController::class, 'edit'])->name('password.edit');
            Route::put('password', [PasswordController::class, 'update'])->name('password.update');
            Route::post('two-factor/disable', [TwoFactorController::class, 'disable'])->name('2fa.disable');

            Route::get('dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

            // Retailers
            Route::get('retailers/export', [Admin\RetailerController::class, 'export'])->name('retailers.export');
            Route::resource('retailers', Admin\RetailerController::class)->except('destroy')->withTrashed(['show']);
            Route::patch('retailers/{retailer}/status', [Admin\RetailerController::class, 'toggleStatus'])->name('retailers.status');
            Route::post('retailers/{retailer}/reset-password', [Admin\RetailerController::class, 'resetPassword'])->name('retailers.reset-password');
            Route::patch('retailers/{retailer}/license', [Admin\RetailerController::class, 'verifyLicense'])->name('retailers.license');
            Route::get('retailers/{retailer}/document/{type}', [Admin\RetailerController::class, 'document'])
                ->whereIn('type', ['drug-license', 'gst-certificate'])->name('retailers.document');
            Route::delete('retailers/{retailer}', [Admin\RetailerController::class, 'archive'])->name('retailers.archive');

            // Companies & categories
            Route::resource('companies', Admin\CompanyController::class);
            Route::patch('companies/{company}/status', [Admin\CompanyController::class, 'toggleStatus'])->name('companies.status');
            Route::resource('categories', Admin\CategoryController::class)->except('show');
            Route::patch('categories/{category}/status', [Admin\CategoryController::class, 'toggleStatus'])->name('categories.status');

            // Products
            Route::get('products/import', [Admin\ProductImportController::class, 'create'])->name('products.import');
            Route::post('products/import', [Admin\ProductImportController::class, 'store'])->name('products.import.store');
            Route::get('products/import/template', [Admin\ProductImportController::class, 'template'])->name('products.import.template');
            Route::get('products/export', [Admin\ProductController::class, 'export'])->name('products.export');
            Route::post('products/bulk', [Admin\ProductController::class, 'bulk'])->name('products.bulk');
            Route::get('products/archived', [Admin\ProductController::class, 'archived'])->name('products.archived');
            Route::resource('products', Admin\ProductController::class);
            Route::post('products/{product}/duplicate', [Admin\ProductController::class, 'duplicate'])->name('products.duplicate');
            Route::patch('products/{product}/status', [Admin\ProductController::class, 'toggleStatus'])->name('products.status');
            Route::patch('products/{id}/restore', [Admin\ProductController::class, 'restore'])->name('products.restore');

            // Stock availability
            Route::get('stock', [Admin\StockController::class, 'index'])->name('stock.index');
            Route::patch('stock/{product}', [Admin\StockController::class, 'update'])->name('stock.update');
            Route::post('stock/bulk', [Admin\StockController::class, 'bulk'])->name('stock.bulk');
            Route::post('stock/import', [Admin\StockController::class, 'import'])->name('stock.import');
            Route::get('stock/template', [Admin\StockController::class, 'template'])->name('stock.template');
            Route::get('stock/history', [Admin\StockController::class, 'history'])->name('stock.history');

            // Retailer orders
            Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/export', [Admin\OrderController::class, 'exportList'])->name('orders.export-list');
            Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
            Route::post('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
            Route::post('orders/{order}/modify', [Admin\OrderController::class, 'modify'])->name('orders.modify');
            Route::get('orders/{order}/pdf', [Admin\OrderController::class, 'pdf'])->name('orders.pdf');
            Route::get('orders/{order}/export', [Admin\OrderController::class, 'export'])->name('orders.export');

            // Offers, banners
            Route::resource('schemes', Admin\SchemeController::class)->except('show');
            Route::resource('banners', Admin\BannerController::class)->except('show');
            Route::patch('banners/{banner}/status', [Admin\BannerController::class, 'toggleStatus'])->name('banners.status');

            // Announcements to retailers
            Route::resource('announcements', Admin\AnnouncementController::class)->only(['index', 'create', 'show']);
            Route::post('announcements', [Admin\AnnouncementController::class, 'store'])->middleware('throttle:10,1')->name('announcements.store');
            Route::get('announcements/{announcement}/edit', [Admin\AnnouncementController::class, 'edit'])->name('announcements.edit');
            Route::put('announcements/{announcement}', [Admin\AnnouncementController::class, 'update'])->middleware('throttle:10,1')->name('announcements.update');
            Route::post('announcements/{announcement}/send', [Admin\AnnouncementController::class, 'sendNow'])->middleware('throttle:10,1')->name('announcements.send');
            Route::post('announcements/{announcement}/cancel', [Admin\AnnouncementController::class, 'cancel'])->name('announcements.cancel');

            // Notifications
            Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::get('notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
            Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

            // Reports
            Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/{type}', [Admin\ReportController::class, 'show'])->name('reports.show');

            // Settings, security, backup
            Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::get('settings/image/{key}', [Admin\SettingController::class, 'image'])
                ->whereIn('key', ['authorised_signature', 'company_stamp'])->name('settings.image');
            Route::get('audit-logs', [Admin\AuditLogController::class, 'index'])->name('audit-logs.index');
            Route::get('audit-logs/{auditLog}', [Admin\AuditLogController::class, 'show'])->name('audit-logs.show');
            Route::get('login-logs', [Admin\AuditLogController::class, 'logins'])->name('login-logs.index');
            Route::get('backups', [Admin\BackupController::class, 'index'])->name('backups.index');
            Route::post('backups', [Admin\BackupController::class, 'store'])->middleware('throttle:5,1')->name('backups.store');
            Route::get('backups/{file}', [Admin\BackupController::class, 'download'])->name('backups.download');
            Route::delete('backups/{file}', [Admin\BackupController::class, 'destroy'])->name('backups.destroy');
        });
    });
});

/* ------------------------------------------------------------- Retailer */
Route::prefix('retailer')->name('retailer.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'showRetailer'])->name('login');
        Route::post('login', [LoginController::class, 'loginRetailer'])->middleware('throttle:20,1')->name('login.attempt');
    });

    Route::middleware(['auth', 'role:retailer', 'active'])->group(function () {
        Route::post('logout', [LoginController::class, 'logout'])->name('logout');
        Route::get('password', [PasswordController::class, 'edit'])->name('password.edit');
        Route::put('password', [PasswordController::class, 'update'])->name('password.update');

        Route::middleware(['password.changed', 'retailer.maintenance'])->group(function () {
            Route::get('dashboard', [Retailer\DashboardController::class, 'index'])->name('dashboard');

            Route::get('companies', [Retailer\CatalogController::class, 'companies'])->name('companies');
            Route::get('categories', [Retailer\CatalogController::class, 'categories'])->name('categories');
            Route::get('offers', [Retailer\CatalogController::class, 'offers'])->name('offers');
            Route::get('products', [Retailer\CatalogController::class, 'index'])->name('products.index');
            Route::get('products/search', [Retailer\CatalogController::class, 'search'])->middleware('throttle:120,1')->name('products.search');
            Route::get('products/{product}', [Retailer\CatalogController::class, 'show'])->name('products.show');
            Route::get('quick-order', [Retailer\CatalogController::class, 'quickOrder'])->name('quick-order');

            Route::get('cart', [Retailer\CartController::class, 'index'])->name('cart.index');
            Route::get('cart/summary', [Retailer\CartController::class, 'summary'])->name('cart.summary');
            Route::post('cart/items', [Retailer\CartController::class, 'add'])->middleware('throttle:120,1')->name('cart.add');
            Route::patch('cart/items/{product}', [Retailer\CartController::class, 'update'])->middleware('throttle:120,1')->name('cart.update');
            Route::delete('cart/items/{product}', [Retailer\CartController::class, 'remove'])->name('cart.remove');
            Route::delete('cart', [Retailer\CartController::class, 'clear'])->name('cart.clear');
            Route::patch('cart/remarks', [Retailer\CartController::class, 'remarks'])->name('cart.remarks');

            Route::get('checkout', [Retailer\OrderController::class, 'review'])->name('checkout');
            Route::post('orders', [Retailer\OrderController::class, 'store'])->middleware('throttle:10,1')->name('orders.store');
            Route::get('orders', [Retailer\OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [Retailer\OrderController::class, 'show'])->name('orders.show');
            Route::get('orders/{order}/confirmation', [Retailer\OrderController::class, 'confirmation'])->name('orders.confirmation');
            Route::get('orders/{order}/pdf', [Retailer\OrderController::class, 'pdf'])->name('orders.pdf');
            Route::post('orders/{order}/reorder', [Retailer\OrderController::class, 'reorder'])->name('orders.reorder');
            Route::post('orders/{order}/respond', [Retailer\OrderController::class, 'respond'])->name('orders.respond');

            Route::get('profile', [Retailer\ProfileController::class, 'show'])->name('profile');
            Route::get('support', [Retailer\ProfileController::class, 'support'])->name('support');

            Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::get('notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
            Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        });
    });
});
