<?php

namespace Database\Seeders;

use Barryvdh\DomPDF\Facade\Pdf;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\Menus\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Lms\Actions\MarkOrderPaid;
use Modules\Lms\Actions\PlaceOrder;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\AffiliateClick;
use Modules\Lms\Models\Assignment;
use Modules\Lms\Models\AssignmentSubmission;
use Modules\Lms\Models\Bookmark;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Cart;
use Modules\Lms\Models\CartItem;
use Modules\Lms\Models\Category;
use Modules\Lms\Models\Certificate;
use Modules\Lms\Models\CertificateTemplate;
use Modules\Lms\Models\Chapter;
use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Discussion;
use Modules\Lms\Models\DiscussionReply;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Lesson;
use Modules\Lms\Models\LessonAnswer;
use Modules\Lms\Models\LessonQuestion;
use Modules\Lms\Models\LiveAttendance;
use Modules\Lms\Models\LiveSession;
use Modules\Lms\Models\MediaAsset;
use Modules\Lms\Models\ModerationReport;
use Modules\Lms\Models\NewsletterSubscriber;
use Modules\Lms\Models\Note;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\PaymentMethod;
use Modules\Lms\Models\Promotion;
use Modules\Lms\Models\Quiz;
use Modules\Lms\Models\QuizAttempt;
use Modules\Lms\Models\QuizOption;
use Modules\Lms\Models\QuizQuestion;
use Modules\Lms\Models\Review;
use Modules\Lms\Models\SubscriptionPlan;
use Modules\Lms\Models\Tag;
use Modules\Lms\Models\Wishlist;
use Modules\Lms\Services\Engagement\ReviewService;
use Modules\Lms\Services\Learning\CertificateService;
use Modules\Lms\Services\Learning\ProgressService;
use Modules\Lms\Services\NotificationService;
use Modules\Lms\Services\PayoutService;
use Modules\Lms\Services\WalletService;
use Throwable;

/**
 * Complete, idempotent demo dataset for Course Market: users, instructors,
 * categories, six bilingual courses with chapters/lessons/quizzes/assignments/
 * live sessions, bundles, membership plans, coupons, a promotion, affiliate,
 * paid orders with real enrollments/commissions/notifications, a completed
 * course with certificate, reviews, Q&A, discussions and a payout history.
 *
 * Demo accounts (password: "password"):
 *  - admin@coursemarket.test        (super admin)
 *  - instructor@coursemarket.test   (approved instructor)
 *  - instructor2@coursemarket.test  (approved instructor)
 *  - student@coursemarket.test      (student, completed a course)
 *  - learner@coursemarket.test      (student, bundle + subscription + pending commissions)
 *  - affiliate@coursemarket.test    (approved affiliate)
 */
class LmsDemoSeeder extends Seeder
{
    protected User $admin;

    protected User $instructor1;

    protected User $instructor2;

    protected User $student;

    protected User $student2;

    protected User $affiliateUser;

    protected User $extraStudent;

    protected User $extraStudent2;

    /** @var array<string, Course> */
    protected array $courses = [];

    /** @var array<string, Bundle> */
    protected array $bundles = [];

    /** @var array<string, SubscriptionPlan> */
    protected array $plans = [];

    protected ?MediaAsset $syllabusMedia = null;

    public function run(): void
    {
        $this->seedCurrencies();
        $this->seedUsers();
        $this->call(LmsCatalogDemoSeeder::class);
        $this->seedChildCategories();
        $this->seedCourses();
        $this->seedBundlesAndPlans();
        $this->seedPaymentMethods();
        $this->seedCertificateTemplate();
        $this->seedMarketing();
        $this->seedAffiliates();
        $this->seedOrdersAndLearningData();
        $this->seedPayouts();
        $this->seedCommunityAndEngagement();
        $this->seedNotifications();
        $this->seedMenus();
    }

    protected function ensureModuleEnabled(): void
    {
        try {
            Setting::set('plugin_statuses', ['Lms' => true]);
        } catch (Throwable) {
            // File activator is used by default; the database setting is kept
            // in sync for deployments that switch back to the database activator.
        }
    }

    protected function seedCurrencies(): void
    {
        $this->ensureModuleEnabled();

        $now = now();

        $rows = [
            ['code' => 'VND', 'name' => 'Vietnamese Dong', 'symbol' => '₫', 'decimals' => 0, 'rate' => '25000', 'is_active' => 1],
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'decimals' => 2, 'rate' => '0.92', 'is_active' => 1],
        ];

        foreach ($rows as $row) {
            if (! DB::table('lms_currencies')->where('code', $row['code'])->exists()) {
                DB::table('lms_currencies')->insert($row + [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    protected function seedUsers(): void
    {
        $this->admin = User::query()->firstOrCreate(
            ['email' => 'admin@coursemarket.test'],
            [
                'name' => 'Course Market Admin',
                'password' => 'password',
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ]
        );

        if (! $this->admin->isSuperAdmin()) {
            $this->admin->forceFill(['is_super_admin' => true])->save();
        }

        $this->instructor1 = User::query()->firstOrCreate(
            ['email' => 'instructor@coursemarket.test'],
            ['name' => 'Alex Morgan', 'password' => 'password', 'email_verified_at' => now()]
        );

        $this->instructor2 = User::query()->firstOrCreate(
            ['email' => 'instructor2@coursemarket.test'],
            ['name' => 'Mia Tran', 'password' => 'password', 'email_verified_at' => now()]
        );

        $this->student = User::query()->firstOrCreate(
            ['email' => 'student@coursemarket.test'],
            ['name' => 'Jordan Lee', 'password' => 'password', 'email_verified_at' => now()]
        );

        $this->student2 = User::query()->firstOrCreate(
            ['email' => 'learner@coursemarket.test'],
            ['name' => 'Taylor Nguyen', 'password' => 'password', 'email_verified_at' => now()]
        );

        $this->affiliateUser = User::query()->firstOrCreate(
            ['email' => 'affiliate@coursemarket.test'],
            ['name' => 'Casey Vo', 'password' => 'password', 'email_verified_at' => now()]
        );

        $this->extraStudent = User::query()->firstOrCreate(
            ['email' => 'extra.student@coursemarket.test'],
            ['name' => 'Riley Pham', 'password' => 'password', 'email_verified_at' => now()]
        );

        $this->extraStudent2 = User::query()->firstOrCreate(
            ['email' => 'extra2.student@coursemarket.test'],
            ['name' => 'Morgan Tran', 'password' => 'password', 'email_verified_at' => now()]
        );

        User::query()->firstOrCreate(
            ['email' => 'pending.affiliate@coursemarket.test'],
            ['name' => 'Pending Affiliate', 'password' => 'password', 'email_verified_at' => now()]
        );

        $profiles = [
            [
                'user' => $this->instructor1,
                'slug' => 'alex-morgan',
                'display_name' => 'Alex Morgan',
                'headline' => 'Full-stack engineer & Laravel instructor',
                'bio' => 'Alex has shipped production Laravel applications for over a decade and loves teaching developers to build reliable software step by step.',
                'expertise' => 'Laravel, PHP, JavaScript, software architecture',
                'social_links' => ['website' => 'https://coursemarket.test/alex', 'twitter' => 'https://twitter.com/alexmorgan'],
                'payment_details' => ['bank_name' => 'Demo Bank', 'account_name' => 'Alex Morgan', 'account_number' => '0123456789', 'notes' => 'Demo payout account'],
            ],
            [
                'user' => $this->instructor2,
                'slug' => 'mia-tran',
                'display_name' => 'Mia Tran',
                'headline' => 'Product designer & marketing strategist',
                'bio' => 'Mia helps teams design products people love and grow them with practical, data-informed marketing.',
                'expertise' => 'UI/UX Design, Figma, Digital Marketing, Product Strategy',
                'social_links' => ['website' => 'https://coursemarket.test/mia', 'linkedin' => 'https://linkedin.com/in/miatran'],
                'payment_details' => ['bank_name' => 'Demo Bank', 'account_name' => 'Mia Tran', 'account_number' => '9876543210', 'notes' => 'Demo payout account'],
            ],
        ];

        foreach ($profiles as $profile) {
            InstructorProfile::query()->firstOrCreate(
                ['user_id' => $profile['user']->getKey()],
                [
                    'slug' => $profile['slug'],
                    'display_name' => $profile['display_name'],
                    'headline' => $profile['headline'],
                    'bio' => $profile['bio'],
                    'expertise' => $profile['expertise'],
                    'social_links' => $profile['social_links'],
                    'payment_details' => $profile['payment_details'],
                    'status' => InstructorProfile::STATUS_APPROVED,
                    'submitted_at' => now()->subDays(28),
                    'reviewed_at' => now()->subDays(27),
                    'approved_at' => now()->subDays(27),
                    'rating_avg' => 4.8,
                    'rating_count' => 2,
                ]
            );
        }
    }

    protected function seedChildCategories(): void
    {
        $children = [
            ['parent' => 'development', 'en' => ['name' => 'Web Development', 'slug' => 'web-development', 'description' => 'Frontend and backend web development courses.'], 'vi' => ['name' => 'Phát triển Web', 'slug' => 'phat-trien-web', 'description' => 'Các khóa học phát triển web frontend và backend.']],
            ['parent' => 'design', 'en' => ['name' => 'UI/UX Design', 'slug' => 'ui-ux-design', 'description' => 'User interface and user experience design courses.'], 'vi' => ['name' => 'Thiết kế UI/UX', 'slug' => 'thiet-ke-ui-ux', 'description' => 'Các khóa học thiết kế giao diện và trải nghiệm người dùng.']],
            ['parent' => 'business', 'en' => ['name' => 'Digital Marketing', 'slug' => 'digital-marketing', 'description' => 'Growth, content and digital marketing courses.'], 'vi' => ['name' => 'Digital Marketing', 'slug' => 'digital-marketing', 'description' => 'Các khóa học tăng trưởng, nội dung và tiếp thị số.']],
        ];

        foreach ($children as $index => $child) {
            $parent = Category::query()
                ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $child['parent']))
                ->first();

            $category = Category::query()
                ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $child['en']['slug']))
                ->first();

            if ($category === null) {
                $category = Category::query()->create([
                    'parent_id' => $parent?->getKey(),
                    'position' => $index + 3,
                    'is_active' => true,
                ]);
            }

            foreach (['en', 'vi'] as $locale) {
                $category->translations()->updateOrCreate(
                    ['locale' => $locale],
                    ['locale' => $locale] + $child[$locale]
                );
            }
        }
    }

    protected function categoryId(string $enSlug): ?string
    {
        return Category::query()
            ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $enSlug))
            ->value('id');
    }

    protected function seedCourses(): void
    {
        $video = 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4';
        $audio = 'https://interactive-examples.mdn.mozilla.net/media/cc0-audio/t-rex-roar.mp3';
        $media = $this->syllabusMedia();

        $definitions = [
            'laravel' => [
                'instructor' => $this->instructor1,
                'category' => 'web-development',
                'price' => 12900,
                'compare_at_price' => 19900,
                'sale_price' => null,
                'level' => Course::LEVEL_BEGINNER,
                'duration_minutes' => 780,
                'is_featured' => true,
                'enrollment_count' => 1280,
                'tags' => ['Laravel', 'PHP'],
                'published_days_ago' => 45,
                'en' => [
                    'name' => 'Laravel from Zero to Production',
                    'slug' => 'laravel-from-zero-to-production',
                    'short_description' => 'Build and deploy a complete, production-ready Laravel application from scratch.',
                    'description' => '<p>Learn Laravel the practical way: routing, Eloquent, authentication, testing, queues and deployment. You will build a real project from an empty directory to production.</p><p>Every chapter includes hands-on lessons, downloadable resources, a quiz and an assignment reviewed by your instructor.</p>',
                    'meta_title' => 'Laravel from Zero to Production | Course Market',
                    'meta_description' => 'Build and deploy a production-ready Laravel 12 application step by step.',
                ],
                'vi' => [
                    'name' => 'Laravel từ Zero đến Production',
                    'slug' => 'laravel-tu-zero-den-production',
                    'short_description' => 'Xây dựng và triển khai một ứng dụng Laravel hoàn chỉnh, sẵn sàng cho môi trường thực tế.',
                    'description' => '<p>Học Laravel theo cách thực tế: routing, Eloquent, xác thực, kiểm thử, queue và triển khai. Bạn sẽ xây dựng một dự án thật từ thư mục trống đến production.</p><p>Mỗi chương gồm bài học thực hành, tài liệu tải về, bài kiểm tra và bài tập được giảng viên chấm điểm.</p>',
                    'meta_title' => 'Laravel từ Zero đến Production | Course Market',
                    'meta_description' => 'Xây dựng và triển khai ứng dụng Laravel 12 sẵn sàng production từng bước.',
                ],
                'objectives' => ['Build real Laravel features', 'Design clean database schemas', 'Write automated tests', 'Deploy with confidence'],
                'requirements' => 'Basic PHP knowledge is helpful but not required.',
                'audience' => 'Backend developers and web engineers moving into Laravel.',
                'chapters' => [
                    [
                        'en' => ['title' => 'Getting Started with Laravel', 'description' => 'Project setup, routing and the request lifecycle.'],
                        'vi' => ['title' => 'Bắt đầu với Laravel', 'description' => 'Thiết lập dự án, routing và vòng đời request.'],
                        'lessons' => [
                            ['type' => Lesson::TYPE_VIDEO, 'free' => true, 'duration' => 620, 'video_url' => $video, 'en' => ['title' => 'Welcome & what we will build', 'description' => 'A quick tour of the course project.'], 'vi' => ['title' => 'Chào mừng & những gì chúng ta sẽ xây dựng', 'description' => 'Giới thiệu nhanh về dự án của khóa học.']],
                            ['type' => Lesson::TYPE_TEXT, 'duration' => 0, 'en' => ['title' => 'How a Laravel request works', 'description' => 'Read the architecture overview.', 'content' => '<p>Every Laravel request flows through the HTTP kernel, middleware pipeline, router and controller before returning a response.</p><p>Keep this mental model in mind as we add features throughout the course.</p>'], 'vi' => ['title' => 'Một request Laravel hoạt động như thế nào', 'description' => 'Tìm hiểu tổng quan kiến trúc.', 'content' => '<p>Mỗi request Laravel đi qua HTTP kernel, middleware, router và controller trước khi trả về response.</p><p>Hãy ghi nhớ mô hình này khi chúng ta thêm tính năng trong khóa học.</p>']],
                            ['type' => Lesson::TYPE_PDF, 'duration' => 0, 'media_id' => $media?->getKey(), 'downloadable' => true, 'en' => ['title' => 'Course syllabus (PDF)', 'description' => 'Download the full course outline.'], 'vi' => ['title' => 'Đề cương khóa học (PDF)', 'description' => 'Tải đề cương đầy đủ của khóa học.']],
                            ['type' => Lesson::TYPE_EXTERNAL_LINK, 'duration' => 0, 'external_url' => 'https://laravel.com/docs', 'required' => false, 'en' => ['title' => 'Official Laravel documentation', 'description' => 'Bookmark this reference.'], 'vi' => ['title' => 'Tài liệu Laravel chính thức', 'description' => 'Đánh dấu trang tài liệu tham khảo này.']],
                        ],
                    ],
                    [
                        'en' => ['title' => 'Eloquent & Testing', 'description' => 'Models, relationships, validation and automated tests.'],
                        'vi' => ['title' => 'Eloquent & Kiểm thử', 'description' => 'Model, quan hệ, validation và kiểm thử tự động.'],
                        'lessons' => [
                            ['type' => Lesson::TYPE_VIDEO, 'duration' => 900, 'video_url' => $video, 'en' => ['title' => 'Eloquent relationships in practice', 'description' => 'One-to-many and many-to-many in a real schema.'], 'vi' => ['title' => 'Quan hệ Eloquent trong thực tế', 'description' => 'Quan hệ một-nhiều và nhiều-nhiều với lược đồ thực tế.']],
                            ['type' => Lesson::TYPE_QUIZ, 'duration' => 900, 'quiz' => [
                                'title' => 'Laravel Fundamentals Check',
                                'description' => 'A short check of routing, Eloquent and migrations.',
                                'pass_percent' => 70,
                                'time_limit_minutes' => 10,
                                'max_attempts' => 3,
                                'questions' => [
                                    ['type' => QuizQuestion::TYPE_SINGLE, 'content' => 'Which Artisan command creates a new migration?', 'points' => 1, 'explanation' => 'php artisan make:migration creates a migration file.', 'options' => [['content' => 'php artisan make:migration', 'is_correct' => true], ['content' => 'php artisan db:migrate', 'is_correct' => false], ['content' => 'php artisan new:migration', 'is_correct' => false], ['content' => 'php artisan migrate:make', 'is_correct' => false]]],
                                    ['type' => QuizQuestion::TYPE_MULTIPLE, 'content' => 'Which of these are valid Laravel cache drivers?', 'points' => 1, 'explanation' => 'Laravel ships with database, file, redis, memcached and more.', 'options' => [['content' => 'database', 'is_correct' => true], ['content' => 'redis', 'is_correct' => true], ['content' => 'memcached', 'is_correct' => true], ['content' => 'blade', 'is_correct' => false]]],
                                    ['type' => QuizQuestion::TYPE_TRUE_FALSE, 'content' => 'Eloquent models are active record implementations.', 'points' => 1, 'explanation' => 'Each Eloquent model maps to a database table.', 'options' => [['content' => 'True', 'is_correct' => true], ['content' => 'False', 'is_correct' => false]]],
                                    ['type' => QuizQuestion::TYPE_FILL_BLANK, 'content' => 'Complete the command: php artisan ____ runs database migrations.', 'points' => 1, 'explanation' => 'php artisan migrate runs pending migrations.', 'correct_answers' => ['migrate']],
                                ],
                            ], 'en' => ['title' => 'Knowledge check: Laravel basics', 'description' => 'Pass with 70% to complete the lesson.'], 'vi' => ['title' => 'Kiểm tra kiến thức: Laravel cơ bản', 'description' => 'Đạt 70% để hoàn thành bài học.']],
                            ['type' => Lesson::TYPE_ASSIGNMENT, 'duration' => 0, 'assignment' => [
                                'title' => 'Build a mini Laravel feature',
                                'description' => 'Create a small feature with a migration, model, controller and one feature test. Submit a short summary or a link to your repository.',
                                'due_days' => 14,
                                'allow_text' => true,
                                'allow_file' => true,
                                'max_score' => 100,
                                'allow_resubmit' => true,
                            ], 'en' => ['title' => 'Assignment: Build a mini Laravel feature', 'description' => 'Apply what you learned by building a tested feature.'], 'vi' => ['title' => 'Bài tập: Xây dựng tính năng Laravel nhỏ', 'description' => 'Áp dụng kiến thức bằng cách xây dựng một tính năng có kiểm thử.']],
                            ['type' => Lesson::TYPE_LIVE, 'duration' => 3600, 'live' => [
                                'title' => 'Live Q&A: Deploying Laravel',
                                'description' => 'Bring your deployment questions and follow along with a live walkthrough.',
                                'starts_in_days' => 2,
                                'duration_minutes' => 60,
                                'provider' => 'google_meet',
                                'join_url' => 'https://meet.google.com/abc-defg-hij',
                            ], 'en' => ['title' => 'Live Q&A: Deploying Laravel', 'description' => 'Join the upcoming live session.'], 'vi' => ['title' => 'Hỏi đáp trực tiếp: Triển khai Laravel', 'description' => 'Tham gia buổi học trực tiếp sắp tới.']],
                        ],
                    ],
                ],
            ],
            'figma' => [
                'instructor' => $this->instructor2,
                'category' => 'ui-ux-design',
                'price' => 7900,
                'compare_at_price' => 12900,
                'sale_price' => 5900,
                'sale_starts_at' => now()->subDays(2),
                'sale_ends_at' => now()->addDays(14),
                'level' => Course::LEVEL_ALL,
                'duration_minutes' => 540,
                'is_featured' => true,
                'enrollment_count' => 860,
                'tags' => ['Design', 'Productivity'],
                'published_days_ago' => 30,
                'en' => [
                    'name' => 'Modern UI/UX Design with Figma',
                    'slug' => 'modern-ui-ux-design-with-figma',
                    'short_description' => 'Design clean, accessible interfaces and clickable prototypes in Figma.',
                    'description' => '<p>Go from design principles to a complete, interactive Figma prototype. Learn layout, hierarchy, components, auto layout and usability testing.</p>',
                    'meta_title' => 'Modern UI/UX Design with Figma | Course Market',
                    'meta_description' => 'Design accessible interfaces and prototypes in Figma.',
                ],
                'vi' => [
                    'name' => 'Thiết kế UI/UX hiện đại với Figma',
                    'slug' => 'thiet-ke-ui-ux-hien-dai-voi-figma',
                    'short_description' => 'Thiết kế giao diện đẹp, dễ tiếp cận và nguyên mẫu tương tác trong Figma.',
                    'description' => '<p>Đi từ nguyên tắc thiết kế đến một nguyên mẫu Figma hoàn chỉnh, có thể tương tác. Học bố cục, phân cấp thị giác, component, auto layout và kiểm thử khả dụng.</p>',
                    'meta_title' => 'Thiết kế UI/UX hiện đại với Figma | Course Market',
                    'meta_description' => 'Thiết kế giao diện và nguyên mẫu dễ tiếp cận trong Figma.',
                ],
                'objectives' => ['Apply core UI/UX principles', 'Build reusable Figma components', 'Create clickable prototypes', 'Run simple usability tests'],
                'requirements' => 'A free Figma account.',
                'audience' => 'Designers, product managers and developers who want to design better interfaces.',
                'chapters' => [
                    [
                        'en' => ['title' => 'Design Foundations', 'description' => 'Layout, spacing, typography and color.'],
                        'vi' => ['title' => 'Nền tảng thiết kế', 'description' => 'Bố cục, khoảng cách, typography và màu sắc.'],
                        'lessons' => [
                            ['type' => Lesson::TYPE_VIDEO, 'free' => true, 'duration' => 480, 'video_url' => $video, 'en' => ['title' => 'Thinking in design systems', 'description' => 'Why consistency beats one-off screens.'], 'vi' => ['title' => 'Tư duy theo hệ thống thiết kế', 'description' => 'Vì sao tính nhất quán quan trọng hơn từng màn hình rời rạc.']],
                            ['type' => Lesson::TYPE_TEXT, 'duration' => 0, 'en' => ['title' => 'Visual hierarchy checklist', 'description' => 'A quick checklist before you design any screen.', 'content' => '<p>Use one clear primary action per screen, consistent spacing and a readable type scale. Contrast and alignment guide the eye naturally.</p>'], 'vi' => ['title' => 'Danh sách kiểm tra phân cấp thị giác', 'description' => 'Danh sách kiểm tra nhanh trước khi thiết kế màn hình.', 'content' => '<p>Mỗi màn hình chỉ nên có một hành động chính rõ ràng, khoảng cách nhất quán và thang chữ dễ đọc. Tương phản và căn chỉnh sẽ dẫn dắt ánh nhìn.</p>']],
                            ['type' => Lesson::TYPE_PDF, 'duration' => 0, 'media_id' => $media?->getKey(), 'downloadable' => true, 'en' => ['title' => 'Design checklist (PDF)', 'description' => 'Printable checklist for your projects.'], 'vi' => ['title' => 'Danh sách kiểm tra thiết kế (PDF)', 'description' => 'Danh sách kiểm tra có thể in cho dự án của bạn.']],
                        ],
                    ],
                    [
                        'en' => ['title' => 'Prototyping in Figma', 'description' => 'Components, auto layout and interactive flows.'],
                        'vi' => ['title' => 'Tạo nguyên mẫu trong Figma', 'description' => 'Component, auto layout và luồng tương tác.'],
                        'lessons' => [
                            ['type' => Lesson::TYPE_AUDIO, 'duration' => 420, 'video_url' => $audio, 'en' => ['title' => 'Walkthrough: building a component library', 'description' => 'Listen while you follow along.'], 'vi' => ['title' => 'Hướng dẫn: xây dựng thư viện component', 'description' => 'Nghe và làm theo từng bước.']],
                            ['type' => Lesson::TYPE_QUIZ, 'duration' => 600, 'quiz' => [
                                'title' => 'Design Foundations Check',
                                'description' => 'Check your understanding of layout and prototypes.',
                                'pass_percent' => 70,
                                'time_limit_minutes' => 10,
                                'max_attempts' => 3,
                                'questions' => [
                                    ['type' => QuizQuestion::TYPE_SINGLE, 'content' => 'What helps users find the primary action on a screen fastest?', 'points' => 1, 'explanation' => 'A clear visual hierarchy directs attention to the primary action.', 'options' => [['content' => 'Clear visual hierarchy', 'is_correct' => true], ['content' => 'More colors', 'is_correct' => false], ['content' => 'Smaller text', 'is_correct' => false], ['content' => 'Hiding the button', 'is_correct' => false]]],
                                    ['type' => QuizQuestion::TYPE_TRUE_FALSE, 'content' => 'Accessible contrast matters for readability.', 'points' => 1, 'explanation' => 'Text needs sufficient contrast against its background.', 'options' => [['content' => 'True', 'is_correct' => true], ['content' => 'False', 'is_correct' => false]]],
                                    ['type' => QuizQuestion::TYPE_FILL_BLANK, 'content' => 'Figma components are reusable building ____ for designs.', 'points' => 1, 'explanation' => 'Components are reusable blocks.', 'correct_answers' => ['blocks', 'pieces']],
                                ],
                            ], 'en' => ['title' => 'Knowledge check: design basics', 'description' => 'Show what you know about layout and accessibility.'], 'vi' => ['title' => 'Kiểm tra kiến thức: thiết kế cơ bản', 'description' => 'Thể hiện hiểu biết về bố cục và khả năng tiếp cận.']],
                            ['type' => Lesson::TYPE_ASSIGNMENT, 'duration' => 0, 'assignment' => [
                                'title' => 'Redesign a checkout flow',
                                'description' => 'Redesign a simple checkout flow and explain the key decisions behind your layout and hierarchy.',
                                'due_days' => 10,
                                'allow_text' => true,
                                'allow_file' => true,
                                'max_score' => 100,
                                'allow_resubmit' => true,
                            ], 'en' => ['title' => 'Assignment: Redesign a checkout flow', 'description' => 'Apply the design checklist to a real flow.'], 'vi' => ['title' => 'Bài tập: Thiết kế lại luồng thanh toán', 'description' => 'Áp dụng danh sách kiểm tra vào một luồng thực tế.']],
                            ['type' => Lesson::TYPE_LIVE, 'duration' => 3600, 'live' => [
                                'title' => 'Portfolio review workshop',
                                'description' => 'Recording of our portfolio review workshop.',
                                'starts_in_days' => -5,
                                'duration_minutes' => 60,
                                'provider' => 'google_meet',
                                'join_url' => 'https://meet.google.com/xyz-1234-abc',
                                'recording_url' => $video,
                                'status' => LiveSession::STATUS_COMPLETED,
                            ], 'en' => ['title' => 'Recorded workshop: Portfolio review', 'description' => 'Watch the recording of the workshop.'], 'vi' => ['title' => 'Ghi lại buổi học: Đánh giá portfolio', 'description' => 'Xem bản ghi của buổi học.']],
                        ],
                    ],
                ],
            ],
            'free-web' => [
                'instructor' => $this->instructor1,
                'category' => 'web-development',
                'price' => 0,
                'compare_at_price' => null,
                'level' => Course::LEVEL_BEGINNER,
                'duration_minutes' => 90,
                'is_featured' => false,
                'enrollment_count' => 2400,
                'tags' => ['JavaScript', 'PHP'],
                'published_days_ago' => 60,
                'en' => [
                    'name' => 'Free Intro to Web Development',
                    'slug' => 'free-intro-to-web-development',
                    'short_description' => 'Start your web development journey with this free, beginner-friendly course.',
                    'description' => '<p>A short, free course that explains how websites work, what HTML, CSS and JavaScript do, and how to continue learning with confidence.</p>',
                    'meta_title' => 'Free Intro to Web Development | Course Market',
                    'meta_description' => 'Start learning web development for free.',
                ],
                'vi' => [
                    'name' => 'Nhập môn lập trình web miễn phí',
                    'slug' => 'nhap-mon-lap-trinh-web-mien-phi',
                    'short_description' => 'Bắt đầu hành trình phát triển web với khóa học miễn phí dành cho người mới.',
                    'description' => '<p>Khóa học ngắn miễn phí giải thích cách website hoạt động, HTML, CSS, JavaScript làm gì và cách tiếp tục học tập vững vàng.</p>',
                    'meta_title' => 'Nhập môn lập trình web miễn phí | Course Market',
                    'meta_description' => 'Bắt đầu học phát triển web miễn phí.',
                ],
                'objectives' => ['Understand how the web works', 'Know what HTML, CSS and JS do', 'Choose your next learning step'],
                'requirements' => 'None! This course is for complete beginners.',
                'audience' => 'Beginners exploring web development.',
                'chapters' => [
                    [
                        'en' => ['title' => 'How the web works', 'description' => 'A friendly introduction to the building blocks of websites.'],
                        'vi' => ['title' => 'Cách web hoạt động', 'description' => 'Giới thiệu thân thiện về các thành phần của website.'],
                        'lessons' => [
                            ['type' => Lesson::TYPE_VIDEO, 'free' => true, 'duration' => 300, 'video_url' => $video, 'en' => ['title' => 'What happens when you open a website?', 'description' => 'A tour from browser to server and back.'], 'vi' => ['title' => 'Điều gì xảy ra khi bạn mở một trang web?', 'description' => 'Hành trình từ trình duyệt đến máy chủ và quay lại.']],
                            ['type' => Lesson::TYPE_TEXT, 'duration' => 0, 'en' => ['title' => 'HTML, CSS & JavaScript', 'description' => 'Understand each layer.', 'content' => '<p>HTML structures content, CSS styles it and JavaScript adds interactivity. Every web page is built from these three languages.</p>'], 'vi' => ['title' => 'HTML, CSS & JavaScript', 'description' => 'Hiểu từng lớp cấu thành.', 'content' => '<p>HTML tạo cấu trúc nội dung, CSS định dạng giao diện và JavaScript thêm tương tác. Mọi trang web đều được xây dựng từ ba ngôn ngữ này.</p>']],
                            ['type' => Lesson::TYPE_EXTERNAL_LINK, 'duration' => 0, 'external_url' => 'https://developer.mozilla.org/en-US/docs/Learn', 'required' => false, 'en' => ['title' => 'Continue learning with MDN', 'description' => 'Free, trusted learning resources.'], 'vi' => ['title' => 'Tiếp tục học với MDN', 'description' => 'Tài nguyên học tập miễn phí, đáng tin cậy.']],
                        ],
                    ],
                ],
            ],
            'marketing' => [
                'instructor' => $this->instructor2,
                'category' => 'digital-marketing',
                'price' => 5900,
                'compare_at_price' => 9900,
                'level' => Course::LEVEL_BEGINNER,
                'duration_minutes' => 420,
                'is_featured' => false,
                'enrollment_count' => 640,
                'tags' => ['Marketing', 'Productivity'],
                'published_days_ago' => 20,
                'en' => [
                    'name' => 'Digital Marketing Fundamentals',
                    'slug' => 'digital-marketing-fundamentals',
                    'short_description' => 'Plan campaigns, understand analytics and grow an audience ethically.',
                    'description' => '<p>Learn the fundamentals of modern digital marketing: positioning, content, email, SEO and measuring what works without chasing vanity metrics.</p>',
                    'meta_title' => 'Digital Marketing Fundamentals | Course Market',
                    'meta_description' => 'Plan effective digital marketing campaigns from the ground up.',
                ],
                'vi' => [
                    'name' => 'Những nguyên tắc cơ bản của Digital Marketing',
                    'slug' => 'nguyen-tac-co-ban-cua-digital-marketing',
                    'short_description' => 'Lập kế hoạch chiến dịch, hiểu phân tích số liệu và phát triển cộng đồng một cách có đạo đức.',
                    'description' => '<p>Học những nguyên tắc nền tảng của tiếp thị số hiện đại: định vị, nội dung, email, SEO và đo lường hiệu quả thật sự.</p>',
                    'meta_title' => 'Nguyên tắc cơ bản của Digital Marketing | Course Market',
                    'meta_description' => 'Lập kế hoạch chiến dịch tiếp thị số hiệu quả từ con số 0.',
                ],
                'objectives' => ['Create a marketing plan', 'Write useful content', 'Read analytics dashboards', 'Build an email list'],
                'requirements' => 'No prior marketing experience required.',
                'audience' => 'Founders, marketers and freelancers.',
                'chapters' => [
                    [
                        'en' => ['title' => 'Strategy & Content', 'description' => 'Positioning, audiences and useful content.'],
                        'vi' => ['title' => 'Chiến lược & Nội dung', 'description' => 'Định vị, khán giả và nội dung hữu ích.'],
                        'lessons' => [
                            ['type' => Lesson::TYPE_VIDEO, 'free' => true, 'duration' => 540, 'video_url' => $video, 'en' => ['title' => 'Marketing starts with a clear promise', 'description' => 'Define who you help and how.'], 'vi' => ['title' => 'Tiếp thị bắt đầu từ một lời hứa rõ ràng', 'description' => 'Xác định bạn giúp ai và giúp như thế nào.']],
                            ['type' => Lesson::TYPE_AUDIO, 'duration' => 360, 'video_url' => $audio, 'en' => ['title' => 'Interview: building an audience', 'description' => 'Lessons from a community builder.'], 'vi' => ['title' => 'Phỏng vấn: xây dựng cộng đồng', 'description' => 'Chia sẻ từ một người xây dựng cộng đồng.']],
                            ['type' => Lesson::TYPE_QUIZ, 'duration' => 600, 'quiz' => [
                                'title' => 'Marketing Basics Check',
                                'description' => 'Quick quiz to reinforce the fundamentals.',
                                'pass_percent' => 60,
                                'time_limit_minutes' => 8,
                                'max_attempts' => 3,
                                'questions' => [
                                    ['type' => QuizQuestion::TYPE_SINGLE, 'content' => 'What is the first step of a marketing plan?', 'points' => 1, 'explanation' => 'Start by understanding your audience and their needs.', 'options' => [['content' => 'Understand your audience', 'is_correct' => true], ['content' => 'Pick colors', 'is_correct' => false], ['content' => 'Buy ads', 'is_correct' => false], ['content' => 'Design a logo', 'is_correct' => false]]],
                                    ['type' => QuizQuestion::TYPE_TRUE_FALSE, 'content' => 'Useful content attracts and keeps an audience.', 'points' => 1, 'explanation' => 'Content that solves real problems builds trust.', 'options' => [['content' => 'True', 'is_correct' => true], ['content' => 'False', 'is_correct' => false]]],
                                ],
                            ], 'en' => ['title' => 'Knowledge check: marketing basics', 'description' => 'Confirm the core ideas.'], 'vi' => ['title' => 'Kiểm tra kiến thức: tiếp thị cơ bản', 'description' => 'Củng cố các ý tưởng cốt lõi.']],
                            ['type' => Lesson::TYPE_ASSIGNMENT, 'duration' => 0, 'assignment' => [
                                'title' => 'Draft a campaign brief',
                                'description' => 'Write a one-page campaign brief: audience, promise, channel and how you will measure success.',
                                'due_days' => 12,
                                'allow_text' => true,
                                'allow_file' => false,
                                'max_score' => 100,
                                'allow_resubmit' => true,
                            ], 'en' => ['title' => 'Assignment: Draft a campaign brief', 'description' => 'Turn the fundamentals into a clear plan.'], 'vi' => ['title' => 'Bài tập: Lập đề cương chiến dịch', 'description' => 'Biến kiến thức nền tảng thành một kế hoạch rõ ràng.']],
                        ],
                    ],
                ],
            ],
            'javascript' => [
                'instructor' => $this->instructor1,
                'category' => 'web-development',
                'price' => 6900,
                'compare_at_price' => 11900,
                'level' => Course::LEVEL_INTERMEDIATE,
                'duration_minutes' => 600,
                'is_featured' => true,
                'enrollment_count' => 520,
                'tags' => ['JavaScript', 'PHP'],
                'published_days_ago' => 12,
                'en' => [
                    'name' => 'JavaScript Essentials for Web Apps',
                    'slug' => 'javascript-essentials-for-web-apps',
                    'short_description' => 'Modern JavaScript patterns for interactive, reliable web applications.',
                    'description' => '<p>Strengthen your JavaScript fundamentals: modules, async/await, the DOM, events and clean architecture for interactive interfaces.</p>',
                    'meta_title' => 'JavaScript Essentials for Web Apps | Course Market',
                    'meta_description' => 'Modern JavaScript patterns for production web applications.',
                ],
                'vi' => [
                    'name' => 'JavaScript thiết yếu cho ứng dụng web',
                    'slug' => 'javascript-thiet-yeu-cho-ung-dung-web',
                    'short_description' => 'Các mẫu JavaScript hiện đại cho ứng dụng web tương tác, đáng tin cậy.',
                    'description' => '<p>Củng cố nền tảng JavaScript: module, async/await, DOM, sự kiện và kiến trúc sạch cho giao diện tương tác.</p>',
                    'meta_title' => 'JavaScript thiết yếu cho ứng dụng web | Course Market',
                    'meta_description' => 'Các mẫu JavaScript hiện đại cho ứng dụng web thực tế.',
                ],
                'objectives' => ['Write modern JavaScript modules', 'Handle async data safely', 'Build interactive UI components', 'Avoid common bugs'],
                'requirements' => 'Basic HTML/CSS knowledge.',
                'audience' => 'Developers who know some JavaScript and want to level up.',
                'chapters' => [
                    [
                        'en' => ['title' => 'Modern JavaScript', 'description' => 'Modules, async patterns and the DOM.'],
                        'vi' => ['title' => 'JavaScript hiện đại', 'description' => 'Module, async và DOM.'],
                        'lessons' => [
                            ['type' => Lesson::TYPE_VIDEO, 'free' => true, 'duration' => 720, 'video_url' => $video, 'en' => ['title' => 'Variables, modules and clean functions', 'description' => 'Organise code so it stays easy to maintain.'], 'vi' => ['title' => 'Biến, module và hàm sạch', 'description' => 'Tổ chức mã nguồn để dễ bảo trì lâu dài.']],
                            ['type' => Lesson::TYPE_TEXT, 'duration' => 0, 'en' => ['title' => 'Async/await and error handling', 'description' => 'Read the patterns and examples.', 'content' => '<p>Use async/await for readable asynchronous code and always handle failures with try/catch or explicit error states.</p>'], 'vi' => ['title' => 'Async/await và xử lý lỗi', 'description' => 'Đọc các mẫu và ví dụ.', 'content' => '<p>Sử dụng async/await để viết mã bất đồng bộ dễ đọc và luôn xử lý lỗi bằng try/catch hoặc trạng thái lỗi rõ ràng.</p>']],
                            ['type' => Lesson::TYPE_QUIZ, 'duration' => 600, 'quiz' => [
                                'title' => 'JavaScript Essentials Check',
                                'description' => 'Test your JavaScript foundations.',
                                'pass_percent' => 70,
                                'time_limit_minutes' => 10,
                                'max_attempts' => 3,
                                'questions' => [
                                    ['type' => QuizQuestion::TYPE_SINGLE, 'content' => 'Which keyword declares a block-scoped variable?', 'points' => 1, 'explanation' => 'let and const are block-scoped; var is function-scoped.', 'options' => [['content' => 'let', 'is_correct' => true], ['content' => 'var', 'is_correct' => false], ['content' => 'global', 'is_correct' => false], ['content' => 'function', 'is_correct' => false]]],
                                    ['type' => QuizQuestion::TYPE_MULTIPLE, 'content' => 'Which are valid ways to handle async results?', 'points' => 1, 'explanation' => 'Promises and async/await both model asynchronous results.', 'options' => [['content' => 'Promises', 'is_correct' => true], ['content' => 'async/await', 'is_correct' => true], ['content' => 'for loop only', 'is_correct' => false], ['content' => 'JSON.parse', 'is_correct' => false]]],
                                ],
                            ], 'en' => ['title' => 'Knowledge check: JavaScript basics', 'description' => 'Check your understanding.'], 'vi' => ['title' => 'Kiểm tra kiến thức: JavaScript cơ bản', 'description' => 'Kiểm tra mức độ hiểu của bạn.']],
                            ['type' => Lesson::TYPE_ASSIGNMENT, 'duration' => 0, 'assignment' => [
                                'title' => 'Build an interactive todo component',
                                'description' => 'Build a small interactive component and handle empty, loading and error states.',
                                'due_days' => 14,
                                'allow_text' => true,
                                'allow_file' => true,
                                'max_score' => 100,
                                'allow_resubmit' => true,
                            ], 'en' => ['title' => 'Assignment: Interactive component', 'description' => 'Practise state and events with a small component.'], 'vi' => ['title' => 'Bài tập: Component tương tác', 'description' => 'Thực hành state và sự kiện với một component nhỏ.']],
                            ['type' => Lesson::TYPE_EXTERNAL_LINK, 'duration' => 0, 'external_url' => 'https://javascript.info', 'required' => false, 'en' => ['title' => 'Extra reading: javascript.info', 'description' => 'Deepen your JavaScript knowledge.'], 'vi' => ['title' => 'Đọc thêm: javascript.info', 'description' => 'Mở rộng kiến thức JavaScript của bạn.']],
                        ],
                    ],
                ],
            ],
            'product' => [
                'instructor' => $this->instructor2,
                'category' => 'business',
                'price' => 7900,
                'compare_at_price' => 12900,
                'level' => Course::LEVEL_ADVANCED,
                'duration_minutes' => 420,
                'is_featured' => false,
                'enrollment_count' => 310,
                'tags' => ['Marketing', 'Productivity'],
                'published_days_ago' => 8,
                'en' => [
                    'name' => 'Product Management & Growth Strategy',
                    'slug' => 'product-management-growth-strategy',
                    'short_description' => 'Discover customer problems, prioritise outcomes and build a repeatable growth engine.',
                    'description' => '<p>Learn how product teams choose the right problems, validate solutions, define metrics and run experiments that compound over time.</p>',
                    'meta_title' => 'Product Management & Growth Strategy | Course Market',
                    'meta_description' => 'Prioritise product outcomes and build repeatable growth loops.',
                ],
                'vi' => [
                    'name' => 'Quản trị sản phẩm & Chiến lược tăng trưởng',
                    'slug' => 'quan-tri-san-pham-va-chien-luoc-tang-truong',
                    'short_description' => 'Khám phá vấn đề của khách hàng, ưu tiên kết quả và xây dựng động lực tăng trưởng bền vững.',
                    'description' => '<p>Học cách đội ngũ sản phẩm chọn đúng vấn đề, kiểm chứng giải pháp, xác định chỉ số và chạy thử nghiệm tạo hiệu ứng cộng hưởng.</p>',
                    'meta_title' => 'Quản trị sản phẩm & Chiến lược tăng trưởng | Course Market',
                    'meta_description' => 'Ưu tiên kết quả sản phẩm và xây dựng vòng lặp tăng trưởng.',
                ],
                'objectives' => ['Map customer problems', 'Define meaningful metrics', 'Prioritise with confidence', 'Design growth experiments'],
                'requirements' => 'Experience working with products or teams is helpful.',
                'audience' => 'Product managers, founders and senior team members.',
                'chapters' => [
                    [
                        'en' => ['title' => 'Discovery & Strategy', 'description' => 'Find the right problem before building.'],
                        'vi' => ['title' => 'Khám phá & Chiến lược', 'description' => 'Tìm đúng vấn đề trước khi xây dựng.'],
                        'lessons' => [
                            ['type' => Lesson::TYPE_VIDEO, 'free' => true, 'duration' => 600, 'video_url' => $video, 'en' => ['title' => 'Outcomes over outputs', 'description' => 'Focus on customer results instead of feature counts.'], 'vi' => ['title' => 'Kết quả thay vì đầu ra', 'description' => 'Tập trung vào kết quả khách hàng thay vì đếm tính năng.']],
                            ['type' => Lesson::TYPE_TEXT, 'duration' => 0, 'en' => ['title' => 'A practical prioritisation scorecard', 'description' => 'Use the same framework in your next planning session.', 'content' => '<p>Score each opportunity by reach, impact, confidence and effort. Revisit the numbers as you learn more from customers.</p>'], 'vi' => ['title' => 'Thẻ điểm ưu tiên thực tế', 'description' => 'Áp dụng khung này trong buổi lập kế hoạch tiếp theo.', 'content' => '<p>Chấm điểm từng cơ hội theo phạm vi tiếp cận, tác động, độ tin cậy và công sức. Cập nhật lại khi bạn học thêm từ khách hàng.</p>']],
                            ['type' => Lesson::TYPE_ASSIGNMENT, 'duration' => 0, 'assignment' => [
                                'title' => 'Write a one-page product brief',
                                'description' => 'Describe a customer problem, the outcome you want and how you will measure it.',
                                'due_days' => 14,
                                'allow_text' => true,
                                'allow_file' => false,
                                'max_score' => 100,
                                'allow_resubmit' => true,
                            ], 'en' => ['title' => 'Assignment: One-page product brief', 'description' => 'Turn discovery notes into a clear brief.'], 'vi' => ['title' => 'Bài tập: Đề án sản phẩm một trang', 'description' => 'Chuyển ghi chú khám phá thành đề án rõ ràng.']],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($definitions as $key => $definition) {
            $this->courses[$key] = $this->upsertCourse($key, $definition);
        }
    }

    protected function upsertCourse(string $key, array $definition): Course
    {
        $existing = Course::query()
            ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $definition['en']['slug']))
            ->first();

        $attributes = [
            'instructor_id' => $definition['instructor']->getKey(),
            'category_id' => $this->categoryId($definition['category']),
            'status' => Course::STATUS_PUBLISHED,
            'level' => $definition['level'],
            'language' => 'en',
            'price' => $definition['price'],
            'compare_at_price' => $definition['compare_at_price'] ?? null,
            'sale_price' => $definition['sale_price'] ?? null,
            'sale_starts_at' => $definition['sale_starts_at'] ?? null,
            'sale_ends_at' => $definition['sale_ends_at'] ?? null,
            'duration_minutes' => $definition['duration_minutes'],
            'requirements' => $definition['requirements'],
            'audience' => $definition['audience'],
            'objectives' => $definition['objectives'],
            'completion_conditions' => ['complete_lessons' => true, 'pass_quizzes' => true, 'submit_assignments' => true],
            'access_duration_days' => null,
            'is_featured' => $definition['is_featured'],
            'enrollment_count' => $definition['enrollment_count'] ?? 0,
            'submitted_at' => now()->subDays(($definition['published_days_ago'] ?? 10) + 3),
            'approved_at' => now()->subDays(($definition['published_days_ago'] ?? 10) + 1),
            'published_at' => now()->subDays($definition['published_days_ago'] ?? 10),
        ];

        $course = $existing ?? new Course;
        $course->fill($attributes);
        $course->save();

        foreach (['en', 'vi'] as $locale) {
            $translation = $definition[$locale];
            $course->translations()->updateOrCreate(
                ['locale' => $locale],
                [
                    'locale' => $locale,
                    'name' => $translation['name'],
                    'slug' => $translation['slug'],
                    'short_description' => $translation['short_description'] ?? null,
                    'description' => $translation['description'] ?? null,
                    'meta_title' => $translation['meta_title'] ?? null,
                    'meta_description' => $translation['meta_description'] ?? null,
                ]
            );
        }

        if (! empty($definition['tags'])) {
            $tagIds = [];
            foreach ($definition['tags'] as $tagName) {
                $tag = Tag::query()->firstOrCreate(['slug' => Str::slug($tagName)], ['name' => $tagName]);
                $tagIds[] = $tag->getKey();
            }
            $course->tags()->sync($tagIds);
        }

        $this->upsertCurriculum($course, $definition['chapters']);

        return $course->fresh(['translations']);
    }

    protected function upsertCurriculum(Course $course, array $chapters): void
    {
        $lessonPosition = 0;

        foreach ($chapters as $chapterIndex => $chapterDefinition) {
            $chapter = Chapter::query()->updateOrCreate(
                ['course_id' => $course->getKey(), 'position' => $chapterIndex],
                ['is_published' => true]
            );

            foreach (['en', 'vi'] as $locale) {
                $chapter->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'locale' => $locale,
                        'title' => $chapterDefinition[$locale]['title'],
                        'description' => $chapterDefinition[$locale]['description'] ?? null,
                    ]
                );
            }

            foreach ($chapterDefinition['lessons'] as $lessonDefinition) {
                $position = $lessonPosition++;
                $type = $lessonDefinition['type'];

                $attributes = [
                    'chapter_id' => $chapter->getKey(),
                    'type' => $type,
                    'position' => $position,
                    'is_published' => true,
                    'is_free_preview' => (bool) ($lessonDefinition['free'] ?? false),
                    'is_required' => $lessonDefinition['required'] ?? true,
                    'unlock_type' => Lesson::UNLOCK_IMMEDIATE,
                    'duration_seconds' => (int) ($lessonDefinition['duration'] ?? 0),
                    'media_id' => $lessonDefinition['media_id'] ?? null,
                    'video_url' => $lessonDefinition['video_url'] ?? null,
                    'external_url' => $lessonDefinition['external_url'] ?? null,
                    'downloadable' => (bool) ($lessonDefinition['downloadable'] ?? false),
                ];

                $lesson = Lesson::query()->updateOrCreate(
                    ['course_id' => $course->getKey(), 'position' => $position],
                    $attributes
                );

                foreach (['en', 'vi'] as $locale) {
                    $lessonTranslation = $lessonDefinition[$locale];
                    $lesson->translations()->updateOrCreate(
                        ['locale' => $locale],
                        [
                            'locale' => $locale,
                            'title' => $lessonTranslation['title'],
                            'description' => $lessonTranslation['description'] ?? null,
                            'content' => $lessonTranslation['content'] ?? null,
                        ]
                    );
                }

                if ($type === Lesson::TYPE_QUIZ && ! empty($lessonDefinition['quiz'])) {
                    $quiz = $this->upsertQuiz($course, $lessonDefinition['quiz']);
                    $lesson->update(['quiz_id' => $quiz->getKey()]);
                }

                if ($type === Lesson::TYPE_ASSIGNMENT && ! empty($lessonDefinition['assignment'])) {
                    $assignment = $this->upsertAssignment($course, $lessonDefinition['assignment']);
                    $lesson->update(['assignment_id' => $assignment->getKey()]);
                }

                if ($type === Lesson::TYPE_LIVE && ! empty($lessonDefinition['live'])) {
                    $live = $this->upsertLiveSession($course, $lessonDefinition['live']);
                    $lesson->update(['live_session_id' => $live->getKey()]);
                }
            }
        }
    }

    protected function upsertQuiz(Course $course, array $definition): Quiz
    {
        $quiz = Quiz::query()->updateOrCreate(
            ['course_id' => $course->getKey(), 'title' => $definition['title']],
            [
                'description' => $definition['description'] ?? null,
                'pass_percent' => $definition['pass_percent'] ?? 70,
                'time_limit_minutes' => $definition['time_limit_minutes'] ?? null,
                'max_attempts' => $definition['max_attempts'] ?? null,
                'shuffle_questions' => $definition['shuffle_questions'] ?? false,
                'show_answers' => true,
                'show_explanation' => true,
                'is_published' => true,
            ]
        );

        foreach ($definition['questions'] ?? [] as $index => $questionDefinition) {
            $question = QuizQuestion::query()->updateOrCreate(
                ['quiz_id' => $quiz->getKey(), 'position' => $index],
                [
                    'type' => $questionDefinition['type'],
                    'content' => $questionDefinition['content'],
                    'points' => $questionDefinition['points'] ?? 1,
                    'explanation' => $questionDefinition['explanation'] ?? null,
                    'correct_answers' => $questionDefinition['correct_answers'] ?? null,
                ]
            );

            foreach ($questionDefinition['options'] ?? [] as $optionIndex => $option) {
                QuizOption::query()->updateOrCreate(
                    ['question_id' => $question->getKey(), 'position' => $optionIndex],
                    [
                        'content' => $option['content'],
                        'is_correct' => (bool) $option['is_correct'],
                    ]
                );
            }
        }

        return $quiz;
    }

    protected function upsertAssignment(Course $course, array $definition): Assignment
    {
        return Assignment::query()->updateOrCreate(
            ['course_id' => $course->getKey(), 'title' => $definition['title']],
            [
                'description' => $definition['description'] ?? null,
                'due_at' => now()->addDays($definition['due_days'] ?? 14),
                'allow_text' => $definition['allow_text'] ?? true,
                'allow_file' => $definition['allow_file'] ?? true,
                'max_score' => $definition['max_score'] ?? 100,
                'allow_resubmit' => $definition['allow_resubmit'] ?? true,
            ]
        );
    }

    protected function upsertLiveSession(Course $course, array $definition): LiveSession
    {
        $startsAt = now()->addDays($definition['starts_in_days'] ?? 2)->setTime(18, 0);
        $endsAt = $startsAt->copy()->addMinutes($definition['duration_minutes'] ?? 60);

        return LiveSession::query()->updateOrCreate(
            ['course_id' => $course->getKey(), 'title' => $definition['title']],
            [
                'instructor_id' => $course->instructor_id,
                'description' => $definition['description'] ?? null,
                'provider' => $definition['provider'] ?? 'google_meet',
                'join_url' => $definition['join_url'] ?? null,
                'recording_url' => $definition['recording_url'] ?? null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'join_opens_minutes' => 15,
                'attendance_threshold_percent' => 70,
                'status' => $definition['status'] ?? LiveSession::STATUS_SCHEDULED,
            ]
        );
    }

    protected function syllabusMedia(): ?MediaAsset
    {
        if ($this->syllabusMedia !== null) {
            return $this->syllabusMedia;
        }

        $path = 'lms/media/demo/course-syllabus.pdf';

        try {
            if (! Storage::disk('local')->exists($path)) {
                $pdf = Pdf::loadHTML('<h1>Course Syllabus</h1><p>Welcome to your Course Market demo course. Follow each chapter in order, complete the quiz and submit the assignment to earn your certificate.</p>')->output();
                Storage::disk('local')->put($path, $pdf);
            }

            $this->syllabusMedia = MediaAsset::query()->updateOrCreate(
                ['path' => $path],
                [
                    'owner_id' => $this->instructor1->getKey(),
                    'type' => MediaAsset::TYPE_PDF,
                    'title' => 'Demo course syllabus',
                    'original_name' => 'course-syllabus.pdf',
                    'disk' => 'local',
                    'mime_type' => 'application/pdf',
                    'size' => (int) Storage::disk('local')->size($path),
                    'status' => MediaAsset::STATUS_READY,
                ]
            );
        } catch (Throwable) {
            $this->syllabusMedia = null;
        }

        return $this->syllabusMedia;
    }

    protected function seedBundlesAndPlans(): void
    {
        $bundles = [
            'web-starter' => [
                'slug' => 'web-development-starter-bundle',
                'vi_slug' => 'bo-khoi-dau-phat-trien-web',
                'price' => 14900,
                'compare_at_price' => 19800,
                'courses' => ['laravel', 'javascript', 'free-web'],
                'en' => ['name' => 'Web Development Starter Bundle', 'description' => 'Everything you need to start building modern web applications: Laravel, JavaScript and a free beginner orientation.'],
                'vi' => ['name' => 'Bộ khởi đầu phát triển Web', 'description' => 'Mọi thứ bạn cần để bắt đầu xây dựng ứng dụng web hiện đại: Laravel, JavaScript và khóa nhập môn miễn phí.'],
            ],
            'design-growth' => [
                'slug' => 'design-marketing-growth-bundle',
                'vi_slug' => 'bo-thiet-ke-va-tang-truong-marketing',
                'price' => 9900,
                'compare_at_price' => 13800,
                'courses' => ['figma', 'marketing'],
                'en' => ['name' => 'Design & Marketing Growth Bundle', 'description' => 'Design better products and market them with confidence. Save when you buy both courses together.'],
                'vi' => ['name' => 'Bộ thiết kế & tăng trưởng Marketing', 'description' => 'Thiết kế sản phẩm tốt hơn và tiếp thị chúng tự tin hơn. Tiết kiệm khi mua cả hai khóa học.'],
            ],
        ];

        foreach ($bundles as $key => $definition) {
            $bundle = Bundle::query()
                ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $definition['slug']))
                ->first();

            $bundle ??= new Bundle;
            $bundle->fill([
                'status' => Bundle::STATUS_PUBLISHED,
                'price' => $definition['price'],
                'compare_at_price' => $definition['compare_at_price'],
                'position' => $bundle->position ?? 0,
            ]);
            $bundle->save();

            $bundle->translations()->updateOrCreate(['locale' => 'en'], [
                'locale' => 'en',
                'name' => $definition['en']['name'],
                'slug' => $definition['slug'],
                'description' => $definition['en']['description'],
                'meta_title' => $definition['en']['name'].' | Course Market',
                'meta_description' => $definition['en']['description'],
            ]);
            $bundle->translations()->updateOrCreate(['locale' => 'vi'], [
                'locale' => 'vi',
                'name' => $definition['vi']['name'],
                'slug' => $definition['vi_slug'],
                'description' => $definition['vi']['description'],
            ]);

            $courseIds = collect($definition['courses'])->map(fn ($courseKey) => $this->courses[$courseKey]->getKey())->all();
            $bundle->courses()->sync($courseIds);
            $this->bundles[$key] = $bundle->fresh();
        }

        $plans = [
            'all-access' => [
                'slug' => 'all-access-monthly',
                'vi_slug' => 'truy-cap-toan-bo-hang-thang',
                'price' => 2990,
                'interval' => SubscriptionPlan::INTERVAL_MONTH,
                'is_all_courses' => true,
                'courses' => [],
                'features' => ['Unlimited access to every course', 'New courses included', 'Cancel anytime'],
                'en' => ['name' => 'All Access Monthly', 'description' => 'Unlimited access to the entire course library, plus new courses as they launch.'],
                'vi' => ['name' => 'Truy cập toàn bộ hàng tháng', 'description' => 'Truy cập không giới hạn toàn bộ thư viện khóa học, bao gồm các khóa học mới ra mắt.'],
            ],
            'design-pro' => [
                'slug' => 'design-pro-monthly',
                'vi_slug' => 'thiet-ke-chuyen-nghiep-hang-thang',
                'price' => 1290,
                'interval' => SubscriptionPlan::INTERVAL_MONTH,
                'is_all_courses' => false,
                'courses' => ['figma'],
                'features' => ['Access to design courses', 'Member community', 'Cancel anytime'],
                'en' => ['name' => 'Design Pro Monthly', 'description' => 'Focus on design with access to our design courses and member community.'],
                'vi' => ['name' => 'Thiết kế chuyên nghiệp hàng tháng', 'description' => 'Tập trung vào thiết kế với quyền truy cập các khóa học thiết kế và cộng đồng thành viên.'],
            ],
        ];

        foreach ($plans as $key => $definition) {
            $plan = SubscriptionPlan::query()
                ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $definition['slug']))
                ->first();

            $plan ??= new SubscriptionPlan;
            $plan->fill([
                'is_active' => true,
                'price' => $definition['price'],
                'billing_interval' => $definition['interval'],
                'interval_count' => 1,
                'is_all_courses' => $definition['is_all_courses'],
                'community_access' => true,
                'features' => $definition['features'],
                'position' => $plan->position ?? 0,
            ]);
            $plan->save();

            $plan->translations()->updateOrCreate(['locale' => 'en'], [
                'locale' => 'en',
                'name' => $definition['en']['name'],
                'slug' => $definition['slug'],
                'description' => $definition['en']['description'],
            ]);
            $plan->translations()->updateOrCreate(['locale' => 'vi'], [
                'locale' => 'vi',
                'name' => $definition['vi']['name'],
                'slug' => $definition['vi_slug'],
                'description' => $definition['vi']['description'],
            ]);

            $courseIds = collect($definition['courses'])->map(fn ($courseKey) => $this->courses[$courseKey]->getKey())->all();
            $plan->courses()->sync($courseIds);
            $this->plans[$key] = $plan->fresh();
        }
    }

    protected function seedPaymentMethods(): void
    {
        $methods = [
            ['driver' => 'stripe', 'name' => 'Stripe', 'instructions' => 'Pay securely by card via Stripe Checkout. Add your Stripe test or live keys in the admin panel to enable it.', 'vi_instructions' => 'Thanh toán an toàn bằng thẻ qua Stripe Checkout. Nhập khóa Stripe test hoặc live trong trang quản trị để kích hoạt.'],
            ['driver' => 'paypal', 'name' => 'PayPal', 'instructions' => 'Pay with your PayPal account. Add your PayPal API credentials in the admin panel to enable it.', 'vi_instructions' => 'Thanh toán bằng tài khoản PayPal. Nhập thông tin API PayPal trong trang quản trị để kích hoạt.'],
        ];

        foreach ($methods as $index => $methodDefinition) {
            $method = PaymentMethod::query()->firstOrCreate(
                ['driver' => $methodDefinition['driver']],
                [
                    'config' => $methodDefinition['driver'] === 'stripe'
                        ? ['secret' => 'sk_test_replace_with_your_key', 'webhook_secret' => 'whsec_replace_with_your_secret']
                        : ['client_id' => 'replace-with-paypal-client-id', 'secret' => 'replace-with-paypal-secret', 'webhook_id' => 'replace-with-paypal-webhook-id', 'mode' => 'sandbox'],
                    'is_active' => true,
                    'position' => $index,
                ]
            );

            $method->translations()->updateOrCreate(['locale' => 'en'], [
                'locale' => 'en',
                'name' => $methodDefinition['name'],
                'instructions' => $methodDefinition['instructions'],
            ]);
            $method->translations()->updateOrCreate(['locale' => 'vi'], [
                'locale' => 'vi',
                'name' => $methodDefinition['name'],
                'instructions' => $methodDefinition['vi_instructions'],
            ]);
        }
    }

    protected function seedCertificateTemplate(): void
    {
        CertificateTemplate::query()->firstOrCreate(
            ['name' => 'Course Market Default'],
            [
                'title' => 'Certificate of Completion',
                'body' => 'This certifies that :student has successfully completed :course, taught by :instructor, on :date. Certificate ID: :number.',
                'signature_name' => 'Course Market Team',
                'is_default' => true,
            ]
        );
    }

    protected function seedMarketing(): void
    {
        $coupons = [
            [
                'code' => 'WELCOME20',
                'type' => Coupon::TYPE_PERCENT,
                'value' => 20,
                'min_subtotal' => 0,
                'max_discount' => 5000,
                'usage_limit' => 500,
                'per_user_limit' => 1,
                'applies_to' => Coupon::APPLIES_TO_ALL,
                'discount_bearer' => Coupon::BEARER_PLATFORM,
                'first_order_only' => false,
            ],
            [
                'code' => 'LAUNCH15',
                'type' => Coupon::TYPE_FIXED,
                'value' => 1500,
                'min_subtotal' => 3000,
                'max_discount' => null,
                'usage_limit' => 200,
                'per_user_limit' => 2,
                'applies_to' => Coupon::APPLIES_TO_ALL,
                'discount_bearer' => Coupon::BEARER_PLATFORM,
                'first_order_only' => false,
            ],
            [
                'code' => 'ALEX10',
                'type' => Coupon::TYPE_PERCENT,
                'value' => 10,
                'min_subtotal' => 0,
                'max_discount' => 3000,
                'usage_limit' => 100,
                'per_user_limit' => 1,
                'applies_to' => Coupon::APPLIES_TO_INSTRUCTOR,
                'instructor_id' => $this->instructor1->getKey(),
                'discount_bearer' => Coupon::BEARER_INSTRUCTOR,
                'first_order_only' => false,
            ],
        ];

        foreach ($coupons as $definition) {
            Coupon::query()->updateOrCreate(
                ['code' => $definition['code']],
                $definition + [
                    'starts_at' => now()->subDay(),
                    'expires_at' => now()->addDays($definition['code'] === 'ALEX10' ? 60 : 90),
                    'is_active' => true,
                    'created_by' => $definition['code'] === 'ALEX10' ? $this->instructor1->getKey() : $this->admin->getKey(),
                ]
            );
        }

        $promotion = Promotion::query()->updateOrCreate(
            ['slug' => 'new-year-skills-boost'],
            [
                'name' => 'New Year Skills Boost',
                'description' => 'Save 20% on selected web development courses this month.',
                'type' => Promotion::TYPE_PERCENT,
                'value' => 20,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addDays(30),
                'is_active' => true,
                'applies_to' => Promotion::APPLIES_TO_COURSES,
                'priority' => 10,
                'views_count' => 128,
                'conversions_count' => 9,
                'content' => '<p>Start the year with a new skill. For a limited time, get 20% off selected web development courses. Discount applies automatically at checkout.</p>',
            ]
        );

        $promotion->courses()->sync([
            $this->courses['laravel']->getKey(),
            $this->courses['javascript']->getKey(),
        ]);
    }

    protected function seedAffiliates(): void
    {
        Affiliate::query()->firstOrCreate(
            ['user_id' => $this->affiliateUser->getKey()],
            [
                'status' => Affiliate::STATUS_APPROVED,
                'referral_code' => 'CASEY10',
                'commission_rate' => 10,
                'cookie_days' => 30,
                'approved_at' => now()->subDays(10),
            ]
        );

        $pendingUser = User::query()->where('email', 'pending.affiliate@coursemarket.test')->first();

        if ($pendingUser !== null) {
            Affiliate::query()->firstOrCreate(
                ['user_id' => $pendingUser->getKey()],
                [
                    'status' => Affiliate::STATUS_PENDING,
                    'referral_code' => 'PENDING7',
                ]
            );
        }

        $affiliate = Affiliate::query()->where('user_id', $this->affiliateUser->getKey())->first();

        if ($affiliate !== null && $affiliate->clicks()->count() === 0) {
            foreach (range(1, 6) as $index) {
                AffiliateClick::query()->create([
                    'affiliate_id' => $affiliate->getKey(),
                    'course_id' => $this->courses['laravel']->getKey(),
                    'landing_url' => route('frontend.affiliate.redirect', ['code' => $affiliate->referral_code], false),
                    'ip_hash' => hash('sha256', 'demo-visitor-'.$index.'-'.config('app.key')),
                    'user_agent' => 'Mozilla/5.0 (Course Market demo visitor '.$index.')',
                ]);
            }
        }
    }

    protected function seedOrdersAndLearningData(): void
    {
        // 1. Free course: free order, completion, certificate.
        $freeOrder = $this->seedPaidOrder($this->student, [
            ['course', $this->courses['free-web']->getKey()],
        ], ['demo_key' => 'demo-order-free-intro']);

        $freeLessons = Lesson::query()
            ->where('course_id', $this->courses['free-web']->getKey())
            ->where('is_published', true)
            ->where('is_required', true)
            ->orderBy('position')
            ->get();

        $progress = app(ProgressService::class);

        if ($freeOrder !== null) {
            foreach ($freeLessons as $lesson) {
                try {
                    $progress->markLessonComplete($this->student, $lesson);
                } catch (Throwable) {
                    // Keep seeding even if a lesson rule changes in the future.
                }
            }

            if (! Certificate::query()->where('user_id', $this->student->getKey())->where('course_id', $this->courses['free-web']->getKey())->exists()) {
                try {
                    app(CertificateService::class)->issue($this->student, $this->courses['free-web']);
                } catch (Throwable) {
                }
            }
        }

        // 2. Paid course with coupon, resume progress, note, bookmark, submission and quiz attempt.
        $this->seedPaidOrder($this->student, [
            ['course', $this->courses['laravel']->getKey()],
        ], [
            'demo_key' => 'demo-order-course-laravel',
            'coupon_code' => 'WELCOME20',
        ]);

        $laravelLessons = Lesson::query()
            ->where('course_id', $this->courses['laravel']->getKey())
            ->where('is_published', true)
            ->orderBy('position')
            ->get()
            ->values();

        $firstVideo = $laravelLessons->firstWhere('type', Lesson::TYPE_VIDEO);
        $textLesson = $laravelLessons->firstWhere('type', Lesson::TYPE_TEXT);

        if ($firstVideo !== null) {
            try {
                $progress->record($this->student, $firstVideo, ['current_time' => 620, 'duration' => 620]);
            } catch (Throwable) {
            }

            Bookmark::query()->firstOrCreate([
                'user_id' => $this->student->getKey(),
                'lesson_id' => $firstVideo->getKey(),
            ], ['course_id' => $this->courses['laravel']->getKey()]);

            Note::query()->firstOrCreate([
                'user_id' => $this->student->getKey(),
                'lesson_id' => $firstVideo->getKey(),
                'content' => 'Remember: middleware runs before the controller. Revisit at 03:20 for the request lifecycle diagram.',
            ], [
                'course_id' => $this->courses['laravel']->getKey(),
                'timestamp_seconds' => 200,
            ]);
        }

        if ($textLesson !== null) {
            try {
                $progress->markLessonComplete($this->student, $textLesson);
            } catch (Throwable) {
            }
        }

        $laravelAssignment = Assignment::query()->where('course_id', $this->courses['laravel']->getKey())->first();

        if ($laravelAssignment !== null) {
            AssignmentSubmission::query()->firstOrCreate(
                ['assignment_id' => $laravelAssignment->getKey(), 'user_id' => $this->student->getKey(), 'attempt_number' => 1],
                [
                    'course_id' => $this->courses['laravel']->getKey(),
                    'text_answer' => 'I built a small feature with a migration, model, controller and a feature test. The test asserts the index route returns the expected records.',
                    'status' => AssignmentSubmission::STATUS_SUBMITTED,
                    'submitted_at' => now()->subDay(),
                ]
            );
        }

        $laravelQuiz = Quiz::query()->where('course_id', $this->courses['laravel']->getKey())->first();

        if ($laravelQuiz !== null) {
            QuizAttempt::query()->updateOrCreate(
                ['quiz_id' => $laravelQuiz->getKey(), 'user_id' => $this->student->getKey(), 'attempt_number' => 1],
                [
                    'course_id' => $this->courses['laravel']->getKey(),
                    'status' => QuizAttempt::STATUS_GRADED,
                    'score' => 4,
                    'max_score' => 4,
                    'passed' => true,
                    'started_at' => now()->subDays(2),
                    'submitted_at' => now()->subDays(2)->addMinutes(4),
                    'graded_at' => now()->subDays(2)->addMinutes(4),
                    'time_spent_seconds' => 245,
                ]
            );
        }

        // 3. Bundle purchase with affiliate attribution (learner@).
        $this->seedPaidOrder($this->student2, [
            ['bundle', $this->bundles['web-starter']->getKey()],
        ], [
            'demo_key' => 'demo-order-bundle-learner',
            'affiliate_code' => 'CASEY10',
            'gateway' => 'paypal',
        ]);

        // 4. Subscription plan purchase (learner@).
        $this->seedPaidOrder($this->student2, [
            ['subscription_plan', $this->plans['design-pro']->getKey()],
        ], ['demo_key' => 'demo-order-plan-learner']);

        // 5. Marketing course purchase (affiliate@).
        $this->seedPaidOrder($this->affiliateUser, [
            ['course', $this->courses['marketing']->getKey()],
        ], ['demo_key' => 'demo-order-course-marketing']);

        // 6. Extra purchase before release so instructor 1 has an available balance.
        $this->seedPaidOrder($this->extraStudent, [
            ['course', $this->courses['javascript']->getKey()],
        ], ['demo_key' => 'demo-order-course-javascript-extra']);

        // Release pending commissions now that the hold period has elapsed.
        // Skip on reseeds so the recent pending commission demo stays visible.
        if (! DB::table('lms_payout_requests')->exists()) {
            try {
                app(WalletService::class)->releaseDuePending(now()->addDays(30));
            } catch (Throwable) {
            }
        }

        // Submission graded for learner@ on the design course.
        $designSubmission = AssignmentSubmission::query()->where('user_id', $this->student2->getKey())->where('course_id', $this->courses['figma']->getKey())->first();
        $designAssignment = Assignment::query()->where('course_id', $this->courses['figma']->getKey())->first();

        if ($designAssignment !== null) {
            AssignmentSubmission::query()->updateOrCreate(
                ['assignment_id' => $designAssignment->getKey(), 'user_id' => $this->student2->getKey(), 'attempt_number' => 1],
                [
                    'course_id' => $this->courses['figma']->getKey(),
                    'text_answer' => 'I simplified the checkout to one column, grouped payment details and added a clear order summary with a single primary button.',
                    'status' => AssignmentSubmission::STATUS_GRADED,
                    'score' => 92,
                    'feedback' => 'Excellent hierarchy and clear justification of your design decisions. Great work!',
                    'submitted_at' => now()->subDays(4),
                    'graded_at' => now()->subDays(2),
                    'graded_by' => $this->instructor2->getKey(),
                ]
            );
        }

        // Attendance for the completed design workshop.
        $completedLive = LiveSession::query()->where('course_id', $this->courses['figma']->getKey())->where('status', LiveSession::STATUS_COMPLETED)->first();

        if ($completedLive !== null) {
            LiveAttendance::query()->firstOrCreate(
                ['live_session_id' => $completedLive->getKey(), 'user_id' => $this->student2->getKey()],
                [
                    'joined_at' => $completedLive->starts_at,
                    'left_at' => $completedLive->ends_at,
                    'duration_seconds' => 3500,
                    'status' => LiveAttendance::STATUS_ATTENDED,
                ]
            );
        }

        // Wishlist entries.
        Wishlist::query()->firstOrCreate(['user_id' => $this->student->getKey(), 'course_id' => $this->courses['figma']->getKey()]);
        Wishlist::query()->firstOrCreate(['user_id' => $this->student2->getKey(), 'course_id' => $this->courses['product']->getKey()]);

        // Reviews through the real service so aggregates and notifications are consistent.
        $reviews = [
            [$this->student, 'laravel', 5, 'Exactly what I needed', 'Clear explanations, a realistic project and assignments that actually made me think.'],
            [$this->student, 'free-web', 5, 'Great starting point', 'A short and friendly introduction. I finished it in one afternoon and earned my first certificate!'],
            [$this->student2, 'laravel', 4, 'Practical and well structured', 'Loved the testing chapter. A few lessons could be a little shorter, but overall excellent.'],
            [$this->student2, 'figma', 5, 'Helped me redesign our checkout', 'The design system lessons changed how I work in Figma. The feedback on my assignment was very helpful.'],
            [$this->affiliateUser, 'marketing', 5, 'Practical marketing without fluff', 'A solid overview with frameworks I can apply this week.'],
        ];

        foreach ($reviews as [$reviewer, $courseKey, $rating, $title, $comment]) {
            $course = $this->courses[$courseKey];

            if (Review::query()->where('user_id', $reviewer->getKey())->where('course_id', $course->getKey())->exists()) {
                continue;
            }

            try {
                app(ReviewService::class)->create((string) $reviewer->getKey(), (string) $course->getKey(), [
                    'rating' => $rating,
                    'title' => $title,
                    'comment' => $comment,
                ]);
            } catch (Throwable) {
            }
        }

        // Instructor reply on a review.
        $replyReview = Review::query()->where('course_id', $this->courses['laravel']->getKey())->where('rating', 4)->first();

        if ($replyReview !== null && blank($replyReview->instructor_reply)) {
            $replyReview->update([
                'instructor_reply' => 'Thank you for the detailed feedback — I will review that chapter and tighten the pacing.',
                'replied_at' => now()->subDays(1),
            ]);
        }

        // Extra student purchases course 1 after release to keep instructor pending balance visible.
        $this->seedPaidOrder($this->extraStudent2, [
            ['course', $this->courses['laravel']->getKey()],
        ], ['demo_key' => 'demo-order-course-laravel-extra2']);
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $items
     * @param  array<string, mixed>  $options
     */
    protected function seedPaidOrder(User $user, array $items, array $options = []): ?Order
    {
        $demoKey = (string) ($options['demo_key'] ?? 'demo-order');

        if (Order::query()->where('user_id', $user->getKey())->where('notes', $demoKey)->exists()) {
            return Order::query()->where('user_id', $user->getKey())->where('notes', $demoKey)->first();
        }

        try {
            $cart = Cart::query()->firstOrCreate(['user_id' => $user->getKey()]);
            $cart->items()->delete();
            $cart->update(['coupon_code' => $options['coupon_code'] ?? null]);

            foreach ($items as [$type, $id]) {
                CartItem::query()->create([
                    'cart_id' => $cart->getKey(),
                    'item_type' => $type,
                    'item_id' => $id,
                ]);
            }

            $gateway = (string) ($options['gateway'] ?? 'stripe');
            $method = PaymentMethod::query()->where('driver', $gateway)->first();
            $methodId = $method?->getKey();

            $order = app(PlaceOrder::class)->handle($user, $cart, [
                'currency' => 'USD',
                'payment_method_id' => $methodId,
                'coupon_code' => $options['coupon_code'] ?? null,
                'affiliate_code' => $options['affiliate_code'] ?? null,
                'notes' => $demoKey,
                'billing' => ['name' => $user->name, 'email' => $user->email],
            ]);

            $cart->items()->delete();
            $cart->update(['coupon_code' => null]);

            if ((int) $order->total > 0) {
                Payment::query()->create([
                    'order_id' => $order->getKey(),
                    'user_id' => $user->getKey(),
                    'payment_method_id' => $methodId,
                    'gateway' => $gateway,
                    'reference' => 'DEMO-'.strtoupper(Str::random(12)),
                    'amount' => (int) $order->total,
                    'currency' => $order->currency,
                    'base_amount' => (int) $order->base_total,
                    'exchange_rate' => $order->exchange_rate,
                    'status' => Payment::STATUS_PENDING,
                    'metadata' => ['seeded' => true],
                ]);
            }

            app(MarkOrderPaid::class)->handle($order);

            return $order->fresh();
        } catch (Throwable $exception) {
            if (app()->runningInConsole()) {
                $this->command?->warn('Demo order skipped ('.$demoKey.'): '.$exception->getMessage());
            }

            return null;
        }
    }

    protected function seedPayouts(): void
    {
        $wallets = app(WalletService::class);
        $payouts = app(PayoutService::class);

        $wallet = $wallets->walletFor((string) $this->instructor1->getKey(), 'instructor');

        if ($wallet->available_balance < 5000) {
            return;
        }

        if (DB::table('lms_payout_requests')->where('user_id', $this->instructor1->getKey())->exists()) {
            return;
        }

        try {
            $paid = $payouts->request($this->instructor1, 6000);
            $payouts->transition($paid, 'under_review', (string) $this->admin->getKey(), 'Verified payout details.');
            $payouts->transition($paid->fresh(), 'approved', (string) $this->admin->getKey());
            $payouts->transition($paid->fresh(), 'processing', (string) $this->admin->getKey(), 'Bank transfer initiated.');
            $payouts->transition($paid->fresh(), 'paid', (string) $this->admin->getKey(), 'Transfer completed.');

            $pending = $payouts->request($this->instructor1, 5000);
        } catch (Throwable) {
            // Minimum/balance rules may differ after admin customisation; skip demo payouts safely.
        }
    }

    protected function seedCommunityAndEngagement(): void
    {
        $laravel = $this->courses['laravel'];
        $lesson = Lesson::query()->where('course_id', $laravel->getKey())->orderBy('position')->first();

        if ($lesson !== null) {
            $question = LessonQuestion::query()->firstOrCreate(
                [
                    'course_id' => $laravel->getKey(),
                    'lesson_id' => $lesson->getKey(),
                    'user_id' => $this->student->getKey(),
                ],
                [
                    'title' => 'How do middleware groups work?',
                    'body' => 'I understand route middleware, but how are the `web` middleware group and priority handled in a real request?',
                    'status' => LessonQuestion::STATUS_PUBLISHED,
                ]
            );

            $answer = LessonAnswer::query()->firstOrCreate(
                ['question_id' => $question->getKey(), 'user_id' => $this->instructor1->getKey()],
                [
                    'body' => 'Great question! The `web` group wraps things like sessions and CSRF, and runs before your route middleware. Check the lesson at 03:20 for the full diagram.',
                    'is_accepted' => true,
                    'status' => LessonAnswer::STATUS_PUBLISHED,
                ]
            );

            if ($question->accepted_answer_id === null) {
                $question->update(['accepted_answer_id' => $answer->getKey()]);
            }
        }

        $discussion = Discussion::query()->firstOrCreate(
            [
                'course_id' => $laravel->getKey(),
                'user_id' => $this->student->getKey(),
                'title' => 'Share your assignment ideas!',
            ],
            [
                'body' => 'What mini feature are you building for the assignment? I am thinking about a small bookmarks API — would love to hear your ideas.',
                'status' => Discussion::STATUS_PUBLISHED,
                'is_pinned' => true,
            ]
        );

        DiscussionReply::query()->firstOrCreate(
            ['discussion_id' => $discussion->getKey(), 'user_id' => $this->instructor1->getKey()],
            [
                'body' => 'A bookmarks API is a great choice — it covers migrations, authentication and testing. Keep it small and focus on clean tests.',
                'status' => Discussion::STATUS_PUBLISHED,
                'is_instructor' => true,
            ]
        );

        $discussion2 = Discussion::query()->firstOrCreate(
            [
                'course_id' => $laravel->getKey(),
                'user_id' => $this->student2->getKey(),
                'title' => 'Best way to deploy for a small project?',
            ],
            [
                'body' => 'Any recommendations for a simple, low-cost deployment setup for a small Laravel app?',
                'status' => Discussion::STATUS_PUBLISHED,
            ]
        );

        if (! ModerationReport::query()->where('reportable_type', Discussion::class)->where('reportable_id', $discussion2->getKey())->exists()) {
            ModerationReport::query()->create([
                'reporter_id' => $this->affiliateUser->getKey(),
                'reportable_type' => Discussion::class,
                'reportable_id' => $discussion2->getKey(),
                'reason' => 'Demo report: possible spam content in the discussion (sample for moderation queue).',
                'status' => ModerationReport::STATUS_OPEN,
            ]);
        }

        NewsletterSubscriber::query()->updateOrCreate(
            ['email' => $this->student->email],
            ['locale' => 'en', 'subscribed_at' => now()->subDays(5), 'unsubscribed_at' => null]
        );
    }

    protected function seedNotifications(): void
    {
        $notifications = app(NotificationService::class);

        try {
            $notifications->send((string) $this->student->getKey(), 'account.registered', ['site' => 'Course Market'], null);
            $notifications->send((string) $this->student->getKey(), 'course.completed', ['course' => $this->courses['free-web']->displayName()], lms_route('student.courses.index'));
            $notifications->send((string) $this->student2->getKey(), 'subscription.renewing', ['plan' => $this->plans['design-pro']->displayName(), 'date' => now()->addDays(7)->format('M j, Y')], lms_route('student.subscription.index'));
        } catch (Throwable) {
            // Notifications are best-effort during seeding.
        }
    }

    protected function seedMenus(): void
    {
        // Add Bundles and Pricing to the main menu without duplicating items.
        $menu = Menu::query()->firstOrCreate(['name' => 'Main Menu']);

        $entries = [
            ['label' => 'Bundles', 'vi' => 'Gói khóa học', 'link' => '/bundles', 'order' => 2],
            ['label' => 'Courses', 'vi' => 'Khóa học', 'link' => '/courses', 'order' => 0],
            ['label' => 'Instructors', 'vi' => 'Giảng viên', 'link' => '/instructors', 'order' => 1],
            ['label' => 'Pricing', 'vi' => 'Bảng giá', 'link' => '/pricing', 'order' => 3],
            ['label' => 'Blog', 'vi' => 'Bài viết', 'link' => '/blog', 'order' => 4],
        ];

        foreach ($entries as $entry) {
            $item = $menu->items()->firstOrCreate(
                ['parent_id' => null, 'box_key' => 'custom', 'link' => $entry['link']],
                ['target' => '_self', 'is_home' => false, 'display_order' => $entry['order']]
            );

            $item->translations()->updateOrCreate(['locale' => 'en'], ['label' => $entry['label']]);
            $item->translations()->updateOrCreate(['locale' => 'vi'], ['label' => $entry['vi']]);
        }
    }
}
