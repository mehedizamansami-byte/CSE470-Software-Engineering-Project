# BrandBondhu

AI-powered branding and marketing platform for small businesses and Facebook sellers in Bangladesh.
CSE470 Software Engineering project, built with **Laravel 13 (PHP) using the MVC architecture**.

**New to the project? Read the setup guide: [docs/How-to-Run-BrandBondhu-on-Localhost.pdf](docs/How-to-Run-BrandBondhu-on-Localhost.pdf)**
**Testing & viva walkthrough for all 22 features: [docs/Feature-Walkthrough-and-Verification-Guide.md](docs/Feature-Walkthrough-and-Verification-Guide.md)**

## Features implemented (1 to 22)

| # | Feature | What works |
| --- | --- | --- |
| 1 | Authentication and account management | Register with email OTP, login (web session) and JWT login for the API (`POST /api/login`, `GET /api/me`), forgot/reset password with a 6-digit code, change password, deactivate (log in again to reactivate) and delete account |
| 2 | Role-based access control | Seller, Collaborator, Designer and Admin roles. `role:` and `permission:` middleware on every route, `@can()` in views, admin users page with role changes and a permission matrix |
| 3 | Profile management | Shop setup for sellers (with logo upload) and portfolio setup for designers (skills, prices, work items, public profile page with reviews) |
| 4 | Team and collaborators | Sellers invite staff by link, choose per-feature permissions across all workspace modules, edit and remove them. Audit log of every workspace action with filters |
| 5 | Subscriptions and AI credits | Free, Basic, Premium and Enterprise plans, plan and kit limits, credits meter in the sidebar, credit ledger, low-credit and out-of-credit warnings |
| 6 | Payments | Simulated bKash, Nagad and card checkout with OTP and PIN (Luhn check for cards, masked numbers only), transaction history, printable invoice and PDF download |
| 7 | Notifications | In-app notification center, bell that polls every 20 seconds with pop-up toasts, mark one or all as read |
| 8 | Brand identity kit generator | AI brand kit (logo, palette, fonts, tagline, voice, mission), regenerate any single asset, set the active kit, edit and delete |
| 9 | Brand style guide | Auto-generated guide from a kit, four layout presets, customisable rules and sections, PDF export |
| 10 | Content manager | AI captions and hashtags (English and Bangla), product catalog auto-pull, create/edit/delete posts, scheduling, reminders (bell polling and `php artisan posts:remind` every minute) |
| 11 | Hashtag and SEO generator | Generates hashtags, SEO title, meta description, and SEO keywords (English and Bangla) using AI credits; save, edit, search and delete reusable hashtag templates |
| 12 | Banner and template editor | Browse 6 ready-made banner presets across Facebook/Instagram/Story/Festival sizes, create custom banners (pulling active brand kit colours), live visual preview, PNG export, edit and delete |
| 13 | Product catalog | Product CRUD, categories, image uploads, auto-pull of product data into Content Manager caption prompts, downloadable sample CSV and bulk CSV upload |
| 14 | Designer marketplace | Browse and filter designers, view portfolios with ratings/reviews, post jobs (open or direct), accept, submit deliverables, approve or request revisions, job chat, verified reviews, and disputes |
| 15 | Analytics dashboard | Seller sales/order/product/credit stats with date filters, simulated social comment sync with EN/BN sentiment analysis, and competitor tracking |
| 16 | Support and FAQ | Support tickets with threaded responses, status changes and customer satisfaction ratings; searchable FAQ center, Admin FAQ manager, and admin ticket stats |
| 17 | Admin panel | User suspend, unsuspend and delete (blocking web sessions, login, and JWT API), marketplace dispute resolution, platform-wide analytics, and subscription pricing-tier editing |
| 18 | Order and customer management | Create orders from catalog products with automatic stock updates, customer directory & history, 6-stage status tracking (`Pending` to `Cancelled`), printable & PDF order invoices, and *"Confirm via Messenger/WhatsApp"* message templates |
| 19 | Bangla language support | English/Bangla toggle in the top bar and Account settings saved to `users.locale`, Bangla UI labels on main pages, and Bangla AI captions, hashtags, SEO text and product descriptions |
| 20 | Coupon and discount codes | Percentage or fixed-amount codes with expiry date, minimum order value and usage limit; live and server-side order validation; usage tracking and revenue per code |
| 21 | AI product description writer | Generate product title, description, and highlights from keywords or a product photo with tone and EN/BN language options; edit, regenerate, and save directly into the product using AI credits |
| 22 | Best-time-to-post recommender | Analyzes past post engagement by day and hour, renders a 7×24 heatmap, recommends the top three posting times, and provides a *"Use this time"* button that pre-fills the Content Manager schedule field |

AI features use `app/Services/Ai/AiService.php`. With `AI_DRIVER=local` (default) a built-in offline generator (`LocalAiEngine`) is used, so the app works with no internet or API key. With `AI_DRIVER=http` it calls the FastAPI AI service at `AI_SERVICE_URL` and falls back to the local generator if that service is down.

## MVC structure

| Layer | Location | Contents |
| --- | --- | --- |
| Model | `app/Models` | `User`, `Shop`, `DesignerProfile`, `PortfolioItem`, `TeamMember`, `AuditLog`, `Plan`, `Subscription`, `CreditTransaction`, `Payment`, `BrandKit`, `StyleGuide`, `Post`, `HashtagTemplate`, `BannerTemplate`, `Product`, `Customer`, `Coupon`, `Order`, `OrderItem`, `SocialComment`, `Competitor`, `PostEngagement`, `MarketplaceJob`, `JobDelivery`, `JobMessage`, `DesignerReview`, `Dispute`, `SupportTicket`, `TicketReply`, `Faq` |
| View | `resources/views` | Blade pages for auth, dashboard, account, profiles, team, billing, brand kits, style guides, posts, SEO, banners, products, orders, customers, coupons, analytics, best times, marketplace, support, notifications, admin, and PDF templates |
| Controller | `app/Http/Controllers` | One controller per feature (`BrandKitController`, `SeoController`, `BannerController`, `ProductController`, `OrderController`, `CustomerController`, `CouponController`, `AnalyticsController`, `BestTimeController`, `MarketplaceController`, `SupportController`, `AdminSupportController`, `AdminController`, `LocaleController`, etc.), plus `Api/AuthController` for JWT |
| Services | `app/Services` | `AiService` + `LocalAiEngine`, `CreditService`, `SubscriptionService`, `PaymentService`, `CouponService`, `OrderService`, `AnalyticsService`, `OtpService`, `JwtService`, `PdfService`, `PostReminderService`, `AuditLogger` |
| Middleware | `app/Http/Middleware` | `RoleMiddleware`, `PermissionMiddleware`, `EnsureAccountVerified`, `JwtAuthenticate`, `SetLocale` |
| Localization | `lang/en`, `lang/bn` | English and Bangla UI translation files (`ui.php`) |
| Routes | `routes/web.php`, `routes/api.php` | Grouped by feature and protected by role/permission middleware |
| Database | `database/migrations`, `database/seeders` | All tables, seeded plans & banner presets, and idempotent demo data for all 22 features |

Request flow: Browser -> Route -> Middleware (locale, auth, role, permission) -> Controller -> Service / Model (MySQL) -> Blade View -> HTML response.

## Run locally (short version)

Requirements: **PHP 8.4+** and Composer (Laravel Herd or php.new), and MySQL (XAMPP) or SQLite.
XAMPP's own PHP 8.2 is too old for Laravel 13, so use XAMPP only for MySQL.

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
# start MySQL in XAMPP, then (type "yes" if it offers to create the database):
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000 (redirects to the login page).

- Email is written to `storage/logs/laravel.log`. With `SHOW_DEMO_CODES=true` (default) OTP codes are also shown on screen.
- Optional: `php artisan schedule:work` sends post reminders on time in the background.
- Tests: `php artisan test` (51 feature & unit tests).

## Demo accounts (password: `password123`)

| Role | Email |
| --- | --- |
| Seller | seller@brandbondhu.test |
| Collaborator | collaborator@brandbondhu.test |
| Designer | designer@brandbondhu.test |
| Admin | admin@brandbondhu.test |

The seed populates all 22 features: shop profile, paid Basic plan, active brand kit & style guide, scheduled/draft/published posts, saved EN/BN hashtag templates, custom + preset banners, 5 catalog products, customers, active coupons (`EID15`, `WELCOME100`), orders, synced sentiment comments, competitors, engagement heatmap data, designer portfolio & marketplace jobs (approved with 5-star review + open dispute), published FAQs, support tickets, and notifications.
