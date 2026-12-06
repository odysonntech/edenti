<?php

use App\Http\Controllers\AdminBugReportController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminLibraryController;
use App\Http\Controllers\AdminNewsController;
use App\Http\Controllers\AdminVerificationController;
use App\Http\Controllers\AdminWithdrawalController;
use App\Http\Controllers\ApinatorController;
use App\Http\Controllers\BugReportController;
use App\Http\Controllers\CopyrightClaimController;
use App\Http\Controllers\CreatorController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\HomeFeedController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayPalWebhookController;
use App\Http\Controllers\ProductCommentController;
use App\Http\Controllers\ProductUploadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PushNotificationController;
use App\Http\Controllers\SavedProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

// Cambio de Idioma (Español / Inglés)
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])
    ->whereIn('locale', ['es', 'en'])
    ->name('locale.switch');

// Buscador Global Multi-Entidad con Filtros y Scroll Infinito
Route::get('/search', [SearchController::class, 'index'])->name('search.index');

// Rutas Públicas de Marketplace
Route::get('/', [MarketplaceController::class, 'index'])->name('home');
Route::get('/api/home-feed', [HomeFeedController::class, 'feed'])->name('home.feed');
Route::post('/api/interactions', [HomeFeedController::class, 'recordInteraction'])
    ->middleware('throttle:60,1')
    ->name('interactions.record');
Route::get('/trends', [MarketplaceController::class, 'trends'])->name('marketplace.trends');
Route::get('/catalog', [MarketplaceController::class, 'catalog'])->name('marketplace.index');
Route::get('/catalog/{category}', [MarketplaceController::class, 'catalog'])->name('marketplace.category');
Route::get('/product/{product:slug}', [MarketplaceController::class, 'show'])->name('marketplace.show');

// Sección Pública de Noticias y Novedades
Route::get('/noticias', [NewsController::class, 'index'])->name('news.index');
Route::get('/noticias/{slug}', [NewsController::class, 'show'])->name('news.show');

// Reclamación de Derechos de Autor (Deshabilitado temporalmente)
// Route::post('/copyright-claims', [CopyrightClaimController::class, 'store'])
//     ->middleware('throttle:10,1')
//     ->name('copyright.store');

// Reporte de Errores y Bugs (Público o con sesión)
Route::post('/bug-reports', [BugReportController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('bug-reports.store');

// Service Worker dinámico de Firebase Cloud Messaging (Web Push)
Route::get('/firebase-messaging-sw.js', [PushNotificationController::class, 'serviceWorker'])->name('firebase.sw');

// Autenticación de canales privados y de presencia para Apinator WebSockets
Route::post('/apinator/auth', [ApinatorController::class, 'auth'])->name('apinator.auth');

// Páginas Legales y Centro de Ayuda
Route::get('/legal/terms', [LegalPageController::class, 'terms'])->name('legal.terms');
Route::get('/legal/privacy', [LegalPageController::class, 'privacy'])->name('legal.privacy');
Route::get('/legal/license', [LegalPageController::class, 'license'])->name('legal.license');
Route::get('/help', [LegalPageController::class, 'help'])->name('legal.help');

// Webhook Asíncrono de PayPal (Exento de CSRF)
Route::post('/paypal/webhook', [PayPalWebhookController::class, 'handle'])->name('paypal.webhook');

// Perfiles Públicos de Usuarios (Estilo @username y /user/username)
Route::get('/@{username}', [UserProfileController::class, 'show'])->name('user.profile');
Route::get('/user/{username}', [UserProfileController::class, 'show']);

// Rutas Protegidas por Autenticación
Route::middleware(['auth'])->group(function () {
    // Redirigir dashboard al marketplace
    Route::get('/dashboard', fn () => redirect()->route('home'))->name('dashboard');

    // Billetera / Créditos
    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::post('/wallet/deposit/simulate', [WalletController::class, 'simulateDeposit'])->name('wallet.deposit.simulate');
    Route::post('/wallet/paypal/capture', [WalletController::class, 'paypalCapture'])->name('wallet.paypal.capture');
    Route::post('/wallet/convert-earnings', [WalletController::class, 'convertEarnings'])->name('wallet.convert-earnings');

    // Compras, Descargas y Comprobantes de Licencia
    Route::post('/buy/{product}', [PurchaseController::class, 'buy'])->name('purchase.buy');
    Route::post('/buy/item/{item}', [PurchaseController::class, 'buyItem'])->name('purchase.buy-item');
    Route::get('/library', [PurchaseController::class, 'myLibrary'])->name('library.index');
    Route::get('/library/receipt/{purchase}', [PurchaseController::class, 'receipt'])->name('library.receipt');
    Route::get('/download/{product}', [PurchaseController::class, 'download'])->name('purchase.download');
    Route::get('/download/item/{item}', [PurchaseController::class, 'downloadItem'])->name('purchase.download-item');

    // Feed de Siguiendo (Deshabilitado temporalmente), Guardados, Me gusta y Comentarios en tiempo real
    // Route::get('/following', [MarketplaceController::class, 'following'])->name('marketplace.following');
    Route::get('/saved', [SavedProductController::class, 'index'])->name('saved.index');
    Route::post('/products/{product}/like', [LikeController::class, 'toggleProduct'])->name('products.like');
    Route::post('/items/{item}/like', [LikeController::class, 'toggleItem'])->name('items.like');
    Route::post('/products/{product}/save', [SavedProductController::class, 'toggle'])->name('products.save');
    Route::post('/items/{item}/save', [SavedProductController::class, 'toggleItem'])->name('items.save');
    Route::post('/products/{product}/comments', [ProductCommentController::class, 'store'])->name('products.comments.store');
    Route::delete('/comments/{comment}', [ProductCommentController::class, 'destroy'])->name('products.comments.destroy');

    // Registro de tokens Firebase Web Push (FCM)
    Route::post('/push/tokens', [PushNotificationController::class, 'store'])->name('push.tokens.store');
    Route::delete('/push/tokens', [PushNotificationController::class, 'destroy'])->name('push.tokens.destroy');

    // Sistema Dinámico de Notificaciones
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::get('/api/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');

    // Acciones de Perfil Social: Seguir (Deshabilitado temporalmente), Actualizar Perfil Completo, Solicitar Verificación
    // Route::post('/user/{user}/follow', [UserProfileController::class, 'toggleFollow'])->name('user.follow');
    Route::post('/profile/update-full', [UserProfileController::class, 'update'])->name('user.profile.update');
    Route::post('/profile/request-verification', [UserProfileController::class, 'requestVerification'])->name('user.verification.request');

    // Portal del Creador / Panel de Ventas (Separado pero integrado)
    Route::prefix('creator')->name('creator.')->group(function () {
        Route::get('/sales', [CreatorController::class, 'sales'])->name('sales');
        Route::get('/export/sales', [CreatorController::class, 'exportSales'])->name('export.sales');
        Route::post('/convert-earnings', [WalletController::class, 'convertEarnings'])->name('convert-earnings');
        Route::get('/withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::post('/withdrawals', [WithdrawalController::class, 'store'])->name('withdrawals.store');
        Route::post('/withdrawals/{withdrawal}/cancel', [WithdrawalController::class, 'cancel'])->name('withdrawals.cancel');
        Route::get('/libraries', [CreatorController::class, 'libraries'])->name('libraries');
        Route::post('/libraries/{product}/visibility', [CreatorController::class, 'toggleVisibility'])->name('libraries.visibility');
        // Reclamaciones y Apelaciones del Creador (Deshabilitado temporalmente)
        // Route::get('/claims', [CreatorController::class, 'claims'])->name('claims');
        // Route::post('/claims/{claim}/appeal', [CreatorController::class, 'submitAppeal'])->name('claims.appeal');
    });

    // Subida y Gestión de Librerías e Ítems por los Usuarios Creadores
    Route::get('/sell/upload', [ProductUploadController::class, 'create'])->name('products.create');
    Route::post('/sell/upload', [ProductUploadController::class, 'store'])->name('products.store');
    Route::get('/my-uploads', [ProductUploadController::class, 'myUploads'])->name('products.my-uploads');
    Route::get('/my-uploads/{product}/edit', [ProductUploadController::class, 'edit'])->name('products.edit');
    Route::put('/my-uploads/{product}', [ProductUploadController::class, 'update'])->name('products.update');
    Route::delete('/my-uploads/{product}', [ProductUploadController::class, 'destroy'])->name('products.destroy');
    Route::get('/my-uploads/{product}/items', [ProductUploadController::class, 'manageItems'])->name('products.items.manage');
    Route::post('/my-uploads/{product}/items', [ProductUploadController::class, 'storeItem'])->name('products.items.store');
    Route::put('/my-uploads/items/{item}', [ProductUploadController::class, 'updateItem'])->name('products.items.update');
    Route::delete('/my-uploads/items/{item}', [ProductUploadController::class, 'destroyItem'])->name('products.items.destroy');

    // Contra-notificaciones y Descarga Segura de Evidencia de Derechos de Autor (Deshabilitado temporalmente)
    // Route::post('/seller/copyright-claims/{claim}/counter', [CopyrightClaimController::class, 'submitCounterClaim'])->name('copyright.counter');
    // Route::get('/copyright-claims/{claim}/evidence/{type}', [CopyrightClaimController::class, 'evidence'])
    //     ->whereIn('type', ['claim', 'appeal'])
    //     ->name('copyright.evidence');

    // Descuentos Automáticos (Creador)
    Route::get('/seller/discounts', [DiscountController::class, 'sellerIndex'])->name('seller.discounts.index');
    Route::post('/seller/discounts', [DiscountController::class, 'sellerStore'])->name('seller.discounts.store');
    Route::post('/seller/discounts/{discount}/toggle', [DiscountController::class, 'sellerToggle'])->name('seller.discounts.toggle');
    Route::delete('/seller/discounts/{discount}', [DiscountController::class, 'sellerDestroy'])->name('seller.discounts.destroy');

    // Perfil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Panel de Administración y Moderación
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('/export/sales', [AdminController::class, 'exportSales'])->name('export.sales');
        Route::put('/settings/commission', [AdminController::class, 'updateCommission'])->name('settings.commission.update');
        Route::put('/settings/min-withdrawal', [AdminWithdrawalController::class, 'updateMinimum'])->name('settings.min-withdrawal.update');
        Route::post('/settings/realtime/toggle', [ApinatorController::class, 'toggleRealtime'])->name('settings.realtime.toggle');
        Route::get('/api/online-users', [ApinatorController::class, 'onlineUsers'])->name('api.online-users');

        // Retiros de Dinero de Creadores
        Route::get('/withdrawals', [AdminWithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::post('/withdrawals/{withdrawal}/approve', [AdminWithdrawalController::class, 'approve'])->name('withdrawals.approve');
        Route::post('/withdrawals/{withdrawal}/sync-paypal', [AdminWithdrawalController::class, 'syncPayoutStatus'])->name('withdrawals.sync-paypal');
        Route::post('/withdrawals/{withdrawal}/reject', [AdminWithdrawalController::class, 'reject'])->name('withdrawals.reject');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::get('/users/create', [AdminController::class, 'createUser'])->name('users.create');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::post('/users/{user}/block', [AdminController::class, 'toggleBlockUser'])->name('users.toggle-block');
        Route::post('/users/{user}/role', [AdminController::class, 'toggleUserRole'])->name('users.toggle-role');

        // Insignias de Verificación en Admin
        Route::get('/verifications', [AdminVerificationController::class, 'index'])->name('verifications.index');
        Route::get('/verifications/{verification}', [AdminVerificationController::class, 'show'])->name('verifications.show');
        Route::get('/verifications/{verification}/document', [AdminVerificationController::class, 'document'])->name('verifications.document');
        Route::post('/verifications/{verification}/approve', [AdminVerificationController::class, 'approve'])->name('verifications.approve');
        Route::post('/verifications/{verification}/reject', [AdminVerificationController::class, 'reject'])->name('verifications.reject');
        Route::post('/users/{user}/verify', [AdminVerificationController::class, 'grant'])->name('users.grant-verify');
        Route::post('/users/{user}/unverify', [AdminVerificationController::class, 'revoke'])->name('users.revoke-verify');

        // Módulo de Noticias (CRUD Completo)
        Route::resource('news', AdminNewsController::class)->except(['show']);
        Route::post('/news/{news}/toggle', [AdminNewsController::class, 'toggle'])->name('news.toggle');

        // Moderación Completa de Librerías e Ítems
        Route::get('/libraries', [AdminLibraryController::class, 'index'])->name('libraries.index');
        Route::get('/libraries/create', [AdminLibraryController::class, 'create'])->name('libraries.create');
        Route::post('/libraries', [AdminLibraryController::class, 'store'])->name('libraries.store');
        Route::get('/libraries/{product}', [AdminLibraryController::class, 'show'])->name('libraries.show');
        Route::post('/libraries/{product}/status', [AdminLibraryController::class, 'toggleStatus'])->name('libraries.status');
        Route::delete('/libraries/{product}', [AdminLibraryController::class, 'destroy'])->name('libraries.destroy');
        Route::post('/libraries/{product}/items', [AdminLibraryController::class, 'storeItem'])->name('libraries.items.store');
        Route::post('/items/{item}/status', [AdminLibraryController::class, 'toggleItemStatus'])->name('libraries.items.status');
        Route::delete('/items/{item}', [AdminLibraryController::class, 'destroyItem'])->name('libraries.items.destroy');

        // Módulo de Reclamaciones de Derechos de Autor (DMCA / Copyright - Deshabilitado temporalmente)
        // Route::get('/copyright-claims', [CopyrightClaimController::class, 'adminIndex'])->name('copyright.index');
        // Route::get('/copyright-claims/{claim}', [CopyrightClaimController::class, 'adminShow'])->name('copyright.show');
        // Route::post('/copyright-claims/{claim}/resolve', [CopyrightClaimController::class, 'adminResolve'])->name('copyright.resolve');

        // Módulo de Reportes de Errores y Fallos Técnicos
        Route::get('/bug-reports', [AdminBugReportController::class, 'index'])->name('bug-reports.index');
        Route::get('/bug-reports/{report}', [AdminBugReportController::class, 'show'])->name('bug-reports.show');
        Route::get('/bug-reports/{report}/screenshot', [AdminBugReportController::class, 'screenshot'])->name('bug-reports.screenshot');
        Route::put('/bug-reports/{report}', [AdminBugReportController::class, 'update'])->name('bug-reports.update');
        Route::delete('/bug-reports/{report}', [AdminBugReportController::class, 'destroy'])->name('bug-reports.destroy');

        // Compatibilidad previa de productos
        Route::get('/products', [AdminController::class, 'products'])->name('products');
        Route::post('/products/{product}/toggle', [AdminController::class, 'toggleProductStatus'])->name('products.toggle');

        // Gestión de Categorías y Subcategorías
        Route::get('/categories', [AdminController::class, 'categories'])->name('categories');
        Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminController::class, 'destroyCategory'])->name('categories.destroy');

        Route::post('/subcategories', [AdminController::class, 'storeSubcategory'])->name('subcategories.store');
        Route::put('/subcategories/{subcategory}', [AdminController::class, 'updateSubcategory'])->name('subcategories.update');
        Route::delete('/subcategories/{subcategory}', [AdminController::class, 'destroySubcategory'])->name('subcategories.destroy');

        // Descuentos Oficiales de Plataforma
        Route::get('/discounts', [DiscountController::class, 'adminIndex'])->name('discounts');
        Route::post('/discounts', [DiscountController::class, 'adminStore'])->name('discounts.store');
    });
});

require __DIR__.'/auth.php';
