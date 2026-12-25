<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminSupportController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\BestTimeController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BrandKitController;
use App\Http\Controllers\CaptionController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\StyleGuideController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

// ---------------------------------------------------------------------
// Feature 1: guests (register, login, forgot password, team invitations)
// ---------------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');

    Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{token}', [InvitationController::class, 'accept'])->name('invitations.accept');
});

// ---------------------------------------------------------------------
// Logged in, OTP not verified yet
// ---------------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/verify', [OtpController::class, 'show'])->name('otp.show');
    Route::post('/verify', [OtpController::class, 'verify'])->middleware('throttle:10,1')->name('otp.verify');
    Route::post('/verify/resend', [OtpController::class, 'resend'])->middleware('throttle:3,1')->name('otp.resend');
});

// ---------------------------------------------------------------------
// Logged in and verified
// ---------------------------------------------------------------------
Route::middleware(['auth', 'verified.account'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Feature 1: account management
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/account/password', [AccountController::class, 'password'])->name('account.password');
    Route::post('/account/deactivate', [AccountController::class, 'deactivate'])->name('account.deactivate');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');

    // Feature 7: notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'read'])->name('notifications.open');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Feature 3: public designer profile (any logged-in user)
    Route::get('/designers/{designer}', [PortfolioController::class, 'show'])->name('designers.show');

    // Feature 3: shop profile (sellers, or collaborators with "shop" permission)
    Route::middleware('permission:shop')->group(function () {
        Route::get('/shop', [ShopController::class, 'edit'])->name('shop.edit');
        Route::put('/shop', [ShopController::class, 'update'])->name('shop.update');
    });

    // Feature 3: designer portfolio
    Route::middleware('permission:portfolio')->group(function () {
        Route::get('/portfolio', [PortfolioController::class, 'edit'])->name('portfolio.edit');
        Route::put('/portfolio', [PortfolioController::class, 'update'])->name('portfolio.update');
        Route::post('/portfolio/items', [PortfolioController::class, 'storeItem'])->name('portfolio.items.store');
        Route::delete('/portfolio/items/{item}', [PortfolioController::class, 'destroyItem'])->name('portfolio.items.destroy');
    });

    // Feature 4: team, collaborators and audit log (seller only)
    Route::middleware('permission:team')->group(function () {
        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::post('/team', [TeamController::class, 'invite'])->name('team.invite');
        Route::put('/team/{member}', [TeamController::class, 'update'])->name('team.update');
        Route::delete('/team/{member}', [TeamController::class, 'destroy'])->name('team.destroy');
        Route::get('/team/audit-log', [TeamController::class, 'auditLog'])->name('team.audit');
    });

    // Feature 5 + 6: plans, credits, checkout and invoices (seller only)
    Route::middleware('permission:billing')->group(function () {
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/plans/{plan}', [BillingController::class, 'subscribe'])->name('billing.subscribe');
        Route::post('/billing/credits', [BillingController::class, 'buyCredits'])->name('billing.credits');
        Route::get('/billing/transactions', [BillingController::class, 'transactions'])->name('billing.transactions');

        Route::get('/checkout/{payment}', [CheckoutController::class, 'show'])->name('checkout.show');
        Route::post('/checkout/{payment}', [CheckoutController::class, 'start'])->name('checkout.start');
        Route::get('/checkout/{payment}/verify', [CheckoutController::class, 'verifyForm'])->name('checkout.verify');
        Route::post('/checkout/{payment}/verify', [CheckoutController::class, 'verify'])->middleware('throttle:10,1')->name('checkout.confirm');
        Route::post('/checkout/{payment}/cancel', [CheckoutController::class, 'cancel'])->name('checkout.cancel');

        Route::get('/invoices/{payment}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoices/{payment}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    });

    // Feature 8: brand identity kits
    Route::middleware('permission:brand_kit')->group(function () {
        Route::get('/brand-kits', [BrandKitController::class, 'index'])->name('brand-kits.index');
        Route::get('/brand-kits/create', [BrandKitController::class, 'create'])->name('brand-kits.create');
        Route::post('/brand-kits', [BrandKitController::class, 'store'])->middleware('throttle:20,1')->name('brand-kits.store');
        Route::get('/brand-kits/{kit}', [BrandKitController::class, 'show'])->name('brand-kits.show');
        Route::get('/brand-kits/{kit}/edit', [BrandKitController::class, 'edit'])->name('brand-kits.edit');
        Route::put('/brand-kits/{kit}', [BrandKitController::class, 'update'])->name('brand-kits.update');
        Route::delete('/brand-kits/{kit}', [BrandKitController::class, 'destroy'])->name('brand-kits.destroy');
        Route::post('/brand-kits/{kit}/regenerate', [BrandKitController::class, 'regenerate'])->middleware('throttle:30,1')->name('brand-kits.regenerate');
        Route::post('/brand-kits/{kit}/activate', [BrandKitController::class, 'activate'])->name('brand-kits.activate');
    });

    // Feature 9: brand style guide
    Route::middleware('permission:style_guide')->group(function () {
        Route::get('/style-guides', [StyleGuideController::class, 'index'])->name('style-guides.index');
        Route::post('/brand-kits/{kit}/style-guide', [StyleGuideController::class, 'generate'])->middleware('throttle:20,1')->name('style-guides.generate');
        Route::get('/brand-kits/{kit}/style-guide', [StyleGuideController::class, 'show'])->name('style-guides.show');
        Route::put('/brand-kits/{kit}/style-guide', [StyleGuideController::class, 'update'])->name('style-guides.update');
        Route::get('/brand-kits/{kit}/style-guide/pdf', [StyleGuideController::class, 'pdf'])->name('style-guides.pdf');
    });

    // Feature 10: content manager
    Route::middleware('permission:content')->group(function () {
        Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
        Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
        Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
        Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
        Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
        Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
        Route::post('/posts/{post}/publish', [PostController::class, 'publish'])->name('posts.publish');
        Route::post('/captions', [CaptionController::class, 'generate'])->middleware('throttle:30,1')->name('captions.generate');
    });

    // Feature 11: hashtag and SEO generator
    Route::middleware('permission:seo')->group(function () {
        Route::get('/seo', [SeoController::class, 'index'])->name('seo.index');
        Route::post('/seo/generate', [SeoController::class, 'generate'])->middleware('throttle:30,1')->name('seo.generate');
        Route::post('/seo/templates', [SeoController::class, 'store'])->name('seo.templates.store');
        Route::put('/seo/templates/{template}', [SeoController::class, 'update'])->name('seo.templates.update');
        Route::delete('/seo/templates/{template}', [SeoController::class, 'destroy'])->name('seo.templates.destroy');
    });

    // Feature 12: banner and template editor
    Route::middleware('permission:banners')->group(function () {
        Route::get('/banners', [BannerController::class, 'index'])->name('banners.index');
        Route::get('/banners/create', [BannerController::class, 'create'])->name('banners.create');
        Route::post('/banners', [BannerController::class, 'store'])->name('banners.store');
        Route::get('/banners/{banner}/edit', [BannerController::class, 'edit'])->name('banners.edit');
        Route::put('/banners/{banner}', [BannerController::class, 'update'])->name('banners.update');
        Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');
    });

    // Feature 13 & 21: product catalog, CSV bulk import and AI product description writer
    Route::middleware('permission:products')->group(function () {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/import', [ProductController::class, 'importForm'])->name('products.import');
        Route::get('/products/import/sample', [ProductController::class, 'sampleCsv'])->name('products.import.sample');
        Route::post('/products/import', [ProductController::class, 'importCsv'])->name('products.import.store');
        Route::post('/products/ai-description', [ProductController::class, 'generateDescription'])->middleware('throttle:30,1')->name('products.ai-description');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    });

    // Feature 18 & 20: orders, customers and coupon discount codes
    Route::middleware('permission:orders')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::put('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('/orders/{order}/invoice/pdf', [OrderController::class, 'invoicePdf'])->name('orders.invoice.pdf');
        Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
        Route::get('/coupons/create', [CouponController::class, 'create'])->name('coupons.create');
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::post('/coupons/validate', [CouponController::class, 'validateCode'])->name('coupons.validate');
        Route::get('/coupons/{coupon}/edit', [CouponController::class, 'edit'])->name('coupons.edit');
        Route::put('/coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
    });

    // Feature 15 & 22: seller analytics, comment sentiment, competitor tracking and best-time recommender
    Route::middleware('permission:analytics')->group(function () {
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::post('/analytics/sentiment/sync', [AnalyticsController::class, 'syncSentiment'])->name('analytics.sentiment.sync');
        Route::post('/analytics/sentiment/comment', [AnalyticsController::class, 'analyzeComment'])->name('analytics.sentiment.comment');
        Route::post('/analytics/competitors', [AnalyticsController::class, 'storeCompetitor'])->name('analytics.competitors.store');
        Route::put('/analytics/competitors/{competitor}', [AnalyticsController::class, 'updateCompetitor'])->name('analytics.competitors.update');
        Route::delete('/analytics/competitors/{competitor}', [AnalyticsController::class, 'destroyCompetitor'])->name('analytics.competitors.destroy');

        Route::get('/best-times', [BestTimeController::class, 'index'])->name('best-times.index');
        Route::post('/best-times/sync', [BestTimeController::class, 'sync'])->name('best-times.sync');
    });

    // Feature 14: designer marketplace (directory, jobs, deliveries, approvals & revisions)
    Route::middleware('permission:marketplace')->prefix('marketplace')->name('marketplace.')->group(function () {
        Route::get('/designers', [MarketplaceController::class, 'designers'])->name('designers');
        Route::get('/jobs', [MarketplaceController::class, 'jobs'])->name('jobs.index');
        Route::get('/jobs/create', [MarketplaceController::class, 'createJob'])->name('jobs.create');
        Route::post('/jobs', [MarketplaceController::class, 'storeJob'])->name('jobs.store');
        Route::post('/jobs/{job}/accept', [MarketplaceController::class, 'acceptJob'])->name('jobs.accept');
        Route::post('/jobs/{job}/deliver', [MarketplaceController::class, 'deliverJob'])->name('jobs.deliver');
        Route::post('/jobs/{job}/approve', [MarketplaceController::class, 'approveJob'])->name('jobs.approve');
        Route::post('/jobs/{job}/revision', [MarketplaceController::class, 'requestRevision'])->name('jobs.revision');
        Route::post('/jobs/{job}/cancel', [MarketplaceController::class, 'cancelJob'])->name('jobs.cancel');
        Route::post('/jobs/{job}/review', [MarketplaceController::class, 'storeReview'])->name('jobs.review');
        Route::post('/jobs/{job}/disputes', [MarketplaceController::class, 'openDispute'])->name('jobs.disputes');
    });

    // Feature 14 & 17: job detail & chat (accessible to job participants and admins resolving disputes)
    Route::get('/marketplace/jobs/{job}', [MarketplaceController::class, 'showJob'])->name('marketplace.jobs.show');
    Route::post('/marketplace/jobs/{job}/messages', [MarketplaceController::class, 'sendMessage'])->name('marketplace.jobs.messages');

    // Feature 16: support tickets and FAQ (any verified user)
    Route::get('/support', [SupportController::class, 'index'])->name('support.index');
    Route::post('/support/tickets', [SupportController::class, 'storeTicket'])->name('support.tickets.store');
    Route::get('/support/tickets/{ticket}', [SupportController::class, 'showTicket'])->name('support.tickets.show');
    Route::post('/support/tickets/{ticket}/replies', [SupportController::class, 'replyTicket'])->name('support.tickets.reply');
    Route::post('/support/tickets/{ticket}/rate', [SupportController::class, 'rateTicket'])->name('support.tickets.rate');

    // Feature 2, 16 & 17: admin only
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('admin.users');
        Route::put('/users/{user}/role', [AdminController::class, 'updateRole'])->name('admin.users.role');
        Route::post('/users/{user}/suspend', [AdminController::class, 'suspend'])->name('admin.users.suspend');
        Route::post('/users/{user}/unsuspend', [AdminController::class, 'unsuspend'])->name('admin.users.unsuspend');
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('admin.users.destroy');
        Route::get('/roles', [AdminController::class, 'roles'])->name('admin.roles');

        Route::get('/analytics', [AdminController::class, 'analytics'])->name('admin.analytics');
        Route::get('/plans', [AdminController::class, 'plans'])->name('admin.plans');
        Route::put('/plans/{plan}', [AdminController::class, 'updatePlan'])->name('admin.plans.update');
        Route::get('/disputes', [AdminController::class, 'disputes'])->name('admin.disputes');
        Route::put('/disputes/{dispute}', [AdminController::class, 'resolveDispute'])->name('admin.disputes.resolve');

        Route::get('/tickets', [AdminSupportController::class, 'tickets'])->name('admin.tickets');
        Route::put('/tickets/{ticket}/status', [AdminSupportController::class, 'updateStatus'])->name('admin.tickets.status');
        Route::get('/faqs', [AdminSupportController::class, 'faqs'])->name('admin.faqs');
        Route::post('/faqs', [AdminSupportController::class, 'storeFaq'])->name('admin.faqs.store');
        Route::put('/faqs/{faq}', [AdminSupportController::class, 'updateFaq'])->name('admin.faqs.update');
        Route::delete('/faqs/{faq}', [AdminSupportController::class, 'destroyFaq'])->name('admin.faqs.destroy');
    });
});
