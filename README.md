# Course Market

**An online course marketplace (LMS) template for [Digbly CMS](https://github.com/digbly/cms).**

Course Market brings a complete multi-instructor learning marketplace on top of Digbly CMS: a public storefront, student learning portal, instructor studio and a full LMS admin area, powered by the bundled `digbly/lms` module. Every user-facing string is translatable (English default + Vietnamese), the homepage is built from editable page blocks, and navigation, widgets, settings and content are managed in the admin panel.

> Laravel 12 · PHP 8.2+ · Blade + Alpine.js · Tailwind CSS 4 · Vite 7 · Stripe & PayPal REST APIs

---

## Highlights

### Public website
- Configurable homepage blocks: hero, categories, featured/bestselling/new/top-rated/sale courses, bundles, featured instructors, benefits, testimonials, instructor CTA, blog posts and newsletter — toggle/reorder from **Appearance → Customize**.
- Course catalogue with URL-shareable filters (query, category, level, language, price, duration, rating), sorting and pagination.
- Course detail with preview curriculum, reviews distribution, public Q&A, instructor profiles, related courses, wishlist and add-to-cart.
- Bundles (`/bundles`, `/bundles/{slug}`) with savings %, included courses and purchase form.
- Membership pricing (`/pricing`), promotion landing pages (`/promotions/{slug}`), affiliate referral links (`/r/{code}`).
- Blog, static pages (About, Contact, Privacy, Terms, Refund policy), public certificate verification and SEO (meta tags, canonical, OpenGraph, JSON-LD, XML sitemap providers for courses/bundles/instructors).

### Auth & account
- Styled login, register, forgot/reset password and verify-email pages (overriding core auth views).
- Role-aware login redirects: students → `/student`, approved instructors → `/instructor`, admins → `/admin`.
- Profile, avatar, phone, locale/timezone, password change, login history, device alert notifications and notification preferences per group/channel.

### Student portal (`/student`)
- Dashboard with progress, continue learning, upcoming live sessions, pending assignments/quizzes, certificates and recommendations.
- Learning player: video/text/PDF/audio/external link/quiz/assignment/live lessons, required-lesson progress auto-save, resume position, bookmarks, timestamped notes, lesson Q&A, locked/preview lessons.
- Quiz engine (single, multiple, true/false, fill blank, essay, file upload), manual review queue, time limits, max attempts, attempt history.
- Assignments with text/file submissions, grading, feedback and resubmission policy.
- Live session schedule with external join links (Google Meet/Zoom/Jitsi) and attendance tracking.
- Notes, bookmarks, wishlist, orders, payments, refund requests, subscriptions, affiliate program, reviews, community discussions, AI Tutor demo and certificates with PDF download.

### Instructor portal (`/instructor`)
- Instructor application flow with admin review, profile & payment details (encrypted), verification status and history.
- Course builder with bilingual content, pricing, sale window, media upload, curriculum builder (chapters/lessons drag-free reorder & CRUD), quiz builder, assignment manager & submissions grading, live sessions & attendance adjustment, student list and reports.
- Media library (video/audio/PDF/image/subtitle uploads with MIME/size validation).
- Coupons scoped to own courses, revenue, commission breakdown, wallet balance/ledger, payout requests and AI Course Assistant demo.
- Q&A, discussions and review replies/reporting.

### Admin portal (Digbly admin → **Learning Marketplace**)
- Dashboard KPIs (users, instructors, courses, orders, gross/platform revenue, instructor earnings, pending payouts, refunds, conversion, top courses) and action queues.
- Roles & Permissions, Instructor applications, Courses moderation workflow (submitted, changes requested, approved, published, rejected, suspended, archived) with revision history, Categories & Tags, LMS Media library.
- Orders, Payments, Payment methods (Stripe/PayPal credentials), Refunds, Commissions, Wallets & Ledger, Payouts.
- Coupons, Promotions, Bundles, Affiliates, Subscription plans, Subscriptions.
- Reviews moderation, Community & Q&A moderation/reports, Certificate records + templates, Notifications + broadcast, Reports (CSV/Excel/PDF export), LMS Settings (currencies, commission, payout hold, refund window/policy, affiliate rules), Audit logs.
- Reuses core Digbly Users, Media, Pages, Blog, Menus, Widgets, Customize, Languages and Settings screens.

### Real commerce & finance
- **Stripe Checkout** and **PayPal Orders v2** integrations against the real REST APIs (HTTP client), configurable per method in admin settings (credentials stored encrypted; secret fields never re-displayed).
- Webhooks with signature verification (Stripe HMAC, PayPal verify-webhook-signature) and idempotent `PaymentEvent` processing; access is granted only after server-side settlement of amount + currency, never from the browser redirect.
- Multi-currency with admin-managed currencies and exchange rates; prices stored in base-currency minor units and order snapshots store currency + exchange rate.
- Server-side cart pricing & coupon validation (scope, min subtotal, caps, per-user/usage limits, first-order rule, discount bearer); free orders are fulfilled without a gateway.
- Commission policy snapshot per order item (global → instructor → course priority, fixed fee), instructor pending → available wallet ledger (append-only), payout request workflow with reserve/release/paid transitions and audit logs.
- Refund workflow with real gateway refund calls where configured, ledger reversal, access revocation, affiliate reversal and notification history.
- Subscriptions & membership plans: purchase via checkout, automatic activation on `OrderPaid`, enrollment grants with period expiry, renewal reminders, past-due grace, expiry and cancellation, plan courses or all-courses access.
- Affiliate tracking: referral links, hashed click logging, cookie attribution, self-referral protection, per-item conversion commissions, refund reversal and stats.
- Community: lesson Q&A with accepted answers, course/global discussions, replies, likes, follows, reports and moderation queue.

### Scope decisions (from the feature spec)
- **P0 + P1** features are fully implemented and tested.
- **P2** subset implemented for real: Subscription & Membership, Bundle, Affiliate, Community/Q&A/Discussion. Live learning uses real schedules/attendance/recordings links with **external meeting links** (no Zoom/Jitsi API integration).
- **P3** is UI + demo data as agreed: AI Tutor and AI Course Assistant are clearly labelled deterministic demos (no external LLM calls); recommendation uses simple enrolled/category logic; no gamification/DRM engine.
- Video lessons use direct upload + HTML5 player with progress tracking and a protected application streaming route (Range requests, enrollment/preview checks). FFmpeg/HLS adaptive transcoding is not included.
- Authentication is email/password only (third-party social login disabled); responsive web only (no native mobile app).

---

## Requirements

- PHP **8.2+** with SQLite (default) or MySQL/PostgreSQL
- Composer 2
- Node.js 20+ with **pnpm**
- Optional for production: supervisord/queue worker, cron for the scheduler, S3-compatible object storage

## Installation

```bash
composer setup                    # install PHP deps, .env, app key, Passport keys, migrations, core assets
php artisan demo:seed --fresh      # migrate, load all demo data + images, link storage (drops existing tables)
pnpm install
pnpm run build                     # public site assets (Tailwind + Alpine)
composer dev                       # serve + queue listener + Vite dev server
```

The LMS module is enabled out of the box via `modules/statuses.json` (`{"Lms": true}`); `config/modules.php` uses the file activator. You can still toggle it with `php artisan module:enable|disable Lms`.

### Demo accounts (password: `password`)

| Email | Role | What to explore |
|---|---|---|
| `admin@coursemarket.test` | Super admin | Full LMS admin area `/admin/lms` |
| `instructor@coursemarket.test` | Approved instructor (Alex Morgan) | Instructor studio, courses, payouts (paid + pending request) |
| `instructor2@coursemarket.test` | Approved instructor (Mia Tran) | Design & marketing courses, workshop recording |
| `student@coursemarket.test` | Student (Jordan Lee) | Enrolled + **completed** free course with verifiable certificate, notes, quiz, order with coupon |
| `learner@coursemarket.test` | Student (Taylor Nguyen) | Bundle + active membership subscription, graded assignment |
| `affiliate@coursemarket.test` | Approved affiliate (Casey Vo) | Referral link `/r/CASEY10`, click stats, conversion commission, own course purchase |
| `pending.affiliate@coursemarket.test` | Pending affiliate | Admin affiliates approval queue |

`php artisan demo:seed` is idempotent: re-running it does not duplicate orders, reviews, users or images. It asks for confirmation in production because the demo accounts use a public password. Images are committed in `database/demo/`, so no network access is needed; set `APP_URL` correctly so their URLs resolve.

Scheduler (recommended in production, or use `php artisan schedule:work` locally):

```cron
* * * * * cd /path/to/course-market && php artisan schedule:run >> /dev/null 2>&1
```

Registered tasks:
- `lms:process-subscriptions` every 5 minutes — renewal reminders, past-due grace, expiry + access revocation.
- `lms:release-pending-funds` hourly — moves pending instructor/affiliate commissions to available after the hold period.
- `lms:live-remind` every 5 minutes — reminders for upcoming live sessions.

---

## Payment configuration (Stripe & PayPal)

Payment methods are **per-method records** managed at **Admin → Learning Marketplace → Payment methods** (not `.env` keys). The demo seeder creates inactive-credential dummy rows (`sk_test_replace_with_your_key`, etc.) so you can try the checkout UI; replace them with your own real keys to charge live/sandbox payments.

### Stripe
1. Create a payment method with driver **Stripe**; enter your **Secret key** (`sk_test_…` / `sk_live_…`) and **Webhook signing secret** (`whsec_…`).
2. Add a webhook endpoint pointing to:
   `{APP_URL}/lms/webhooks/stripe/{payment-method-id}` (shown on the payment method edit screen).
3. Subscribe to events: `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.expired`, `checkout.session.async_payment_failed`.

### PayPal
1. Create a payment method with driver **PayPal**; enter **Client ID**, **Secret**, **Webhook ID**, and choose **Mode** (`sandbox` or `live`).
2. Add a webhook endpoint pointing to:
   `{APP_URL}/lms/webhooks/paypal/{payment-method-id}`
   Events: `CHECKOUT.ORDER.APPROVED`, `CHECKOUT.ORDER.DECLINED`, `PAYMENT.CAPTURE.COMPLETED`, `PAYMENT.CAPTURE.DENIED`.
3. Pay with PayPal in a supported currency (e.g. USD, EUR); VND is available for Stripe.

Webhooks are verified by signature and recorded idempotently in `lms_payment_events` (duplicate deliveries are acknowledged without duplicating orders, enrollments or ledger entries). Refunds call the gateway refund APIs (Stripe refund via payment intent / PayPal capture refund) when the gateway is configured, and fall back to manual admin completion for free orders.

### Multi-currency
**Admin → Learning Marketplace → Settings** manages:
- base currency (locked once catalogue/order data exists),
- supported/custom currencies with name, symbol, decimals, rate and active flag (USD/VND/EUR seeded),
- commission rate/fixed fee, payout hold days, minimum payout, refund window/policy text, affiliate rules, instructor auto-approve, review completion rule, subscription grace days.

---

## Testing & quality

```bash
php artisan test                  # Feature suite (root) + Modules suite (modules/lms/tests/Feature)
vendor/bin/pint --test            # Laravel code style
pnpm run build                    # Vite production build
```

The LMS module tests cover catalog & moderation workflows, ownership guards, enrollment/progress/certificate generation, quizzes & assignments, live attendance, wallet ledger/payout transitions, checkout & coupons, Stripe/PayPal payloads & webhook signature/idempotency/settlement/cancellation, refunds, subscriptions, affiliates, community & reviews, admin permissions & reports/currency settings, media streaming protection, sitemap and seeded demo data.

Module standalone PHPUnit config lives at `modules/lms/phpunit.xml`; tests run against the host application test case (`Tests\TestCase`).

---

## Project structure

```
app/
  Http/Controllers/            Public site, auth, student & instructor portal controllers
  Http/Controllers/Lms/        Public catalog, MediaStreamController, Student/, Instructor/, Growth/, Engagement/
  Providers/FrontendServiceProvider.php   Page blocks, widgets, menus, theme settings, customizer
  Support/Lms/                 Public route/cart/catalog/block helpers & menu sources
config/                        frontend.php, modules.php (file activator), lms.php via module
app/Console/Commands/          demo:seed (SeedDemoCommand) and its data in Demo/
database/demo/                 images used by demo:seed
database/seeders/              DatabaseSeeder (test user), BlogDemoSeeder
modules/lms/                   digbly/lms module (domain models, migrations, admin controllers/views,
                               payment gateways, services/actions, listeners, console commands, lang en/vi)
resources/views/frontend/      Public pages, shared components, blocks, widgets, auth overrides, student/ & instructor/ portals
resources/lang/{en,vi}/        Template UI strings (frontend, auth) — module lang files live in modules/lms/resources/lang
routes/
  web.php                      Locale-aware public + portal route loader (custom role-aware login POST)
  frontend/                    public.php, media.php, commerce.php, growth.php, newsletter.php,
                               student/*.php, instructor/*.php
modules/lms/routes/admin/      dashboard, roles, instructors, courses, categories, media, orders, finance,
                               marketing, engagement, certificates, reports, settings
docs/lms-architecture.md       Architecture & implementation contract for the LMS domain
tests/Feature/                 Frontend, LMS integration (media/sitemap/demo seeder) and module tests
```

### Key implementation notes
- **View override:** auth pages live in `resources/views/vendor/auth/...` and take precedence over core auth views; the template login endpoint is in `app/Http/Controllers/Auth/LoginController.php`.
- **Protected media:** lesson files are stored on a non-public application route `GET /media/{media}` (`App\Http\Controllers\Lms\MediaStreamController`) instead of exposing raw storage URLs; access is checked per request (preview lesson + public course, owner/instructor, active enrollment) and supports Range requests for video seeking. Configure object storage/CDN with signed URLs for high-traffic production deployments.
- **Translations:** all UI strings ship in English and Vietnamese (`resources/lang/{en,vi}/frontend.php` + `auth.php`, module groups `modules/lms/resources/lang/{en,vi}/lms_*.php`); the root `TranslationCoverageTest` guards `trans_or()` keys.
- **Events:** `OrderPaid` triggers growth listeners (subscription activation, affiliate conversion); `RefundCompleted` triggers affiliate reversal. Notifications are written to `lms_notifications` + email via `NotificationService` honoring user preferences.
- **Audit:** sensitive admin/finance actions are recorded in `lms_audit_logs` and shown under **Audit Logs**.

## License

CPAL-1.0 (same as Digbly CMS).
