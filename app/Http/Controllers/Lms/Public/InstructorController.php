<?php

namespace App\Http\Controllers\Lms\Public;

use App\Http\Controllers\FrontendController;
use App\Support\Lms\BlockData;
use App\Support\Lms\PublicRoute;
use App\Support\ThemeMedia;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;

class InstructorController extends FrontendController
{
    public function index(Request $request, BlockData $blockData): View
    {
        $search = trim((string) $request->query('q', ''));

        $instructors = InstructorProfile::query()
            ->approved()
            ->with('user')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $builder) use ($search): void {
                    $builder->where('display_name', 'like', "%{$search}%")
                        ->orWhere('headline', 'like', "%{$search}%")
                        ->orWhere('expertise', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('rating_avg')
            ->orderByDesc('rating_count')
            ->orderByDesc('approved_at')
            ->paginate((int) config('frontend.instructors_per_page', 12))
            ->withQueryString();

        $stats = $blockData->instructorStats(
            $instructors->getCollection()->pluck('user_id')->filter()->values()->all()
        );

        return $this->render('frontend.pages.instructors', [
            'instructors' => $instructors,
            'stats' => $stats,
            'search' => $search,
            'heading' => __('frontend.instructors_title'),
            'subheading' => __('frontend.instructors_subtitle'),
            'metaTitle' => __('frontend.instructors_title'),
            'metaDescription' => __('frontend.instructors_subtitle'),
        ]);
    }

    public function show(Request $request, string $slug, BlockData $blockData): View
    {
        /** @var InstructorProfile $instructor */
        $instructor = InstructorProfile::query()
            ->approved()
            ->with('user')
            ->where('slug', $slug)
            ->firstOrFail();

        $coursesQuery = Course::query()
            ->published()
            ->where('instructor_id', $instructor->user_id)
            ->with(['translations', 'category.translations', 'instructor', 'instructorProfile']);

        $stats = $blockData->instructorStats([(string) $instructor->user_id]);
        $courseStats = $stats[(string) $instructor->user_id] ?? [
            'courses' => (clone $coursesQuery)->count(),
            'students' => 0,
            'rating' => (float) $instructor->rating_avg,
            'rating_count' => (int) $instructor->rating_count,
        ];

        $courses = (clone $coursesQuery)
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->paginate(9)
            ->withQueryString();

        $socialLinks = $this->socialLinks($instructor);

        $cover = $instructor->coverUrl(ThemeMedia::asset('instructor-cover.svg'));
        $avatar = $instructor->avatarUrl(ThemeMedia::asset('instructor-placeholder.svg'));

        $metaDescription = $instructor->headline ?: mb_substr((string) $instructor->bio, 0, 160);

        return $this->render('frontend.pages.instructor', [
            'instructor' => $instructor,
            'courses' => $courses,
            'stats' => $courseStats,
            'socialLinks' => $socialLinks,
            'cover' => $cover,
            'avatar' => $avatar,
            'heading' => $instructor->displayName(),
            'metaTitle' => $instructor->displayName(),
            'metaDescription' => $metaDescription,
            'canonical' => PublicRoute::url('instructors.show', ['slug' => $instructor->slug], 'instructors/'.$instructor->slug),
        ]);
    }

    /**
     * Normalise the social_links json into a safe list of links.
     *
     * @return array<int, array{label: string, url: string}>
     */
    protected function socialLinks(InstructorProfile $instructor): array
    {
        $links = is_array($instructor->social_links) ? $instructor->social_links : [];
        $out = [];

        foreach ($links as $key => $value) {
            if (is_array($value)) {
                $label = (string) ($value['label'] ?? $value['name'] ?? (is_string($key) ? $key : ''));
                $url = (string) ($value['url'] ?? $value['link'] ?? '');
            } else {
                $label = is_string($key) ? $key : '';

                if ($label === '' && is_string($value)) {
                    $host = parse_url($value, PHP_URL_HOST);
                    $label = is_string($host) ? preg_replace('/^www\./', '', $host) : '';
                }

                $url = (string) $value;
            }

            $url = trim($url);

            if ($url === '' || ! (str_starts_with($url, 'https://') || str_starts_with($url, 'http://'))) {
                continue;
            }

            $out[] = [
                'label' => $label !== '' ? ucfirst($label) : $url,
                'url' => $url,
            ];
        }

        return $out;
    }
}
