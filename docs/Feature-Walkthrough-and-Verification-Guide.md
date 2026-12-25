# BrandBondhu — Complete 22-Feature Walkthrough & Verification Guide

This guide walks through **all 22 features** of **BrandBondhu** (Laravel 13 MVC) step by step for demos, viva evaluations, and QA verification, and documents every automated, static, database, and live browser test performed to verify the project.

---

## 1. Quick Start & Demo Accounts

### Run Locally
```bash
composer install
cp .env.example .env          # Windows PowerShell: copy .env.example .env
php artisan key:generate
php artisan migrate --seed    # Start MySQL (XAMPP), or set DB_CONNECTION=sqlite in .env
php artisan serve
```

Open `http://127.0.0.1:8000` (redirects to `/login`).

### Seeded Demo Accounts (Password: `password123`)

| Role | Email | Default Capabilities |
| --- | --- | --- |
| **Seller** | `seller@brandbondhu.test` | Full shop workspace (Rongdhonu Fashion House): branding, SEO, banners, catalog, orders, customers, coupons, analytics, best times, marketplace, team, billing, support |
| **Collaborator** | `collaborator@brandbondhu.test` | Staff member with seller-granted permissions (`brand_kit`, `style_guide`, `content`, `seo`, `banners`, `products`, `orders`) |
| **Designer** | `designer@brandbondhu.test` | Freelancer portfolio + Marketplace job board, deliveries, chat, reviews, disputes, support |
| **Admin** | `admin@brandbondhu.test` | Platform analytics, user management (roles/suspend/unsuspend/delete), RBAC matrix, plan pricing tiers, dispute resolution, support tickets, FAQ manager |

---

## 2. Step-by-Step Walkthrough of All 22 Features

### Core Platform & Access (Features 1–7)

| # | Feature | Role & URL | Walkthrough Steps | Expected Result |
| --- | --- | --- | --- | --- |
| **1** | **Authentication & account management** | Guest / Any (`/register`, `/login`, `/forgot-password`, `/account`, `/api/login`) | Register a new account and verify the 6-digit demo OTP shown on screen (also logged to `storage/logs/laravel.log`). Test Forgot/Reset password, Change password, Deactivate (re-login reactivates), and Delete account. Test API JWT login via `POST /api/login` → `GET /api/me` with `Authorization: Bearer <access_token>`. | OTP verification required before dashboard access; session & JWT auth work; deactivated accounts reactivate on login. |
| **2** | **Role-based access control** | All roles (`/admin/users`, `/admin/roles`) | Log in as Seller, Collaborator, Designer, and Admin—observe tailored sidebar navigation. Attempt restricted routes (e.g. Designer → `/billing`, Seller → `/admin/users`). As Admin, inspect `/admin/roles` permission matrix and change another user's role. | Unauthorized routes return `403 Forbidden`; Admin cannot change their own role; matrix matches `config/brandbondhu.php`. |
| **3** | **Profile management** | Seller (`/shop`), Designer (`/portfolio`, `/designers/3`) | As Seller, update shop name, category, address, Facebook/Instagram links, and upload a logo. As Designer, update headline, skills, starting price, availability, add/delete portfolio work items, and open `/designers/3`. | Uploaded images save directly to `public/uploads`; public designer profile renders portfolio and verified reviews. |
| **4** | **Team & collaborators** | Seller (`/team`, `/team/audit-log`) | Invite a new staff email with selected feature checkboxes (including new modules like Products & Orders). Copy the invite link, accept in an incognito window, edit permissions, remove member, and inspect `/team/audit-log`. | Collaborator sees only granted features; every workspace action is logged with actor and timestamp. |
| **5** | **Subscriptions & AI credits** | Seller (`/billing`) | View current plan (seeded `Basic`), sidebar AI credits meter, all 7 credit-consuming actions, credit ledger, and Free/Basic/Premium/Enterprise limits. Low-credit warning triggers below 10 credits; `402` blocks AI calls when credits are exhausted. | Credits deduct atomically per AI action and log in `credit_transactions`. |
| **6** | **Payments** | Seller (`/billing` → `/checkout/{id}`, `/billing/transactions`) | Upgrade a plan or purchase a credit pack. Test simulated **bKash** (5-digit PIN), **Nagad** (4-digit PIN), or **Card** (`4242 4242 4242 4242`, Luhn-checked) with demo OTP. Open Transactions → Printable Invoice & Download PDF. | Payment completes cleanly, activates plan or adds credits, and downloads a valid Dompdf PDF invoice. |
| **7** | **Notifications** | Any role (Topbar Bell, `/notifications`) | Open the topbar bell dropdown (polls `/notifications/feed` every 20s with live toast alerts). Click an item to mark read and navigate, or click **Mark all read**. | Unread badge count updates in both topbar and sidebar. |

### AI Branding & Creative Tools (Features 8–12)

| # | Feature | Role & URL | Walkthrough Steps | Expected Result |
| --- | --- | --- | --- | --- |
| **8** | **Brand identity kit generator** | Seller (`/brand-kits`, `/brand-kits/create`) | Generate a new brand kit (5 credits) with business name, industry, audience, and personality. Regenerate any single asset (logo, palette, fonts, tagline, voice — 1 credit each), set active kit, edit, or delete. | Full SVG monogram, 5-colour palette, Google Font pairing, tagline, voice, and mission generated and persisted. |
| **9** | **Brand style guide** | Seller (`/style-guides`, `/brand-kits/{id}/style-guide`) | Open the seeded style guide (or generate one for 3 credits). Switch between 4 layout presets (`Modern`, `Classic`, `Minimal`, `Bold`), customize rules/sections, and click **Export PDF**. | Style guide updates live and exports a downloadable multi-section PDF. |
| **10** | **Content manager** | Seller (`/posts`, `/posts/create`) | Open New Post, use the **AI caption writer** (English or Bangla, 1 credit), optionally pick a product from **"Pull from product catalog"**, set schedule & reminder, publish/edit/delete, and run `php artisan posts:remind`. | Captions/hashtags insert cleanly; due posts trigger in-app reminder notifications once without duplicates. |
| **11** | **Hashtag & SEO generator** | Seller (`/seo`) | Enter a topic (e.g. `"Eid Panjabi"`), choose English or Bangla, and click **Generate hashtags & SEO** (1 credit). Click **Use in template form** → **Save template**. Edit/filter/delete templates, or click **Use in post** to pre-fill `/posts/create`. | Live AJAX response returns hashtags, SEO title, meta description, and keywords; credits decrement immediately; template CRUD works with workspace isolation. |
| **12** | **Banner & template editor** | Seller (`/banners`, `/banners/create`) | Browse the 6 seeded social/festival preset templates and 1 custom banner. Click **Use template** on any preset, click **Apply brand kit**, edit headline/colours/layout/background photo, verify instant live preview, save, and click **Download PNG**. | Live preview updates on every keystroke/colour/photo change; PNG exports directly from HTML5 canvas; system presets cannot be altered/deleted. |

### Commerce, Catalog & AI Copy (Features 13, 18, 20, 21)

| # | Feature | Role & URL | Walkthrough Steps | Expected Result |
| --- | --- | --- | --- | --- |
| **13** | **Product catalog** | Seller (`/products`, `/products/create`, `/products/import`) | Browse/search/filter the 5 seeded products. Create/edit/delete a product with photo upload. Click **Bulk CSV upload** → download the sample CSV → upload a CSV file. Click **Write post** on any product to auto-pull details into Content Manager. | Products persist cleanly; CSV parser imports valid rows and reports skipped invalid rows; `/posts/create?product={id}` pre-fills caption prompt. |
| **18** | **Order & customer management** | Seller (`/orders`, `/orders/create`, `/customers`) | Create an order from catalog products for an existing or new customer. Verify automatic stock decrement (and restoration if cancelled). Transition status through `Pending → Confirmed → Packed → Shipped → Delivered`. Open printable invoice, download **PDF invoice**, and copy/open the **Confirm via Messenger / WhatsApp** message template. | Totals calculate accurately; duplicate product lines cannot oversell stock; Dompdf PDF downloads with `BDT` currency; WhatsApp link (`wa.me/88...`) and copy button work. |
| **20** | **Coupon & discount codes** | Seller (`/coupons`, `/orders/create`) | Inspect seeded `EID15` (15% off, min ৳1,500) and `WELCOME100` (৳100 off). Create/edit a code with expiry, min order value, and usage limit. On `/orders/create`, enter `EID15` and click **Apply**; test expired/below-minimum/limit-reached rejections. | Live validation shows exact savings; server re-validates atomically on order creation; `/coupons` tracks usage count, discount given, and net revenue per code. |
| **21** | **AI product description writer** | Seller (`/products/create` or `/products/{id}/edit`) | Enter keywords (e.g. `"Cotton Saree"`) OR upload a product photo, select tone & language (English or Bangla), and click **Generate description** (2 credits). Click **Apply to form**, **Regenerate**, or check **Save straight into this product**. | Generates title, description, and bullet highlights via AI credits and updates product fields cleanly. |

### Analytics, Marketplace, Support, Admin & Bangla (Features 14–17, 19, 22)

| # | Feature | Role & URL | Walkthrough Steps | Expected Result |
| --- | --- | --- | --- | --- |
| **14** | **Designer marketplace** | Seller & Designer (`/marketplace/designers`, `/marketplace/jobs`, `/marketplace/jobs/{id}`) | Browse/filter designers by skill/location/budget/availability (shows `★ 5.0` rating). As Seller, post a job (open or direct). As Designer, accept job, chat, and submit deliverable. As Seller, request revision or approve, leave a 1–5 star review (visible on `/designers/{id}`), or open a dispute. | Strict role isolation enforced on every job transition; notifications fire to counterparties and admins on disputes. |
| **15** | **Analytics dashboard** | Seller (`/analytics`) | Switch date filters (`7d`, `30d`, `All time`), inspect revenue/orders/top products/AI credits, click **Sync sentiment** (1 credit) or test a custom EN/BN comment, and add/remove tracked competitors. | Accurate workspace KPIs, Positive/Neutral/Negative sentiment bar & breakdown, and competitor comparison table. |
| **16** | **Support & FAQ** | Any user (`/support`), Admin (`/admin/tickets`, `/admin/faqs`) | Search & expand published FAQs; submit a support ticket; exchange replies as user and Admin; mark ticket `Resolved` as Admin; submit a 1–5 star satisfaction rating as user; create/edit/publish/unpublish FAQs as Admin. | Admin `/admin/tickets` shows live ticket counts, resolution rate, and average star rating; draft FAQs stay hidden from non-admins. |
| **17** | **Admin panel** | Admin (`/admin/analytics`, `/admin/users`, `/admin/plans`, `/admin/disputes`) | View platform-wide users, revenue, seller GMV, AI usage, marketplace & support stats. Suspend a user (blocks web login, active session, and JWT `/api/me`), unsuspend, or safely delete. Edit a subscription tier on `/admin/plans` and confirm update on `/billing`. Open `/admin/disputes` → click **Inspect job & chat** → post mediation message → return via **Back to disputes** → save resolution decision. | Both Seller and Designer are notified on dispute updates; Admin cannot self-suspend or self-delete. |
| **19** | **Bangla language support** | Any user (Topbar `বাংলা` / `English` button, `/account`) | Click `বাংলা` in the top bar (or choose Bangla in `/account`). Browse Dashboard, Brand Kits, Content Manager, SEO, Banners, Products, Orders, Analytics, Best Times, Marketplace, and Support. Confirm AI language selectors default to Bangla and generate Bangla copy. Toggle back to `English`. | Preference saves to `users.locale` across requests; sidebar and main page labels switch cleanly between Bangla and English. |
| **22** | **Best-time-to-post recommender** | Seller (`/best-times`) | View the 7×24 day-by-hour engagement heatmap and Top 3 recommended slots (click **Sync engagement data** to refresh simulated data). Click **Use this time** on slot #1. | Opens `/posts/create?scheduled_at=...` with the future Asia/Dhaka date/time pre-filled and status set to `Scheduled`. |

---

## 3. Verification & Test Evidence Summary

### A. Automated PHPUnit Test Suite (`php artisan test`)
**Result:** **51 passed / 51 total (567 assertions)** — 0 failures, 0 errors (runs on in-memory SQLite via `phpunit.xml`).

| Test Suite File | Tests | Features Verified |
| --- | --- | --- |
| `tests/Feature/AuthTest.php` | 6 | F1 — Register + OTP, login, forgot/reset password, change password, deactivate/reactivate, delete account |
| `tests/Feature/ApiJwtTest.php` | 1 | F1 — JWT API login (`POST /api/login`) and authenticated profile (`GET /api/me`) |
| `tests/Feature/PermissionTest.php` | 3 | F2 — Role-based access, collaborator permission scoping, admin role updates & self-change guard |
| `tests/Feature/ProfileAndTeamTest.php` | 4 | F3 & F4 — Seller shop profile, designer portfolio/public profile, team invite/permissions/remove, audit log |
| `tests/Feature/BillingTest.php` | 4 | F5 & F6 — Plans, kit limits, AI credit wallet & low-credit warnings, bKash/Nagad/card checkout, PDF invoices |
| `tests/Feature/BrandingTest.php` | 4 | F8 & F9 — Brand kit generation, asset regeneration, active kit, edit/delete, style guide presets & PDF export |
| `tests/Feature/ContentAndNotificationTest.php` | 4 | F7 & F10 — Post CRUD, scheduling, EN/BN AI captions + credit limits, post reminders, notification bell & mark-read |
| `tests/Feature/SeoAndBannerTest.php` | 4 | F11 & F12 — EN/BN hashtag & SEO generation + credits, template CRUD + isolation, banner presets, custom banner CRUD |
| `tests/Feature/ProductCatalogTest.php` | 5 | F13 & F21 — Product CRUD & filtering, sample CSV + bulk CSV import, AI description writer (keywords & photo, EN/BN, save direct), caption auto-pull |
| `tests/Feature/OrderAndCouponTest.php` | 3 | F18 & F20 — Catalog order creation, duplicate-row stock guard, 6 statuses + stock restore on cancel, PDF invoice & WhatsApp confirm, coupon validation & revenue tracking |
| `tests/Feature/AnalyticsAndBestTimeTest.php` | 2 | F15 & F22 — Seller analytics stats, simulated EN/BN sentiment sync & custom comment analysis, competitor CRUD, 7×24 heatmap Top 3 & `/posts/create?scheduled_at=` prefill |
| `tests/Feature/MarketplaceTest.php` | 3 | F14 — Designer directory filters, full job lifecycle (post → accept → deliver → revision → approve → review), job chat & outsider 403, dispute creation & admin alert |
| `tests/Feature/SupportAndFaqTest.php` | 2 | F16 — Ticket creation, replies, status transitions, ratings, admin ticket stats, FAQ manager CRUD & draft visibility |
| `tests/Feature/AdminPanelTest.php` | 2 | F17 — User suspend/unsuspend/delete (web + session + JWT), admin dispute inspection & mediation + resolution, plan pricing editing, platform analytics |
| `tests/Feature/LocalizationAndRegressionTest.php` | 2 | F19 & Full Regression — EN/BN toggle persisted to `users.locale`, Bangla UI labels, idempotent double-seeding, 60+ seeded route renders (including PDFs, CSV & JWT API) across all 4 roles |
| `tests/Feature/ExampleTest.php` & `tests/Unit/ExampleTest.php` | 2 | Base application redirect & unit harness sanity check |

### B. Static, Security, Build & Database Audits
- **PHP Syntax Lint (`php -l`):** All **146 PHP files** passed with **0 syntax errors**.
- **JavaScript Syntax (`node --check public/js/brandbondhu.js`):** **0 syntax errors**.
- **Code Style (`php vendor/bin/pint --test`):** **PASS (0 style issues)**.
- **Laravel Production Caches:** `php artisan route:cache`, `php artisan view:cache`, and `php artisan config:cache` all built cleanly (**0 errors**).
- **Route Middleware Security Audit:** All **158 application routes** audited — **0 unprotected routes** outside intended guest/public endpoints (`/`, `/up`, `/locale`, `/api/login`).
- **Database Migrations & Seeding:** All **24 migrations** verified through `migrate:fresh --seed` → second `db:seed` (idempotent) → **all 32 tables populated (0 empty)** → full `migrate:reset` (all `down()` methods clean) → clean re-`migrate`.
- **Upload Hygiene:** Automated tests use `Storage::fake('uploads')` so test runs leave **0 leaked files** in `public/uploads`.

### C. Live Chrome End-to-End Walkthrough
Verified interactively in Google Chrome (1440×900) against a freshly migrated & seeded server across **11 end-to-end flows** covering Seller, Designer, Admin, and Bangla mode:
- Live AJAX endpoints verified (`POST /seo/generate`, `POST /products/ai-description`, `POST /coupons/validate`, `GET /notifications/feed`) with real-time credit meter updates.
- Live Banner Editor preview + Brand Kit colour apply verified.
- 7×24 Best-Time Heatmap → `"Use this time"` → `/posts/create` schedule prefill + Product Catalog caption auto-pull verified.
- Bangla (`বাংলা` ↔ `English`) toggle verified across sidebar, Dashboard, Products, and Orders.
- Admin Dispute Inspection → `"Back to disputes"` navigation, multi-column form grid alignment, single-line pill chips, plan feature textarea sizing, ticket singular/plural copy, and audit log copy all visually confirmed with **0 JS console errors, 0 HTTP 4xx/5xx errors, and 0 layout defects**.
