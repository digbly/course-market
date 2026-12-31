<?php

namespace App\Http\Controllers;

use Digbly\Core\Enums\PageStatus;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Support\HtmlSanitizer;
use Digbly\Core\Support\PageBlockRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class PageController extends FrontendController
{
    public function show(string $slug): View
    {
        $page = Page::query()
            ->where('status', PageStatus::Published)
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        $translation = $page->translate(app()->getLocale(), false) ?? $page->translations()->first();

        $template = $page->template !== null ? PageTemplate::get($page->template) : null;
        $blocks = $template !== null ? app(PageBlockRenderer::class)->payload($page) : [];
        $isContactPage = $page->translations()
            ->whereIn('slug', ['contact', 'lien-he'])
            ->exists();

        return $this->render('frontend.pages.page', [
            'heading' => $translation?->title,
            'subheading' => $translation?->description,
            'content' => $translation?->content === null
                ? null
                : app(HtmlSanitizer::class)->sanitize($translation->content),
            'metaDescription' => $translation?->description,
            'contactDetails' => $isContactPage ? $this->contactDetails() : null,
            'template' => $template !== null ? [
                'key' => $template->key,
                'label' => $template->get('label'),
                'blocks' => $template->get('blocks') ?? [],
            ] : null,
            'blocks' => $blocks,
        ]);
    }

    /**
     * Theme customizer contact details shown on the Contact page.
     *
     * @return array{email: string, phone: string, phone_tel: string, address: string}
     */
    protected function contactDetails(): array
    {
        $email = (string) (theme_setting('email') ?: theme_setting('contact_email') ?: '');
        $phone = (string) (theme_setting('phone') ?: theme_setting('contact_phone') ?: '');
        $address = (string) (theme_setting('address') ?: theme_setting('contact_address') ?: '');

        return [
            'email' => $email,
            'phone' => $phone,
            'phone_tel' => preg_replace('/[^0-9+]/', '', $phone),
            'address' => $address,
        ];
    }
}
