<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LupaPasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DaftarArtist;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Katalog;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderProgressController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\Admin\ApplicationController as AdminApplicationController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;

use App\Http\Controllers\Artist\CommissionMenuController as ArtistCommissionMenuController;
use App\Http\Controllers\Artist\OrderController as ArtistOrderController;
use App\Http\Controllers\Artist\PayoutController as ArtistPayoutController;
use App\Http\Controllers\Artist\PortfolioController as ArtistPortfolioController;
use App\Http\Controllers\Artist\TrackerController as ArtistTrackerController;

use App\Http\Controllers\User\CompletedArtworkController as UserCompletedArtworkController;
use App\Http\Controllers\User\InvoiceController as UserInvoiceController;
use App\Http\Controllers\User\OrderController as UserOrderController;
use App\Http\Controllers\User\ReportController as UserReportController;

use Illuminate\Support\Facades\Route;

Route::group(['middleware' => 'guest'], function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.post');
    Route::get('/register', [RegisterController::class, 'index'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.post');
    Route::get('/lupa-password', [LupaPasswordController::class, 'index'])->name('lupa-password');
    Route::post('/lupa-password/send-code', [LupaPasswordController::class, 'sendCode'])->middleware('throttle:5,1')->name('lupa-password.send-code');
    Route::post('/lupa-password/verify-code', [LupaPasswordController::class, 'verifyCode'])->middleware('throttle:10,1')->name('lupa-password.verify-code');
    Route::post('/lupa-password/reset', [LupaPasswordController::class, 'resetPassword'])->middleware('throttle:5,1')->name('lupa-password.reset');
});

Route::group(['middleware' => ['auth', 'not_blocked']], function () {
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::get('/profile/katalog', [ProfileController::class, 'katalog'])->name('profile.katalog');
    Route::get('/profile/portofolio', [ProfileController::class, 'portofolio'])->name('profile.portofolio');
    Route::get('/profile/setting', [ProfileController::class, 'settings'])->name('profile.setting');
    Route::put('/profile/setting/updateProfile', [ProfileController::class, 'updateProfile'])->name('setting.updateProfile');
    Route::patch('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::patch('/profile/banner', [ProfileController::class, 'updateBanner'])->name('profile.banner.update');
    Route::put('/profile/setting/updatePassword', [ProfileController::class, 'updatePassword'])->name('setting.updatePassword');
    Route::put('/profile/setting/updateArtistProfile', [ProfileController::class, 'updateArtistProfile'])->name('setting.updateArtistProfile');
    
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/register/artist', [DaftarArtist::class, 'index'])->name('register.artist');
    Route::post('/register/artist', [DaftarArtist::class, 'store'])->name('register.artist.post');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->whereNumber('notification')->name('notifications.read');
    Route::post('/notifications/{notification}/open', [NotificationController::class, 'open'])->whereNumber('notification')->name('notifications.open');
    Route::get('/orders/{order}/references/{reference}', [UserOrderController::class, 'showReference'])->whereNumber(['order', 'reference'])->name('orders.references.show');
    Route::get('/orders/{order}/tracks/{track}/preview', [OrderProgressController::class, 'showTrackPreview'])->whereNumber(['order', 'track'])->name('orders.tracks.preview');
    Route::post('/orders/{order}/chats', [OrderProgressController::class, 'storeChat'])->whereNumber('order')->name('orders.chats.store');
    Route::get('/orders/{order}/chats/{chat}/attachment', [OrderProgressController::class, 'showChatAttachment'])->whereNumber(['order', 'chat'])->name('orders.chats.attachment');
    Route::get('/orders/{order}/refund-proof', [AdminOrderController::class, 'showRefundProof'])->whereNumber('order')->name('orders.refundProof');
    Route::get('/payouts/{payout}/proof', [AdminPayoutController::class, 'showProof'])->whereNumber('payout')->name('payouts.proof');
    Route::get('/reports/{report}/evidence', [AdminReportController::class, 'showEvidence'])->whereNumber('report')->name('reports.evidence');

    Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => 'admin'], function () {
        Route::get('/payouts', [AdminPayoutController::class, 'index'])->name('payouts.index');
        Route::post('/payouts/{payout}/process', [AdminPayoutController::class, 'process'])->whereNumber('payout')->name('payouts.process');
        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/export', [AdminPaymentController::class, 'export'])->name('payments.export');
        Route::post('/payments/{payment}/approve', [AdminPaymentController::class, 'approve'])->whereNumber('payment')->name('payments.approve');
        Route::post('/payments/{payment}/reject', [AdminPaymentController::class, 'reject'])->whereNumber('payment')->name('payments.reject');
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');
        Route::post('/orders/{order}/refund', [AdminOrderController::class, 'refund'])->whereNumber('order')->name('orders.refund');
        Route::get('/applications', [AdminApplicationController::class, 'index'])->name('applications.index');
        Route::post('/applications/{user}/verify', [AdminApplicationController::class, 'verify'])->whereNumber('user')->name('applications.verify');
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::post('/reports/{report}/handle', [AdminReportController::class, 'handle'])->whereNumber('report')->name('reports.handle');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->whereNumber('user')->name('users.update');
        Route::post('/users/{user}/block', [AdminUserController::class, 'block'])->whereNumber('user')->name('users.block');
        Route::post('/users/{user}/unblock', [AdminUserController::class, 'unblock'])->whereNumber('user')->name('users.unblock');
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->whereNumber('category')->name('categories.destroy');
    });

    Route::group(['prefix' => 'artist', 'as' => 'artist.', 'middleware' => 'artist'], function () {
        Route::get('/orders', [ArtistOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [ArtistOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::post('/orders/{order}/accept', [ArtistOrderController::class, 'accept'])->whereNumber('order')->name('orders.accept');
        Route::post('/orders/{order}/reject', [ArtistOrderController::class, 'reject'])->whereNumber('order')->name('orders.reject');
        Route::get('/tracker', [ArtistTrackerController::class, 'index'])->name('tracker.index');
        Route::post('/tracker/{order}/tracks/{track}/upload', [ArtistTrackerController::class, 'uploadDraft'])->whereNumber(['order', 'track'])->name('tracker.upload');
        Route::post('/tracker/{order}/dynamic-invoices', [ArtistTrackerController::class, 'storeDynamicInvoice'])->whereNumber('order')->name('tracker.dynamicInvoices.store');
        Route::post('/tracker/{order}/dynamic-invoices/{invoice}/cancel', [ArtistTrackerController::class, 'cancelDynamicInvoice'])->whereNumber(['order', 'invoice'])->name('tracker.dynamicInvoices.cancel');
        Route::get('/payouts', [ArtistPayoutController::class, 'index'])->name('payouts.index');
        Route::get('/menus', [ArtistCommissionMenuController::class, 'index'])->name('menus.index');
        Route::get('/menus/form_create_menu', [ArtistCommissionMenuController::class, 'create_menu'])->name('menus.form_create_menu');
        Route::post('/menus', [ArtistCommissionMenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{menu}/edit', [ArtistCommissionMenuController::class, 'edit'])->whereNumber('menu')->name('menus.edit');
        Route::put('/menus/{menu}', [ArtistCommissionMenuController::class, 'update'])->whereNumber('menu')->name('menus.update');
        Route::patch('/menus/{menu}/toggle', [ArtistCommissionMenuController::class, 'toggle'])->whereNumber('menu')->name('menus.toggle');
        Route::delete('/menus/{menu}', [ArtistCommissionMenuController::class, 'destroy'])->whereNumber('menu')->name('menus.destroy');
        Route::post('/menus/{menu}/addons', [ArtistCommissionMenuController::class, 'storeAddon'])->whereNumber('menu')->name('menus.addons.store');
        Route::put('/menus/{menu}/addons/{addon}', [ArtistCommissionMenuController::class, 'updateAddon'])->whereNumber(['menu', 'addon'])->name('menus.addons.update');
        Route::delete('/menus/{menu}/addons/{addon}', [ArtistCommissionMenuController::class, 'destroyAddon'])->whereNumber(['menu', 'addon'])->name('menus.addons.destroy');
        Route::delete('/menus/{menu}/samples/{sample}', [ArtistCommissionMenuController::class, 'destroySample'])->whereNumber(['menu', 'sample'])->name('menus.samples.destroy');
        Route::get('/portfolios', [ArtistPortfolioController::class, 'index'])->name('portfolios.index');
        Route::post('/portfolios/store', [ArtistPortfolioController::class, 'storePortfolio'])->name('portfolios.store');
        Route::get('/portfolios/form_create_portofolio', [ArtistPortfolioController::class, 'create'])->name('portfolios.form_create_portofolio');
        Route::delete('/portfolios/{portfolio}', [ArtistPortfolioController::class, 'destroy'])->whereNumber('portfolio')->name('portfolios.destroy');
        Route::put('/portfolios/{portfolio}', [ArtistPortfolioController::class, 'update'])->whereNumber('portfolio')->name('portfolios.update');
    });

    Route::group(['prefix' => 'user', 'as' => 'user.', 'middleware' => 'user'], function () {
        Route::get('/orders', [UserOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create/{menu}', [UserOrderController::class, 'create'])->whereNumber('menu')->name('orders.create');
        Route::post('/orders', [UserOrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}', [UserOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::post('/orders/{order}/cancel', [UserOrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');
        Route::post('/orders/{order}/refund-account', [UserOrderController::class, 'storeRefundAccount'])->whereNumber('order')->name('orders.refundAccount.store');
        Route::post('/orders/{order}/tracks/{track}/approve', [UserOrderController::class, 'approveTrack'])->whereNumber(['order', 'track'])->name('orders.tracks.approve');
        Route::post('/orders/{order}/tracks/{track}/revision', [UserOrderController::class, 'requestRevision'])->whereNumber(['order', 'track'])->name('orders.tracks.revision');
        Route::post('/orders/{order}/dynamic-invoices/{invoice}/approve', [UserOrderController::class, 'approveDynamicInvoice'])->whereNumber(['order', 'invoice'])->name('orders.dynamicInvoices.approve');
        Route::post('/orders/{order}/dynamic-invoices/{invoice}/reject', [UserOrderController::class, 'rejectDynamicInvoice'])->whereNumber(['order', 'invoice'])->name('orders.dynamicInvoices.reject');
        Route::get('/invoices', [UserInvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/invoices/{invoice}/pay', [UserInvoiceController::class, 'pay'])->whereNumber('invoice')->name('invoices.pay');
        Route::post('/invoices/{invoice}/sync-status', [UserInvoiceController::class, 'syncStatus'])->whereNumber('invoice')->name('invoices.sync');
        Route::get('/invoices/{invoice}/receipt', [UserInvoiceController::class, 'receipt'])->whereNumber('invoice')->name('invoices.receipt');
        Route::post('/invoices/{invoice}/reissue', [UserInvoiceController::class, 'reissueFinal'])->whereNumber('invoice')->name('invoices.reissue');
        Route::get('/completed', [UserCompletedArtworkController::class, 'index'])->name('completed.index');
        Route::get('/completed/{order}/preview', [UserCompletedArtworkController::class, 'previewFinal'])->whereNumber('order')->name('completed.preview');
        Route::get('/completed/{order}/download', [UserCompletedArtworkController::class, 'downloadFinal'])->whereNumber('order')->name('completed.download');
        Route::post('/completed/{order}/review', [UserCompletedArtworkController::class, 'storeReview'])->whereNumber('order')->name('completed.review');
        Route::get('/reports', [UserReportController::class, 'index'])->name('reports.index');
        Route::post('/reports', [UserReportController::class, 'store'])->name('reports.store');
    });
});

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [Katalog::class, 'index'])->name('katalog');
Route::get('/katalog/{id}', [Katalog::class, 'detail'])->whereNumber('id')->name('katalog.detail');
Route::get('/profile/{user}', [ProfileController::class, 'index'])->whereNumber('user')->name('profile.user');
Route::get('/profile/{user}/katalog', [ProfileController::class, 'katalog'])->whereNumber('user')->name('profile.user.katalog');
Route::get('/profile/{user}/portofolio', [ProfileController::class, 'portofolio'])->whereNumber('user')->name('profile.user.portofolio');
Route::get('/storage/commission-samples/{artistId}/{filename}', [ArtistCommissionMenuController::class, 'showSample'])->whereNumber('artistId')->where('filename', '[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp|JPG|JPEG|PNG|WEBP)')->name('commission-samples.show');
Route::get('/storage/portfolios/{artistId}/{filename}', [ArtistPortfolioController::class, 'showImage'])->whereNumber('artistId')->where('filename', '[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp|JPG|JPEG|PNG|WEBP)')->name('portfolios.image.show');
Route::get('/storage/profiles/{folder}/{filename}', [ProfileController::class, 'showMedia'])->whereIn('folder', ['avatars', 'banner'])->where('filename', '[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp|JPG|JPEG|PNG|WEBP)')->name('profiles.media.show');

Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])->name('webhooks.midtrans');
