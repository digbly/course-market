<?php

namespace App\Console\Commands\Demo;

use Digbly\Core\Enums\PageStatus;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Models\ThemeSidebar;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Brand settings, navigation menus, landing home page, static pages and
 * sidebar widgets in English and Vietnamese.
 */
trait SeedsPublicSite
{
    protected function seedPublicSite(): void
    {
        $this->seedSettings();
        $this->seedMenus();
        $this->seedHomePage();
        $this->seedPages();
        $this->seedSidebar();
    }

    protected function seedSettings(): void
    {
        Setting::set('sitename', 'Course Market');
        Setting::set('language', 'en');
        Setting::set('multiple_language', 'prefix');

        if (Schema::hasTable('settings')) {
            Setting::locale('en')->set('title', 'Course Market');
            Setting::locale('en')->set('description', 'Learn practical, career-ready skills from expert instructors.');
            Setting::locale('vi')->set('title', 'Course Market');
            Setting::locale('vi')->set('description', 'Học kỹ năng thực tế, sẵn sàng cho công việc từ các giảng viên chuyên môn.');
        }

        $theme = [
            'announcement' => [
                'en' => 'New skills for a new season — explore fresh courses every week.',
                'vi' => 'Kỹ năng mới cho mùa mới — khám phá khóa học mới mỗi tuần.',
            ],
            'email' => 'hello@coursemarket.test',
            'phone' => '+1 (555) 010-2030',
            'address' => [
                'en' => '123 Learning Way, Suite 400, San Francisco, CA',
                'vi' => '123 Learning Way, Suite 400, San Francisco, CA',
            ],
            'hero_eyebrow' => [
                'en' => 'The learning marketplace for curious minds',
                'vi' => 'Chợ khóa học dành cho những người ham học hỏi',
            ],
            'hero_title' => [
                'en' => 'Learn new skills with courses you will actually finish',
                'vi' => 'Học kỹ năng mới với những khóa học bạn sẽ hoàn thành trọn vẹn',
            ],
            'hero_subtitle' => [
                'en' => 'Practical, expert-led courses with lifetime access, flexible schedules and a supportive community.',
                'vi' => 'Khóa học thực tế từ chuyên gia với quyền truy cập trọn đời, lịch học linh hoạt và cộng đồng hỗ trợ nhiệt tình.',
            ],
            'footer_text' => [
                'en' => 'Learn practical, career-ready skills from expert instructors around the world.',
                'vi' => 'Học kỹ năng thực tế, sẵn sàng cho công việc từ các giảng viên chuyên môn trên toàn thế giới.',
            ],
            'footer_note' => [
                'en' => 'All rights reserved.',
                'vi' => 'Bảo lưu mọi quyền.',
            ],
            'newsletter_title' => [
                'en' => 'Get new courses and learning tips in your inbox',
                'vi' => 'Nhận khóa học mới và mẹo học tập qua email',
            ],
            'newsletter_description' => [
                'en' => 'Join our newsletter for fresh course picks, study guides and exclusive offers.',
                'vi' => 'Đăng ký bản tin để nhận khóa học mới, tài liệu học tập và ưu đãi độc quyền.',
            ],
        ];

        foreach ($theme as $key => $value) {
            try {
                theme_setting()->set($key, $this->localized($value));
            } catch (Throwable) {
                // Theme settings table may not exist during partial installs.
            }
        }
    }

    /**
     * @param  array{en: string, vi: string}|string  $value
     */
    protected function localized(array|string $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        $locale = app()->getLocale();

        return $value[$locale] ?? $value['en'];
    }

    protected function seedMenus(): void
    {
        $main = $this->menu('Main Menu', [
            'en' => [
                ['label' => 'Courses', 'link' => '/courses'],
                ['label' => 'Bundles', 'link' => '/bundles'],
                ['label' => 'Instructors', 'link' => '/instructors'],
                ['label' => 'Pricing', 'link' => '/pricing'],
                ['label' => 'Blog', 'link' => '/blog'],
            ],
            'vi' => [
                ['label' => 'Khóa học', 'link' => '/courses'],
                ['label' => 'Gói khóa học', 'link' => '/bundles'],
                ['label' => 'Giảng viên', 'link' => '/instructors'],
                ['label' => 'Bảng giá', 'link' => '/pricing'],
                ['label' => 'Bài viết', 'link' => '/blog'],
            ],
        ]);

        $footerCompany = $this->menu('Footer — Company', [
            'en' => [
                ['label' => 'About', 'link' => '/about'],
                ['label' => 'Contact', 'link' => '/contact'],
                ['label' => 'Blog', 'link' => '/blog'],
            ],
            'vi' => [
                ['label' => 'Giới thiệu', 'link' => '/about'],
                ['label' => 'Liên hệ', 'link' => '/contact'],
                ['label' => 'Bài viết', 'link' => '/blog'],
            ],
        ]);

        $footerStudent = $this->menu('Footer — Students', [
            'en' => [
                ['label' => 'Courses', 'link' => '/courses'],
                ['label' => 'Bundles', 'link' => '/bundles'],
                ['label' => 'Instructors', 'link' => '/instructors'],
                ['label' => 'Pricing', 'link' => '/pricing'],
                ['label' => 'Verify a certificate', 'link' => '/certificates/verify'],
            ],
            'vi' => [
                ['label' => 'Khóa học', 'link' => '/courses'],
                ['label' => 'Gói khóa học', 'link' => '/bundles'],
                ['label' => 'Giảng viên', 'link' => '/instructors'],
                ['label' => 'Bảng giá', 'link' => '/pricing'],
                ['label' => 'Xác thực chứng chỉ', 'link' => '/certificates/verify'],
            ],
        ]);

        $footerInstructor = $this->menu('Footer — Instructors', [
            'en' => [
                ['label' => 'Become an instructor', 'link' => '/instructor/apply'],
                ['label' => 'Instructor dashboard', 'link' => '/instructor'],
            ],
            'vi' => [
                ['label' => 'Trở thành giảng viên', 'link' => '/instructor/apply'],
                ['label' => 'Bảng điều khiển giảng viên', 'link' => '/instructor'],
            ],
        ]);

        $footerPolicy = $this->menu('Footer — Policies', [
            'en' => [
                ['label' => 'Privacy policy', 'link' => '/privacy'],
                ['label' => 'Terms of service', 'link' => '/terms'],
                ['label' => 'Refund policy', 'link' => '/refund-policy'],
            ],
            'vi' => [
                ['label' => 'Chính sách bảo mật', 'link' => '/privacy'],
                ['label' => 'Điều khoản dịch vụ', 'link' => '/terms'],
                ['label' => 'Chính sách hoàn tiền', 'link' => '/refund-policy'],
            ],
        ]);

        Setting::set('nav_location', [
            'primary' => $main->getKey(),
            'footer_company' => $footerCompany->getKey(),
            'footer_student' => $footerStudent->getKey(),
            'footer_instructor' => $footerInstructor->getKey(),
            'footer_policy' => $footerPolicy->getKey(),
        ]);
    }

    /**
     * @param  array{en: array<int, array{label: string, link: string}>, vi: array<int, array{label: string, link: string}>}  $items
     */
    protected function menu(string $name, array $items): Menu
    {
        $menu = Menu::query()->firstOrCreate(['name' => $name]);

        foreach ($items['en'] as $index => $item) {
            $menuItem = $menu->items()->updateOrCreate(
                ['parent_id' => null, 'box_key' => 'custom', 'link' => $item['link']],
                [
                    'target' => '_self',
                    'is_home' => $item['link'] === '/',
                    'display_order' => $index,
                ]
            );

            $menuItem->translations()->updateOrCreate(
                ['locale' => 'en'],
                ['label' => $item['label']]
            );

            $viItem = $items['vi'][$index] ?? $item;
            $menuItem->translations()->updateOrCreate(
                ['locale' => 'vi'],
                ['label' => $viItem['label']]
            );
        }

        return $menu;
    }

    protected function seedHomePage(): void
    {
        $page = Page::query()
            ->whereHas('translations', fn ($query) => $query->where('slug', 'home'))
            ->first();

        if ($page === null) {
            $page = Page::query()->create([
                'status' => PageStatus::Published,
                'template' => 'landing',
            ]);
        }

        $page->update(['status' => PageStatus::Published, 'template' => 'landing']);

        $page->translations()->updateOrCreate(
            ['locale' => 'en'],
            [
                'title' => 'Home',
                'slug' => 'home',
                'description' => 'Learn practical, career-ready skills from expert instructors.',
                'content' => null,
            ]
        );

        $page->translations()->updateOrCreate(
            ['locale' => 'vi'],
            [
                'title' => 'Trang chủ',
                'slug' => 'trang-chu',
                'description' => 'Học kỹ năng thực tế, sẵn sàng cho công việc từ các giảng viên chuyên môn.',
                'content' => null,
            ]
        );

        $blocks = [
            [
                'block' => 'hero',
                'label' => ['en' => 'Hero', 'vi' => 'Khối mở đầu'],
                'data' => [
                    'title' => 'Learn new skills with courses you will actually finish',
                    'description' => 'Practical, expert-led courses with lifetime access, flexible schedules and a supportive community.',
                ],
                'fields' => [
                    'vi' => [
                        'title' => 'Học kỹ năng mới với những khóa học bạn sẽ hoàn thành trọn vẹn',
                        'description' => 'Khóa học thực tế từ chuyên gia với quyền truy cập trọn đời, lịch học linh hoạt và cộng đồng hỗ trợ nhiệt tình.',
                    ],
                ],
            ],
            [
                'block' => 'featured_categories',
                'label' => ['en' => 'Featured categories', 'vi' => 'Danh mục nổi bật'],
                'data' => ['limit' => 8],
                'fields' => [
                    'vi' => [
                        'title' => 'Khám phá theo danh mục',
                        'description' => 'Tìm lộ trình phù hợp với mục tiêu của bạn, từ lập trình, thiết kế đến kinh doanh và ngoại ngữ.',
                    ],
                ],
            ],
            [
                'block' => 'courses_bestselling',
                'label' => ['en' => 'Bestselling courses', 'vi' => 'Khóa học bán chạy'],
                'data' => ['limit' => 8],
                'fields' => [
                    'vi' => [
                        'title' => 'Khóa học bán chạy',
                        'description' => 'Những khóa học được học viên yêu thích và mang lại kết quả thực sự.',
                    ],
                ],
            ],
            [
                'block' => 'courses_top_rated',
                'label' => ['en' => 'Top rated courses', 'vi' => 'Khóa học đánh giá cao'],
                'data' => ['limit' => 8],
                'fields' => [
                    'vi' => [
                        'title' => 'Khóa học đánh giá cao',
                        'description' => 'Được học viên yêu mến nhờ nội dung rõ ràng, sâu sắc và hỗ trợ tận tình.',
                    ],
                ],
            ],
            [
                'block' => 'bundles',
                'label' => ['en' => 'Bundles', 'vi' => 'Gói khóa học'],
                'data' => [
                    'title' => 'Save more with course bundles',
                    'description' => 'Get several related courses together at one lower price.',
                    'limit' => 3,
                ],
                'fields' => [
                    'vi' => [
                        'title' => 'Tiết kiệm hơn với gói khóa học',
                        'description' => 'Sở hữu nhiều khóa học liên quan cùng lúc với mức giá ưu đãi hơn.',
                    ],
                ],
            ],
            [
                'block' => 'featured_instructors',
                'label' => ['en' => 'Featured instructors', 'vi' => 'Giảng viên nổi bật'],
                'data' => ['limit' => 4],
                'fields' => [
                    'vi' => [
                        'title' => 'Học từ những người giỏi nhất',
                        'description' => 'Gặp gỡ các giảng viên mang kinh nghiệm thực tế vào từng bài học.',
                    ],
                ],
            ],
            [
                'block' => 'benefits',
                'label' => ['en' => 'Benefits', 'vi' => 'Lợi ích'],
                'data' => [],
                'fields' => [
                    'vi' => [
                        'title' => 'Vì sao học viên chọn chúng tôi',
                        'description' => 'Mọi thứ bạn cần để tự tin học tập và tiến bộ mỗi ngày.',
                    ],
                ],
            ],
            [
                'block' => 'testimonials',
                'label' => ['en' => 'Testimonials', 'vi' => 'Đánh giá học viên'],
                'data' => ['limit' => 3],
                'fields' => [
                    'vi' => [
                        'title' => 'Học viên yêu thích',
                        'description' => 'Lắng nghe chia sẻ từ những người đã biến kỹ năng mới thành cơ hội mới.',
                    ],
                ],
            ],
            [
                'block' => 'instructor_cta',
                'label' => ['en' => 'Instructor call to action', 'vi' => 'Lời mời giảng viên'],
                'data' => [],
                'fields' => [
                    'vi' => [
                        'title' => 'Chia sẻ chuyên môn của bạn với thế giới',
                        'description' => 'Tạo khóa học, tiếp cận học viên đầy nhiệt huyết và nhận thu nhập cho mỗi lượt ghi danh.',
                    ],
                ],
            ],
            [
                'block' => 'posts',
                'label' => ['en' => 'From the blog', 'vi' => 'Từ blog'],
                'data' => ['limit' => 3],
                'fields' => [
                    'vi' => [
                        'title' => 'Từ blog',
                        'description' => 'Hướng dẫn, mẹo học tập và câu chuyện từ cộng đồng.',
                    ],
                ],
            ],
            [
                'block' => 'newsletter',
                'label' => ['en' => 'Learning resources CTA', 'vi' => 'Lời mời tài nguyên học tập'],
                'data' => [],
                'fields' => [
                    'en' => [
                        'title' => 'Keep learning between courses',
                        'description' => 'Read practical guides, study tips and fresh course picks from our instructors and community.',
                    ],
                    'vi' => [
                        'title' => 'Tiếp tục học tập giữa các khóa học',
                        'description' => 'Đọc hướng dẫn thực tế, mẹo học tập và những gợi ý khóa học mới từ giảng viên và cộng đồng.',
                    ],
                ],
            ],
        ];

        foreach ($blocks as $index => $attributes) {
            $block = $page->blocks()->updateOrCreate(
                ['block' => $attributes['block']],
                [
                    'container' => 'content',
                    'display_order' => $index + 1,
                    'data' => $attributes['data'],
                ]
            );

            foreach (['en', 'vi'] as $locale) {
                $translation = [
                    'locale' => $locale,
                    'label' => $attributes['label'][$locale],
                ];

                if (! empty($attributes['fields'][$locale])) {
                    $translation['fields'] = $attributes['fields'][$locale];
                }

                $block->translations()->updateOrCreate(
                    ['locale' => $locale],
                    $translation
                );
            }
        }

        try {
            theme_setting()->set('home_page', $page->getKey());
        } catch (Throwable) {
            // Ignore missing theme settings table.
        }
    }

    protected function seedPages(): void
    {
        $pages = [
            ['slug' => 'about', 'slug_vi' => 'gioi-thieu', 'title' => ['en' => 'About us', 'vi' => 'Giới thiệu'], 'description' => ['en' => 'Learn how Course Market combines expert-led, project-based courses with flexible schedules and verified certificates.', 'vi' => 'Tìm hiểu cách Course Market kết hợp khóa học thực hành từ chuyên gia với lịch học linh hoạt và chứng chỉ xác thực.'], 'content_key' => 'frontend.about_page_content'],
            ['slug' => 'contact', 'slug_vi' => 'lien-he', 'title' => ['en' => 'Contact', 'vi' => 'Liên hệ'], 'description' => ['en' => 'Contact the Course Market support team by email, phone or our San Francisco office.', 'vi' => 'Liên hệ đội ngũ hỗ trợ Course Market qua email, điện thoại hoặc văn phòng tại San Francisco.'], 'content_key' => 'frontend.contact_page_content'],
            ['slug' => 'privacy', 'slug_vi' => 'chinh-sach-bao-mat', 'title' => ['en' => 'Privacy policy', 'vi' => 'Chính sách bảo mật'], 'description' => ['en' => 'How we handle your data.', 'vi' => 'Cách chúng tôi bảo vệ dữ liệu của bạn.']],
            ['slug' => 'terms', 'slug_vi' => 'dieu-khoan-dich-vu', 'title' => ['en' => 'Terms of service', 'vi' => 'Điều khoản dịch vụ'], 'description' => ['en' => 'The rules for using our platform.', 'vi' => 'Các quy định khi sử dụng nền tảng.']],
            ['slug' => 'refund-policy', 'slug_vi' => 'chinh-sach-hoan-tien', 'title' => ['en' => 'Refund policy', 'vi' => 'Chính sách hoàn tiền'], 'description' => ['en' => 'Our refund promise.', 'vi' => 'Cam kết hoàn tiền của chúng tôi.']],
        ];

        foreach ($pages as $attributes) {
            $exists = Page::query()
                ->whereHas('translations', fn ($query) => $query->where('slug', $attributes['slug']))
                ->exists();

            if ($exists) {
                continue;
            }

            $page = Page::query()->create(['status' => PageStatus::Published]);

            foreach (['en', 'vi'] as $locale) {
                $title = $attributes['title'][$locale];
                $description = $attributes['description'][$locale];

                $content = isset($attributes['content_key'])
                    ? trans($attributes['content_key'], [], $locale)
                    : '<p>'.e($description).'</p><p>'.e($title).' — '.e(__('frontend.footer_text_default', [], $locale)).'</p>';

                $page->translations()->create([
                    'locale' => $locale,
                    'title' => $title,
                    'slug' => $locale === 'vi' ? $attributes['slug_vi'] : $attributes['slug'],
                    'description' => $description,
                    'content' => $content,
                ]);
            }
        }
    }

    protected function seedSidebar(): void
    {
        if (! Schema::hasTable('theme_sidebars')) {
            return;
        }

        $widgets = [
            ['widget' => 'categories', 'label' => ['en' => 'Categories', 'vi' => 'Danh mục khóa học'], 'data' => ['limit' => 8]],
            ['widget' => 'featured-courses', 'label' => ['en' => 'Featured courses', 'vi' => 'Khóa học nổi bật'], 'data' => ['limit' => 4]],
            ['widget' => 'recent-posts', 'label' => ['en' => 'Recent posts', 'vi' => 'Bài viết gần đây'], 'data' => ['limit' => 5]],
        ];

        foreach ($widgets as $index => $attributes) {
            $sidebar = ThemeSidebar::query()->firstOrCreate(
                ['sidebar' => 'sidebar', 'widget' => $attributes['widget']],
                ['display_order' => $index + 1, 'data' => $attributes['data']]
            );

            foreach (['en', 'vi'] as $locale) {
                $sidebar->translations()->updateOrCreate(
                    ['locale' => $locale],
                    ['label' => $attributes['label'][$locale]]
                );
            }
        }
    }
}
