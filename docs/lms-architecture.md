# Course Market — LMS architecture & implementation contract

> This document is the shared contract for all contributors/agents building the
> `digbly/lms` module inside `course-market`. Read it before writing code and
> do not change shared conventions without coordinating.

## 1. Project layout

- Template root: `/home/theanh/projects/templates/sources/course-market` (Laravel 12, Digbly CMS).
- Module: `modules/lms/` (nwidart module, namespace `Modules\Lms\`, lang/view namespace `lms::`).
- Public/portal controllers: `app/Http/Controllers/Lms/{Public,Student,Instructor,Admin?}`.
- Public/portal views: `resources/views/frontend/**` (Tailwind v4 scans `resources/views/frontend` + `resources/views/errors`).
- Admin (module) controllers: `modules/lms/app/Http/Controllers/Admin/**`, views `modules/lms/resources/views/admin/**` (namespace `lms::admin.*`), extend `admin::layouts.app`.
- Frontend routes: `routes/web.php` wraps `$frontendRoutes` with locale prefix + `SetLocale` and requires every PHP file under `routes/frontend/` (and subfolders) — do **not** edit `routes/web.php`, create/edit your own file only.
- Admin routes: `modules/lms/routes/web.php` requires every file under `modules/lms/routes/admin/`. Each file registers routes relative to the `admin/lms` prefix and `admin.lms.` name group.
- Webhooks: `modules/lms/routes/webhooks.php` (loaded without `web` middleware).
- UI strings: use module lang group files `modules/lms/resources/lang/{en,vi}/lms_<domain>.php` (e.g. `lms_catalog`). Always ship **both en and vi**. Do not edit `lms.php` (foundation-owned). Never use `trans_or()` for new strings unless the key exists in both en and vi (`TranslationCoverageTest`).
- All tables prefixed `lms_`, primary keys UUID (`HasUuids`) except translation tables (`$table->id()`), pivot tables, and simple numeric tables noted below. User IDs are UUID.
- Foreign keys: only add DB-level FKs inside your own domain or to core tables (`users`, `media_items` optional). Cross-domain references are plain indexed `uuid` columns (no FK) — resolve through models/contracts.
- Cron/commands: create classes under `Modules\Lms\Console`, command names `lms:*`.

## 2. Shared foundation (already implemented — reuse, do not duplicate)

### 2.1 Helpers & Money

- `Modules\Lms\Support\Currency` — base/active currencies, conversion (uses `lms_currencies` table; admin-managed custom currencies; `config/lms.php` provides defaults/fallback). Never use floats for money.
- `Modules\Lms\Support\Money` — `toMinor/toDecimal/format`, minor-unit integers.
- `Modules\Lms\Support\LmsException::make('key', $replace)` → message `__('lms.errors.'.$key)`.
- `Modules\Lms\Support\helpers.php` (autoloaded):
  - `lms_money(int $minor, ?string $currency = null): string`
  - `lms_media_url(mixed $mediaId, ?string $fallback = null): ?string` (core MediaItem id → URL)
  - `lms_duration(int $minutes): string`
  - `lms_route(string $name, mixed $params = [], bool $absolute = true): string` — prefers the locale-prefixed `frontend.locale.*` route when `multiple_language=prefix` and locale != default; names are without the leading `frontend.` (e.g. `lms_route('student.dashboard')`).
- `theme_setting()`, `setting()`, `home_url()`, `admin_url()`, `trans_or()` from core.

### 2.2 Settings (registered in `LmsServiceProvider`, read via `setting('key')`, write via `Setting::set('key', value)`)

| Key | Default | Meaning |
|---|---|---|
| `lms_base_currency` | USD | base currency of all stored prices |
| `lms_commission_rate` | 20 | platform commission percentage |
| `lms_commission_fixed` | 0 | fixed platform fee per item (base minor) |
| `lms_payout_hold_days` | 7 | pending → available delay |
| `lms_min_payout_amount` | 5000 | minimum payout request (base minor) |
| `lms_refund_window_days` | 30 | refund request window |
| `lms_refund_policy_text` | '' | policy body shown on public/checkout |
| `lms_affiliate_commission_rate` | 10 | affiliate percent |
| `lms_affiliate_cookie_days` | 30 | referral cookie window |
| `lms_affiliate_auto_approve` | 0 | auto approve affiliate applications |
| `lms_instructor_auto_approve` | 0 | auto approve instructor applications |
| `lms_review_require_completion` | 0 | require completion before reviewing |
| `lms_subscription_grace_days` | 3 | grace period after period end |

### 2.3 Global services

- `Modules\Lms\Services\NotificationService` (`send(string $userId, string $event, array $replace = [], ?string $url = null, ?string $title = null, ?string $body = null, bool $sendEmail = true)`) — creates `lms_notifications` row + sends mail according to user preferences. Event names & lang keys exist in `lms.php` (`lms.notifications.events.*`). Add new event keys only if needed in your own `lms_*.php`; existing events: `account.registered`, `account.verify_email`, `security.login_alert`, `instructor.submitted/approved/rejected`, `course.submitted/approved/rejected/changes_requested/completed/new_lesson`, `order.paid`, `payment.failed`, `refund.status_changed`, `payout.status_changed`, `live.upcoming`, `assignment.graded`, `qa.answered`, `discussion.reply`, `certificate.issued`, `subscription.renewing/renewal_failed/expired`, `review.new`, `affiliate.approved`.
- `Modules\Lms\Services\AuditLogger` — `log(string $action, mixed $subject = null, ?string $description = null, array $properties = [], ?string $actorId = null)`. Use for admin/finance actions.
- `Modules\Lms\Contracts\EnrollmentAccess` — implemented by `Modules\Lms\Services\EnrollmentService` (learning domain): `grant(userId, courseId, source, sourceId = null, expiresAt = null)` (upserts active grant for same source+sourceId), `revoke(userId, courseId, source = null, sourceId = null)`, `hasAccess(userId, courseId): bool`. Sources: `order`, `bundle`, `subscription`, `admin`, `gift`.
- `Modules\Lms\Contracts\WalletLedger` — implemented by `Modules\Lms\Services\WalletService` (commerce domain): `creditPending(userId, kind, amount, referenceType, referenceId, description = null, availableAt = null)`, `creditAvailable(...)`, `debit(...)` (claw back pending then available; negative available allowed). Wallet `kind`: `instructor`, `affiliate`. All amounts base-currency minor units.
- Events:
  - `Modules\Lms\Events\OrderPaid` (`public Order $order`) — dispatched by commerce when an order transitions to paid. Growth listens for subscription activation and affiliate conversion.
  - `Modules\Lms\Events\RefundCompleted` (`public Refund $refund`) — dispatched by commerce when a refund completes. Growth listens for affiliate reversal.
  - `Modules\Lms\Providers\EventServiceProvider` is owned by the growth domain (only place listeners get registered).
- Payment wiring in `LmsServiceProvider`: expects `Modules\Lms\Payments\PaymentManager` and gateways `Modules\Lms\Payments\Gateways\Stripe` / `PayPal` (registered by singleton). Mirror the `electro-mart/modules/ecommerce` payment pattern (PaymentGateway, PaymentIntent, ClosesPayments, PaymentManager, WebhookController, PaymentEvent idempotency).

### 2.4 Permissions / admin navigation (already registered)

Enum `Modules\Lms\Enums\Permission` contains every case (inspect the file before using). Admin routes must add `RequireAdminPermission::class.':'.Permission::CASE->value` middleware per action. Admin menu entries already point to:

`/lms` (dashboard), `/lms/instructors`, `/lms/courses`, `/lms/categories`, `/lms/media`, `/lms/orders`, `/lms/payments`, `/lms/payment-methods`, `/lms/refunds`, `/lms/commissions`, `/lms/wallets`, `/lms/payouts`, `/lms/coupons`, `/lms/promotions`, `/lms/bundles`, `/lms/affiliates`, `/lms/subscription-plans`, `/lms/subscriptions`, `/lms/reviews`, `/lms/discussions`, `/lms/certificates`, `/lms/notifications`, `/lms/reports`, `/lms/settings`, `/lms/audit-logs`.

Route names must follow `admin.lms.<resource>.<action>` (e.g. `admin.lms.courses.index`). Menu links are `/lms/<resource>` (path only; core admin_url adds the prefix).

## 3. Frontend route contract

`routes/web.php` builds `$frontendRoutes` (name prefix `frontend.`) and requires, in order:
1. `routes/frontend/growth.php`
2. `routes/frontend/newsletter.php`
3. `routes/frontend/commerce.php`
4. `routes/frontend/student/*.php` (alphabetical)
5. `routes/frontend/instructor/*.php` (alphabetical)
6. `routes/frontend/public.php` (contains the catch-all `/{slug}` **last** in its file)

Auth + portal groups: put `->middleware(['auth:web'])` and `->prefix('student')` / `->prefix('instructor')->name('student.')` inside your partial files. Instructor routes that require an approved instructor must use middleware alias `instructor` (register/verify middleware exists — catalog agent creates `App\Http\Middleware\EnsureApprovedInstructor` and registers alias? middleware alias registration must happen in `bootstrap/app.php` or module provider; foundation adds alias in `bootstrap/app.php` to `Modules\Lms\Http\Middleware\EnsureInstructor::class` — implement that class in catalog domain). Apply route `instructor.apply` outside that middleware (auth only).

Route names (full after `frontend.`):

**Public (routes/frontend/public.php — UI-Public owner)**: `home` (`/`), `search` (`/search`), `courses.index` (`/courses`), `courses.show` (`/courses/{slug}`), `categories.show` (`/categories/{slug}`), `instructors.index` (`/instructors`), `instructors.show` (`/instructors/{slug}`), `pricing` (`/pricing`), `blog.index` (`/blog`), `posts.show` (`/posts/{slug}`), `blog-categories.show` (`/blog/categories/{slug}`), `pages.show` (`/{slug}` catch-all last), `certificates.verify` (`/certificates/verify`), `certificates.verify.show` (`/certificates/verify/{code}`), `comments.store` (`POST /posts/{post}/comments`).

**Growth**: `growth.php`: `promotions.show` (`/promotions/{slug}`), `affiliate.redirect` (`/r/{code}`). `newsletter.php`: `newsletter.subscribe` (`POST /newsletter` — owner engagement may take this file; coordinate: newsletter domain belongs engagement, growth doesn't create this file).
**Commerce**: `cart.index` (`/cart`), `cart.items.store` (`POST /cart/items` accepts `item_type` in course|bundle|subscription_plan, `item_id`), `cart.items.destroy` (`DELETE /cart/items/{item}`), `cart.coupon.store` (`POST /cart/coupon`), `cart.coupon.destroy`, `checkout.show` (`GET /checkout`), `checkout.store` (`POST /checkout`), `checkout.result` (`GET /checkout/result/{order}`), `checkout.cancel` (`GET /checkout/cancel/{order}`). Owner: commerce.
**Student (prefix `/student`, name `student.`, middleware auth:web)**:
- learning.php (learning owner): `student.dashboard` (`/student`), `student.courses.index`, `student.courses.show`, `student.learn` (`/student/courses/{course}/learn/{lesson?}`), `student.live.index`, `student.live.show`, `student.live.join` (POST), `student.quizzes.show`, `student.quiz-attempts.store`, `student.quiz-attempts.submit`, `student.quiz-attempts.show`, `student.assignments.index`, `student.assignments.show`, `student.assignments.submit`, `student.notes.index`, `student.notes.store`, `student.notes.update`, `student.notes.destroy`, `student.bookmarks.index`, `student.bookmarks.toggle` (POST/DELETE), `student.certificates.index`, `student.certificates.download`, `student.lessons.progress` (POST progress save).
- commerce.php: `student.orders.index`, `student.orders.show`, `student.payments.index`, `student.refunds.index`, `student.refunds.store`.
- growth.php: `student.subscription.index`, `student.subscription.cancel`, `student.subscription.renew`, `student.affiliate.index`, `student.affiliate.store` (apply).
- engagement.php: `student.profile.edit`, `student.profile.update`, `student.security.index`, `student.security.password`, `student.notifications.index`, `student.notifications.read`, `student.reviews.index`, `student.reviews.store`, `student.reviews.update`, `student.reviews.destroy`, `student.wishlist.index`, `student.wishlist.toggle`, `student.qa.index`, `student.qa.store`, `student.qa.answer`, `student.discussions.index`, `student.discussions.store`, `student.discussions.show`, `student.discussions.reply`, `student.community.reaction.toggle`, `student.community.report`, `student.ai-tutor.index`, `student.ai-tutor.message` (mock).
**Instructor**:
- `instructor.apply` (GET/POST `/instructor/apply`, auth only, name `instructor.apply` / `instructor.apply.store`) — catalog owner; plus status page.
- profile.php (catalog): `instructor.dashboard` (`/instructor`), `instructor.profile.edit`, `instructor.profile.update`, `instructor.courses.index/create/store/edit/update/destroy`, `instructor.courses.curriculum` (`/instructor/courses/{course}/curriculum`), chapter/lesson store/update/delete/reorder, `instructor.courses.submit` (POST submit for review), `instructor.courses.preview`.
- media.php (catalog): `instructor.media.index`, `instructor.media.store`, `instructor.media.destroy`.
- learning.php (learning): `instructor.quizzes.index/create/store/edit/update/destroy`, `instructor.quiz-questions.store/update/destroy`, `instructor.assignments.index/create/store/edit/update/destroy`, `instructor.submissions.index`, `instructor.submissions.update` (grade), `instructor.live.index/create/store/edit/update/destroy`, `instructor.students.index`, `instructor.reports.index`.
- commerce.php (commerce): `instructor.revenue.index`, `instructor.commissions.index`, `instructor.balance.index`, `instructor.payouts.index`, `instructor.payouts.store`, `instructor.payouts.show`.
- growth.php (growth): `instructor.coupons.index/create/store/edit/update/destroy`.
- engagement.php (engagement): `instructor.qa.index`, `instructor.qa.answer`, `instructor.discussions.index`, `instructor.discussions.reply`, `instructor.reviews.index`, `instructor.reviews.reply`, `instructor.reviews.report`, `instructor.ai-assistant.index`, `instructor.ai-assistant.generate` (mock).

**Admin route files ownership** (inside modules/lms/routes/admin/):
- dashboard.php, settings.php (settings + currencies + audit-logs) — admin owner
- reports.php — admin owner
- instructors.php, courses.php, categories.php, media.php — catalog owner
- orders.php, finance.php (payments, payment-methods, refunds, commissions, wallets, payouts) — commerce owner
- marketing.php (coupons, promotions, bundles, affiliates, subscription-plans, subscriptions) — growth owner
- engagement.php (reviews, discussions, notifications) — engagement owner
- certificates.php — learning owner (new file)

Admin route names: `dashboard` index `/`; `instructors.index/show/update`; `courses.index/show/update/destroy`; `categories.index/create/store/edit/update/destroy` + `tags` inline; `media.index/destroy`; `orders.index/show/update`; `payments.index`; `payment-methods.*` (resource); `refunds.index/show/update`; `commissions.index/update`; `wallets.index/show`; `payouts.index/show/update`; `coupons.*`; `promotions.*`; `bundles.*`; `affiliates.index/update`; `subscription-plans.*`; `subscriptions.index/show/update`; `reviews.index/update/destroy`; `discussions.index/update`; `notifications.index/store`; `certificates.index/`templates CRUD/`destroy`; `reports.index/export`; `settings.edit/update`, `currencies.store/update/destroy`; `audit-logs.index`.

**Views/layout contract**:
- All public/portal pages extend `frontend.layout` (full-width design with header/footer; title via `@section('title')`, content `@section('content')`, optional `@push('head')` / `@push('scripts')`).
- Portal pages extend `frontend.portal-layout` passing area: `@extends('frontend.portal-layout', ['portalArea' => 'student'])` (or `instructor`). It renders the shared header/footer plus the sidebar partial `frontend.<area>.partials.sidebar` (created by UI-Public) and yields `@section('content')`. Do not create the sidebars/portal-layout; UI-Public owns them.
- `frontend.layout` shares `$siteName, $siteLogo, $messages, $navMenu, $secondaryNav, $flash, $cart` etc. via a view composer (UI-Public). Agents must not rely on `$cart` unless wrapped with `$cart ?? ['count' => 0]`.
- Shared components created by UI-Public: `frontend.components.course-card` (variable `course` = Course model; uses model helpers), `instructor-card` (`instructor` profile), `category-card`, `rating` (`rating`, `count`), `pagination` (`paginator`), `section-heading`. All page views use model methods/helpers, not presenters.
- Admin module views: `@extends('admin::layouts.app')`, use `<x-ui.card>`, `<x-ui.input>`, `<x-ui.select>`, `<x-ui.checkbox>`, `<x-ui.button>`, `<x-ui.badge>`, `<x-ui.pagination>`, `<x-ui.rich-text-editor>`, `<x-admin::media-field>`. Only Tailwind classes/icons available in core admin CSS (stick to standard slate/indigo utilities and the component props). Admin layout provides `$flash`, `$authUser`, `$adminMenu`, `$errors`.

## 4. Data model (schema agents write migrations + models)

All models: namespace `Modules\Lms\Models`, explicit `$table`, `HasUuids` (unless noted), `$fillable`, `$casts`, relations, status constants, helper methods listed. Translation models: `$table`, `$fillable`, no UUID (`$table->id()`), Astrotomic `$translatedAttributes` on parent + `Translatable` trait + implements `Astrotomic\Translatable\Contracts\Translatable`, `$translationForeignKey`. Use `rather/` no extra packages.

### 4.1 Catalog schema (owner: schema-catalog)

Migrations prefix `2026_12_29_010000_...` increments by 100.

- `lms_instructor_profiles`: uuid id, user_id uuid unique index, slug string unique, display_name string, headline nullable, bio text nullable, expertise nullable text, avatar_media_id uuid nullable, cover_media_id uuid nullable, social_links json nullable, payment_details text nullable (cast `encrypted:array`, hidden), status string default `draft` (`draft,submitted,under_review,approved,rejected,suspended`), is_organization bool default false, organization_name nullable, review_notes text nullable, submitted_at, reviewed_at, approved_at nullable timestamps, commission_rate decimal(5,2) nullable, rating_avg decimal(3,2) default 0, rating_count unsigned int default 0, timestamps.
  Model `InstructorProfile`: relations `user()`, `histories()`, helper `isApproved()`, `displayName()`. Model `InstructorProfileHistory` (`lms_instructor_profile_histories`: uuid id, instructor_profile_id uuid, actor_id nullable, changes json nullable, note nullable, timestamps).
- `lms_categories` + `lms_category_translations`: categories id uuid, parent_id uuid nullable (self FK nullOnDelete), position uint default 0, is_active bool default true, image_media_id nullable, timestamps; translations id, category_id uuid, locale, name, slug, description text nullable, meta_title nullable, meta_description nullable, timestamps; unique(category_id, locale), unique(locale, slug). Model `Category` (Translatable: name, slug, description, meta_title, meta_description) + `CategoryTranslation`; helpers `displayName()`, `displayDescription()`, `children()`, `parent()`, `courses()`.
- `lms_tags`: uuid id, name, slug unique, timestamps. `lms_course_tag` pivot (course_id, tag_id).
- `lms_courses` + `lms_course_translations`: courses id uuid, instructor_id uuid index, category_id uuid nullable index, status string default `draft` index (`draft,submitted,under_review,changes_requested,approved,published,rejected,suspended,archived`), level string default `all` (`beginner,intermediate,advanced,all`), language string(5) default `en`, thumbnail_media_id nullable, cover_media_id nullable, intro_video_url string nullable, price bigint unsigned default 0, compare_at_price bigint unsigned nullable, sale_price bigint unsigned nullable, sale_starts_at nullable, sale_ends_at nullable, duration_minutes uint default 0, requirements text nullable, audience text nullable, objectives json nullable, completion_conditions json nullable, access_duration_days uint nullable, is_featured bool default false, rating_avg decimal(3,2) default 0, rating_count uint default 0, enrollment_count uint default 0, submitted_at nullable, approved_at nullable, published_at nullable, review_notes text nullable, commission_rate decimal(5,2) nullable, timestamps; translations id, course_id, locale, name, slug, short_description text nullable, description longtext nullable, meta_title nullable, meta_description nullable, timestamps; unique(course_id, locale), unique(locale, slug).
  `lms_course_instructors` pivot: course_id, user_id, role string default `instructor` (`instructor,assistant`), revenue_share decimal(5,2) nullable; primary(course_id, user_id).
  Model `Course` (Translatable: name, slug, short_description, description, meta_title, meta_description): relations instructor(), category(), tags(), chapters(), lessons(), coInstructors(), reviews(), translations(); helpers:
  - `displayName()`, `displayShortDescription()`, `displayDescription()`, `displaySlug()` (current locale translation fallback first).
  - `thumbnailUrl(?string $fallback = null)`, `coverUrl(?string $fallback = null)` via `lms_media_url`.
  - `isFree(): bool` (effectivePrice === 0), `isPublished(): bool`, `isPublic(): bool` (scopePublished: status published + published_at <= now).
  - `basePrice(): int` = price; `listPrice(): int` = compare_at_price when > price else price; `effectivePrice(): int` = free→0; else min of active sale_price (within sale window) and active Promotion discounts (class_exists check on `Modules\Lms\Models\Promotion`; active where is_active and date window, applies_to all/courses/categories; percent/fixed; min 0); fallback price. `discountPercent(): int` (0 if listPrice<=0 or effective>=list). `isOnSale(): bool`.
  - `completionConditions(): array` (cast array + defaults), `translated(?string $locale = null)` helper.
- `lms_chapters` + `lms_chapter_translations`: chapters id, course_id, position uint default 0, is_published bool default true, timestamps; translations chapter_id, locale, title, description nullable. Model `Chapter` (Translatable title, description): relations course(), lessons() ordered position.
- `lms_lessons` + `lms_lesson_translations`: lessons id, course_id, chapter_id uuid nullable index, type string (`video,text,pdf,audio,live,quiz,assignment,external_link`), position uint default 0, is_published bool default true, is_free_preview bool default false, is_required bool default true, unlock_type string default `immediate` (`immediate,days_after,date,after_previous,combined`), unlock_days uint nullable, unlock_at nullable, unlock_after_lesson_id uuid nullable, duration_seconds uint default 0, media_id uuid nullable (lms_media), thumbnail_media_id nullable, video_url nullable string, external_url nullable string, attachment_media_ids json nullable, downloadable bool default false, quiz_id uuid nullable, assignment_id uuid nullable, live_session_id uuid nullable, settings json nullable, timestamps; translations lesson_id, locale, title, description text nullable, content longtext nullable. Model `Lesson` (Translatable title, description, content): relations course(), chapter(), media() (belongsTo MediaAsset, 'media_id'), quiz(), assignment(), liveSession(); helpers `displayTitle()`, `isPreview(), isAvailableFor(User $user): bool` (unlock conditions checking previous lesson progress), `url()`? leave URL helper optional.
- `lms_media`: uuid id, owner_id uuid index, type string (`video,audio,pdf,image,subtitle`), title, original_name nullable, path string, disk string default `local`, url string nullable, mime_type nullable, size bigint default 0, duration_seconds uint nullable, status string default `uploaded` (`uploaded,queued,processing,ready,failed,deleted`), metadata json nullable, timestamps. Model `MediaAsset`: helpers `isPlayable()`, `url()` (url ?? Storage::disk(disk)->url(path)).
- `lms_course_status_histories`: uuid id, course_id, from_status nullable, to_status, actor_id nullable, note nullable, timestamps. `CourseStatusHistory`.
- `lms_course_revisions`: uuid id, course_id, actor_id nullable, summary nullable, snapshot json, timestamps. `CourseRevision`.

### 4.2 Learning schema (owner: schema-learning)

Migrations prefix `2026_12_29_020000_...` (increments by 100).

- `lms_enrollments`: uuid id, user_id index, course_id index, source string (`order,bundle,subscription,admin,gift`), source_id string nullable, status string default `active` (`active,completed,expired,suspended,revoked`), granted_at timestamp, expires_at nullable, revoked_at nullable, timestamps; index [user_id, course_id], [source, source_id]. Model `Enrollment` with relations user(), course(), scopes active/expired.
- `lms_course_progress`: uuid id, user_id, course_id, progress_percent decimal(5,2) default 0, last_lesson_id uuid nullable, completed_at nullable, timestamps; unique(user_id, course_id). `CourseProgress`.
- `lms_lesson_progress`: uuid id, user_id, course_id, lesson_id, status string default `not_started` (`not_started,in_progress,completed`), progress_seconds uint default 0, duration_seconds uint default 0, percent decimal(5,2) default 0, last_viewed_at nullable, completed_at nullable, timestamps; unique(user_id, lesson_id). `LessonProgress`.
- `lms_notes`: uuid id, user_id, course_id, lesson_id, content text, timestamp_seconds uint nullable, timestamps. `Note`.
- `lms_bookmarks`: uuid id, user_id, course_id, lesson_id, timestamps; unique(user_id, lesson_id). `Bookmark`.
- `lms_quizzes`: uuid id, course_id, lesson_id nullable, title, description text nullable, pass_percent uint default 70, time_limit_minutes uint nullable, max_attempts uint nullable, shuffle_questions bool default false, show_answers bool default true, show_explanation bool default true, is_published bool default true, timestamps. `Quiz`.
- `lms_quiz_questions`: uuid id, quiz_id, type string (`single,multiple,true_false,fill_blank,essay,file_upload`), content text, attachment_media_id nullable, points uint default 1, explanation text nullable, position uint default 0, correct_answers json nullable, timestamps. `QuizQuestion`.
- `lms_quiz_options`: uuid id, question_id, content text, is_correct bool default false, position uint default 0, timestamps. `QuizOption`.
- `lms_quiz_attempts`: uuid id, quiz_id, user_id, course_id, attempt_number uint, status string (`in_progress,submitted,pending_review,graded`), score decimal(8,2) default 0, max_score decimal(8,2) default 0, passed bool nullable, started_at, submitted_at nullable, graded_at nullable, time_spent_seconds uint nullable, timestamps. `QuizAttempt`.
- `lms_quiz_attempt_answers`: uuid id, attempt_id, question_id, answer json nullable, is_correct bool nullable, points_awarded decimal(8,2) nullable, feedback text nullable, timestamps. `QuizAttemptAnswer`.
- `lms_assignments`: uuid id, course_id, lesson_id nullable, title, description longtext nullable, due_at nullable, allow_text bool default true, allow_file bool default true, max_score uint default 100, allow_resubmit bool default false, timestamps. `Assignment`.
- `lms_assignment_submissions`: uuid id, assignment_id, user_id, course_id, attempt_number uint default 1, text_answer longtext nullable, media_id uuid nullable, status string default `submitted` (`submitted,under_review,graded,returned`), score decimal(8,2) nullable, feedback text nullable, submitted_at, graded_at nullable, graded_by uuid nullable, timestamps. `AssignmentSubmission`.
- `lms_live_sessions`: uuid id, course_id, lesson_id nullable, instructor_id, title, description nullable, provider string nullable (`external,zoom,jitsi,google_meet`), join_url nullable, recording_url nullable, starts_at, ends_at, join_opens_minutes uint default 15, attendance_threshold_percent uint default 70, status string default `scheduled` (`scheduled,live,completed,cancelled`), timestamps. `LiveSession`.
- `lms_live_attendances`: uuid id, live_session_id, user_id, joined_at nullable, left_at nullable, duration_seconds uint default 0, status string default `registered` (`registered,attended,partial,absent`), adjusted_by nullable, adjustment_note nullable, timestamps; unique(live_session_id, user_id). `LiveAttendance`.
- `lms_certificate_templates`: uuid id, name, title, body longtext, background_media_id nullable, signature_name nullable, signature_media_id nullable, is_default bool default false, timestamps. `CertificateTemplate`.
- `lms_certificates`: uuid id, user_id, course_id, template_id nullable, certificate_number string unique, issued_at, revoked_at nullable, revoked_reason nullable, data json nullable, timestamps; unique(user_id, course_id). `Certificate`.

### 4.3 Commerce schema (owner: schema-commerce)

Migrations prefix `2026_12_29_030000_...`.

- `lms_payment_methods` + `lms_payment_method_translations`: payment_methods id uuid, driver string, config text nullable (cast `encrypted:array`, hidden), is_active bool default true, position uint default 0, timestamps; translations id, payment_method_id, locale, name, instructions text nullable. `PaymentMethod` helper `setting(string $key): ?string`, `displayName()`, `displayInstructions()`.
- `lms_carts`: uuid id, user_id uuid nullable unique, session_key string nullable index, coupon_code nullable, timestamps. `lms_cart_items`: uuid id, cart_id uuid FK cascade, item_type string (`course,bundle,subscription_plan`), item_id uuid, timestamps; unique(cart_id, item_type, item_id). Models `Cart`, `CartItem`.
- `lms_orders`: uuid id, number string unique, user_id uuid, email nullable, status string default `pending` (`pending,processing,paid,cancelled,partially_refunded,refunded,failed`), currency string(3), exchange_rate decimal(20,8) default 1, subtotal bigint, discount_total bigint default 0, total bigint, base_subtotal bigint, base_discount_total bigint default 0, base_total bigint, coupon_id uuid nullable, coupon_code nullable string, payment_method_id uuid nullable, billing json nullable, notes text nullable, affiliate_id uuid nullable index, affiliate_code nullable string, paid_at nullable, cancelled_at nullable, timestamps. `Order` relations items(), payments(), refunds(), user(), coupon(), paymentMethod(); helpers `isPaid()`, `isRefundable()`, `urlNumber()`.
- `lms_order_items`: uuid id, order_id FK cascade, item_type (`course,bundle,subscription_plan`), item_id uuid, name, price bigint (order currency minor), base_price bigint, discount_amount bigint default 0, total bigint, instructor_id uuid nullable, commission_rate decimal(5,2) default 0, commission_fixed bigint default 0, commission_amount bigint default 0, instructor_earnings bigint default 0, platform_earnings bigint default 0, commission_policy json nullable, timestamps. `OrderItem` helpers item relation resolution (`course()`, etc. optional), `netBase()`.
- `lms_payments`: uuid id, order_id uuid nullable index, subscription_id uuid nullable index, user_id uuid nullable, payment_method_id uuid nullable, gateway string, reference string nullable index, amount bigint, currency string(3), base_amount bigint nullable, exchange_rate decimal(20,8) nullable, status string default `pending` (`pending,processing,succeeded,failed,cancelled,refunded,partially_refunded`), redirect_url string(2048) nullable, expires_at nullable, paid_at nullable, failed_at nullable, metadata json nullable, timestamps; unique/gateway+reference index (nullable acceptable). `Payment` methods `markPaid`, `markFailed`, `markExpired`, isPending/isPaid.
- `lms_payment_events`: uuid id, gateway, external_id, event_type nullable, payload json nullable, status string default `received`, attempts uint default 1, error text nullable, processed_at nullable, timestamps; unique(gateway, external_id). `PaymentEvent`.
- `lms_refunds`: uuid id, order_id, user_id, amount bigint, base_amount bigint, currency string(3), reason text, status string default `requested` (`requested,under_review,approved,processing,completed,rejected,failed`), gateway_refund_id string nullable, notes text nullable, reviewed_by uuid nullable, processed_by uuid nullable, requested_at, reviewed_at nullable, processed_at nullable, completed_at nullable, timestamps. `Refund` + `lms_refund_items` (uuid id, refund_id FK cascade, order_item_id, amount bigint, base_amount bigint, timestamps) `RefundItem` + `lms_refund_histories` (uuid id, refund_id FK cascade, actor_id nullable, from_status nullable, to_status, note nullable, timestamps) `RefundHistory`.
- `lms_wallets`: uuid id, user_id, kind string default `instructor`, pending_balance bigint default 0, available_balance bigint default 0, reserved_balance bigint default 0, paid_balance bigint default 0, timestamps; unique(user_id, kind). `Wallet`.
- `lms_ledger_entries`: uuid id, wallet_id uuid FK, type string, bucket string (`pending,available,reserved,paid`), amount bigint signed, available_at nullable timestamp, reference_type nullable, reference_id nullable, description nullable, actor_id nullable, timestamps; index [reference_type, reference_id], [wallet_id, bucket]. `LedgerEntry` (immutable: model `updating`/`deleting` throw? Use booted guards or leave service discipline; add guard that prevents update/delete).
- `lms_payout_requests`: uuid id, user_id, wallet_id, amount bigint, payout_details json nullable, status string default `requested` (`requested,under_review,approved,processing,paid,rejected,failed,cancelled`), admin_note text nullable, requested_at, reviewed_at nullable, processed_at nullable, paid_at nullable, reviewed_by nullable, processed_by nullable, timestamps. `PayoutRequest` + `lms_payout_histories` (uuid id, payout_request_id FK cascade, actor_id nullable, from_status nullable, to_status, note nullable, timestamps) `PayoutHistory`.

### 4.4 Growth & engagement schema (owner: schema-growth)

Migrations prefix `2026_12_29_040000_...`.

- `lms_coupons`: uuid id, code unique, type (`percent,fixed`), value unsignedBigInteger (percent 0-100 or fixed base minor), min_subtotal bigint default 0, max_discount bigint nullable, usage_limit uint nullable, per_user_limit uint nullable, used_count uint default 0, starts_at nullable, expires_at nullable, is_active bool default true, applies_to string default `all` (`all,courses,categories,instructor`), instructor_id nullable, discount_bearer string default `platform` (`platform,instructor`), first_order_only bool default false, created_by nullable, timestamps; `lms_coupon_courses` (coupon_id, course_id), `lms_coupon_categories` (coupon_id, category_id); `lms_coupon_usages` uuid id, coupon_id, user_id, order_id nullable, discount_amount bigint, timestamps. Models `Coupon`, `CouponUsage`.
- `lms_promotions`: uuid id, name, slug unique, description text nullable, type (`percent,fixed`), value bigint, starts_at, ends_at nullable, is_active bool default true, banner_media_id nullable, content longtext nullable, applies_to string default `all` (`all,courses,categories`), priority int default 0, views_count uint default 0, conversions_count uint default 0, timestamps; `lms_promotion_courses` (promotion_id, course_id), `lms_promotion_categories` (promotion_id, category_id). `Promotion` helper `isActive()`, `discountFor(int $baseAmount): int`.
- `lms_bundles` + `lms_bundle_translations`: bundles id, status string default `draft` (`draft,published`), price bigint, compare_at_price bigint nullable, thumbnail_media_id nullable, position uint default 0, timestamps; translations id, bundle_id, locale, name, slug, description text nullable, meta_title nullable, meta_description nullable; unique(bundle_id, locale), unique(locale, slug); `lms_bundle_courses` (bundle_id, course_id). `Bundle` (Translatable name, slug, description, meta_title, meta_description) helpers `displayName()`, `isPublished()`, `thumbnailUrl()`, `courses()`.
- `lms_subscription_plans` + `lms_subscription_plan_translations`: plans id, is_active bool default true, price bigint, billing_interval string (`month,year`), interval_count uint default 1, is_all_courses bool default false, community_access bool default true, features json nullable, position uint default 0, timestamps; translations id, plan_id, locale, name, slug, description text nullable; unique(plan_id, locale), unique(locale, slug); `lms_subscription_plan_courses` (plan_id, course_id). `SubscriptionPlan` (Translatable name, slug, description) helpers `displayName()`, `isFree? no`, `intervalLabel()`, `courses()`.
- `lms_subscriptions`: uuid id, user_id, plan_id, status string default `pending` (`pending,active,past_due,cancelled,expired`), gateway nullable, gateway_subscription_id nullable, current_period_start nullable, current_period_end nullable, cancel_at_period_end bool default false, cancelled_at nullable, started_at nullable, ends_at nullable, metadata json nullable, timestamps; index [user_id, status]. `Subscription` helpers `isActive()`, `activeOnDate`, `isCurrent()`.
- `lms_affiliates`: uuid id, user_id unique, status string default `pending` (`pending,approved,rejected,suspended`), referral_code unique, commission_rate decimal(5,2) nullable, cookie_days uint nullable, approved_at nullable, rejection_reason nullable, timestamps. `Affiliate`.
- `lms_affiliate_clicks`: uuid id, affiliate_id, course_id nullable, landing_url nullable, ip_hash nullable, user_agent text nullable, timestamps. `AffiliateClick`.
- `lms_affiliate_conversions`: uuid id, affiliate_id, order_id nullable, order_item_id nullable unique, buyer_user_id nullable, commission_rate decimal(5,2), sale_amount bigint, base_sale_amount bigint, commission_amount bigint, status string default `pending` (`pending,approved,rejected,reversed`), timestamps. `AffiliateConversion`.
- `lms_reviews` (class `Review`): uuid id, course_id, user_id, enrollment_id nullable, rating tinyint unsigned, title nullable, comment text nullable, status string default `approved` (`pending,approved,rejected,hidden`), instructor_reply text nullable, replied_at nullable, is_verified bool default true, timestamps; unique(user_id, course_id). `Review`.
- `lms_wishlists`: uuid id, user_id, course_id, timestamps; unique(user_id, course_id). `Wishlist`.
- `lms_discussions`: uuid id, course_id nullable, user_id, title, body text, is_pinned bool default false, is_locked bool default false, status string default `published` (`published,hidden,removed`), timestamps. `Discussion`; `lms_discussion_replies`: uuid id, discussion_id, parent_id nullable, user_id, body text, status string default `published`, is_instructor bool default false, timestamps. `DiscussionReply`.
- `lms_lesson_questions`: uuid id, course_id, lesson_id, user_id, title nullable, body text, status string default `published`, accepted_answer_id uuid nullable, timestamps. `LessonQuestion`; `lms_lesson_answers`: uuid id, question_id, user_id, body text, is_accepted bool default false, status string default `published`, timestamps. `LessonAnswer`.
- `lms_reactions`: uuid id, user_id, reactable_type, reactable_id uuid, type string default `like`, timestamps; unique(user_id, reactable_type, reactable_id). `Reaction`; `lms_follows`: uuid id, user_id, followable_type, followable_id, timestamps; unique. `Follow`; `lms_moderation_reports`: uuid id, reporter_id, reportable_type, reportable_id, reason text, status string default `open` (`open,resolved,dismissed`), resolved_by nullable, note nullable, timestamps. `ModerationReport`.
- `lms_newsletter_subscribers`: uuid id, email unique, locale nullable, subscribed_at, unsubscribed_at nullable, timestamps. `NewsletterSubscriber`.
- `lms_login_histories`: uuid id, user_id, ip nullable, user_agent text nullable, logged_in_at, logged_out_at nullable, timestamps. `LoginHistory`.

## 5. Language / translation notes

- Translatable models use Astrotomic: parent `use HasUuids, Translatable;`, `$translationForeignKey`, `public array $translatedAttributes`; translation model simple `Model` with `$table` + `$fillable`.
- Admin form translation sync: reuse core trait `Digbly\Core\Blog\Http\Controllers\Concerns\SyncsTranslations` (`syncTranslations($model, $translations)`), `Language::formLocales()`.
- Frontend route model binding: resolve translated slugs manually in controllers (`whereHas('translations', fn($q) => $q->where('slug', $slug))` + ensure published for public).
- Only add new lang files; never rewrite existing `lms.php` except an integration pass.

## 6. Testing & quality

- Root suite: `php artisan test` runs `tests/Feature` only. Add module tests under `modules/lms/tests/Feature` with own `phpunit.xml`/`tests/TestCase.php` or add a `<testsuite>` in root phpunit.xml (coordinate with foundation; we will register a `Modules` suite at integration). Feature agents should add tests under `modules/lms/tests/Feature/<Domain>/...` extending `Modules\Lms\Tests\TestCase` (create TestCase similar to ecommerce module's TestCase using Testbench; or root app tests using `Tests\TestCase`). Prefer module Testbench tests mirroring ecommerce module `tests/TestCase.php` + `phpunit.xml`.
- Tests must use `Http::fake` for gateway calls; never hit real APIs.
- Run `vendor/bin/pint --test` (or `vendor/bin/pint` on files you touched) and `php artisan test` (root) / module phpunit where configured. Run `pnpm run build` only if you touched CSS/assets (UI-Public owns build at end).
- Do not commit or run `gh`/git operations — integration handles git.
