<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_DESCRIPTIONS = [
        'about' => [
            'en' => 'About Course Market.',
            'vi' => 'Giới thiệu về Course Market.',
        ],
        'contact' => [
            'en' => 'Get in touch with our team.',
            'vi' => 'Liên hệ với đội ngũ của chúng tôi.',
        ],
    ];

    private const LEGACY_CONTENT_PREFIXES = [
        'about' => [
            'en' => '<p>About Course Market.</p>',
            'vi' => '<p>Giới thiệu về Course Market.</p>',
        ],
        'contact' => [
            'en' => '<p>Get in touch with our team.</p>',
            'vi' => '<p>Liên hệ với đội ngũ của chúng tôi.</p>',
        ],
    ];

    private const CONTENT_KEYS = [
        'about' => 'frontend.about_page_content',
        'contact' => 'frontend.contact_page_content',
    ];

    private const DESCRIPTIONS = [
        'about' => [
            'en' => 'Learn how Course Market combines expert-led, project-based courses with flexible schedules and verified certificates.',
            'vi' => 'Tìm hiểu cách Course Market kết hợp khóa học thực hành từ chuyên gia với lịch học linh hoạt và chứng chỉ xác thực.',
        ],
        'contact' => [
            'en' => 'Contact the Course Market support team by email, phone or our San Francisco office.',
            'vi' => 'Liên hệ đội ngũ hỗ trợ Course Market qua email, điện thoại hoặc văn phòng tại San Francisco.',
        ],
    ];

    private const NEWSLETTER_FIELDS = [
        'en' => [
            'title' => 'Keep learning between courses',
            'description' => 'Read practical guides, study tips and fresh course picks from our instructors and community.',
        ],
        'vi' => [
            'title' => 'Tiếp tục học tập giữa các khóa học',
            'description' => 'Đọc hướng dẫn thực tế, mẹo học tập và những gợi ý khóa học mới từ giảng viên và cộng đồng.',
        ],
    ];

    public function up(): void
    {
        if (Schema::hasTable('page_translations')) {
            foreach (['about' => ['about', 'gioi-thieu'], 'contact' => ['contact', 'lien-he']] as $key => $slugs) {
                foreach (['en', 'vi'] as $locale) {
                    $translation = DB::table('page_translations')
                        ->where('locale', $locale)
                        ->whereIn('slug', $slugs)
                        ->first();

                    if ($translation === null) {
                        continue;
                    }

                    $updates = [];

                    $content = (string) ($translation->content ?? '');
                    if (str_starts_with($content, self::LEGACY_CONTENT_PREFIXES[$key][$locale])
                        && ! str_contains($content, '<h2>')) {
                        $updates['content'] = trans(self::CONTENT_KEYS[$key], [], $locale);
                    }

                    if ((string) ($translation->description ?? '') === self::LEGACY_DESCRIPTIONS[$key][$locale]) {
                        $updates['description'] = self::DESCRIPTIONS[$key][$locale];
                    }

                    if ($updates !== []) {
                        $updates['updated_at'] = now();
                        DB::table('page_translations')->where('id', $translation->id)->update($updates);
                    }
                }
            }
        }

        if (Schema::hasTable('page_blocks') && Schema::hasTable('page_block_translations')) {
            $blockIds = DB::table('page_blocks')->where('block', 'newsletter')->pluck('id');

            foreach ($blockIds as $blockId) {
                foreach (['en', 'vi'] as $locale) {
                    $translation = DB::table('page_block_translations')
                        ->where('page_block_id', $blockId)
                        ->where('locale', $locale)
                        ->first();

                    if ($translation === null) {
                        continue;
                    }

                    $fields = json_decode((string) ($translation->fields ?? ''), true);
                    if (! is_array($fields)) {
                        $fields = [];
                    }

                    $oldTitle = $locale === 'vi'
                        ? 'Cập nhật hành trình học tập'
                        : 'Stay in the learning loop';
                    $legacyLabel = $locale === 'vi' ? 'Bản tin' : 'Newsletter';
                    $hasCustomFields = $fields !== [] && ($fields['title'] ?? null) !== $oldTitle;

                    if ($hasCustomFields) {
                        continue;
                    }

                    if ((string) $translation->label !== $legacyLabel && $fields === []) {
                        continue;
                    }

                    DB::table('page_block_translations')
                        ->where('id', $translation->id)
                        ->update([
                            'label' => $locale === 'vi' ? 'Lời mời tài nguyên học tập' : 'Learning resources CTA',
                            'fields' => json_encode(self::NEWSLETTER_FIELDS[$locale], JSON_UNESCAPED_UNICODE),
                            'updated_at' => now(),
                        ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Demo content copy is not reverted to placeholder text.
    }
};
