@extends('frontend.portal-layout', ['portalArea' => 'instructor'])

@section('title', $title)

@section('content')
    @php
        $byLocale = old('translations')
            ? collect(old('translations'))->keyBy('locale')
            : $course->translations->keyBy('locale')->map->toArray();
        $money = fn (int $minor): string => \Modules\Lms\Support\Money::toDecimal($minor, $baseCurrency);
        $priceValue = old('price', $money((int) ($course->price ?? 0)));
        $compareValue = old('compare_at_price', $course->compare_at_price !== null ? $money((int) $course->compare_at_price) : '');
        $saleValue = old('sale_price', $course->sale_price !== null ? $money((int) $course->sale_price) : '');
        $conditions = $course->completionConditions();
        $thumbnailUrl = $course->exists ? $course->thumbnailUrl() : null;
        $coverUrl = $course->exists ? $course->coverUrl() : null;
        $objectivesValue = old('objectives', $course->objectives ? implode("\n", (array) $course->objectives) : '');
        $submittable = $course->exists && in_array($course->status, ['draft', 'changes_requested', 'rejected'], true);
        $languageOptions = collect($locales)->when(! in_array($course->language, $locales, true), fn ($items) => $items->push($course->language))->unique()->values()->all();
    @endphp

    <div class="mx-auto max-w-5xl space-y-6 pb-10">
        @include('frontend.instructor.partials.flash')

        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="mb-1 flex items-center gap-2">
                    @if ($course->exists)
                        @include('frontend.instructor.partials.status-badge', ['status' => $course->status, 'domain' => 'course'])
                    @else
                        @include('frontend.instructor.partials.status-badge', ['status' => 'draft', 'domain' => 'course'])
                    @endif
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $title }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ lms_route('instructor.courses.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.courses.actions.back') }}</a>
                @if ($course->exists)
                    <a href="{{ lms_route('instructor.courses.curriculum', $course) }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms_catalog.instructor.courses.actions.curriculum') }}</a>
                @endif
            </div>
        </header>

        @if ($course->exists && $course->review_notes)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-amber-700">{{ __('lms_catalog.instructor.courses.review_notes') }}</p>
                <p class="whitespace-pre-line">{{ $course->review_notes }}</p>
            </div>
        @endif

        <form method="POST" action="{{ $course->exists ? lms_route('instructor.courses.update', $course) : lms_route('instructor.courses.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @if ($course->exists)
                @method('PUT')
            @endif

            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.courses.sections.content') }}</h2>
                <div class="space-y-6">
                    @foreach ($locales as $index => $code)
                        @php $row = $byLocale->get($code, []); @endphp
                        <fieldset class="rounded-2xl border border-slate-200 p-4">
                            <legend class="px-1 text-xs font-semibold uppercase tracking-wider text-indigo-600">{{ $code }}</legend>
                            <input type="hidden" name="translations[{{ $index }}][locale]" value="{{ $code }}" />
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="course-name-{{ $code }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms.fields.name') }}</label>
                                    <input id="course-name-{{ $code }}" name="translations[{{ $index }}][name]" type="text" @if ($index === 0) required @endif maxlength="255" value="{{ old('translations.'.$index.'.name', $row['name'] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                                </div>
                                <div>
                                    <label for="course-slug-{{ $code }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms.fields.slug') }}</label>
                                    <input id="course-slug-{{ $code }}" name="translations[{{ $index }}][slug]" type="text" maxlength="190" value="{{ old('translations.'.$index.'.slug', $row['slug'] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="course-short-{{ $code }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.admin.courses.overview.short_description') }}</label>
                                    <textarea id="course-short-{{ $code }}" name="translations[{{ $index }}][short_description]" rows="2" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('translations.'.$index.'.short_description', $row['short_description'] ?? '') }}</textarea>
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="course-desc-{{ $code }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms.fields.description') }}</label>
                                    <textarea id="course-desc-{{ $code }}" name="translations[{{ $index }}][description]" rows="6" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('translations.'.$index.'.description', $row['description'] ?? '') }}</textarea>
                                </div>
                                <div>
                                    <label for="course-meta-title-{{ $code }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms.fields.meta_title') }}</label>
                                    <input id="course-meta-title-{{ $code }}" name="translations[{{ $index }}][meta_title]" type="text" maxlength="255" value="{{ old('translations.'.$index.'.meta_title', $row['meta_title'] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                                </div>
                                <div>
                                    <label for="course-meta-desc-{{ $code }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms.fields.meta_description') }}</label>
                                    <input id="course-meta-desc-{{ $code }}" name="translations[{{ $index }}][meta_description]" type="text" maxlength="2000" value="{{ old('translations.'.$index.'.meta_description', $row['meta_description'] ?? '') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                                </div>
                            </div>
                        </fieldset>
                    @endforeach
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.courses.sections.pricing') }}</h2>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="course-price" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.price') }} ({{ $baseCurrency }})</label>
                        <input id="course-price" name="price" type="text" inputmode="decimal" value="{{ $priceValue }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                        <p class="mt-1 text-xs text-slate-500">{{ __('lms_catalog.instructor.courses.fields.price_hint', ['currency' => $baseCurrency]) }}</p>
                    </div>
                    <div>
                        <label for="course-compare" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.compare_at_price') }} ({{ $baseCurrency }})</label>
                        <input id="course-compare" name="compare_at_price" type="text" inputmode="decimal" value="{{ $compareValue }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                    <div>
                        <label for="course-sale" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.sale_price') }} ({{ $baseCurrency }})</label>
                        <input id="course-sale" name="sale_price" type="text" inputmode="decimal" value="{{ $saleValue }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                    <div>
                        <label for="course-sale-starts" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.sale_starts_at') }}</label>
                        <input id="course-sale-starts" name="sale_starts_at" type="datetime-local" value="{{ old('sale_starts_at', $course->sale_starts_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                    <div>
                        <label for="course-sale-ends" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.sale_ends_at') }}</label>
                        <input id="course-sale-ends" name="sale_ends_at" type="datetime-local" value="{{ old('sale_ends_at', $course->sale_ends_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.courses.sections.details') }}</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="course-category" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.category') }}</label>
                        <select id="course-category" name="category_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <option value="">{{ __('lms_catalog.instructor.courses.fields.no_category') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $course->category_id) === (string) $category->id)>{{ $category->displayName() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="course-tags" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.tags') }}</label>
                        <input id="course-tags" name="tags" type="text" maxlength="2000" value="{{ old('tags', $tagString) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                        <p class="mt-1 text-xs text-slate-500">{{ __('lms_catalog.instructor.courses.fields.tags_hint') }}</p>
                    </div>
                    <div>
                        <label for="course-level" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.level') }}</label>
                        <select id="course-level" name="level" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            @foreach (['all', 'beginner', 'intermediate', 'advanced'] as $levelOption)
                                <option value="{{ $levelOption }}" @selected(old('level', $course->level ?: 'all') === $levelOption)>{{ __('lms_catalog.status.level.'.$levelOption) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="course-language" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.language') }}</label>
                        <select id="course-language" name="language" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            @foreach ($languageOptions as $languageOption)
                                <option value="{{ $languageOption }}" @selected(old('language', $course->language ?: $defaultLocale) === $languageOption)>{{ $languageOption }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="course-duration" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.duration_minutes') }}</label>
                        <input id="course-duration" name="duration_minutes" type="number" min="0" value="{{ old('duration_minutes', $course->duration_minutes ?? 0) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                    <div>
                        <label for="course-access" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.access_duration_days') }}</label>
                        <input id="course-access" name="access_duration_days" type="number" min="1" value="{{ old('access_duration_days', $course->access_duration_days) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                        <p class="mt-1 text-xs text-slate-500">{{ __('lms_catalog.instructor.courses.fields.access_duration_hint') }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="course-requirements" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.requirements') }}</label>
                        <textarea id="course-requirements" name="requirements" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('requirements', $course->requirements) }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="course-audience" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.audience') }}</label>
                        <textarea id="course-audience" name="audience" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ old('audience', $course->audience) }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="course-objectives" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.objectives') }}</label>
                        <textarea id="course-objectives" name="objectives" rows="4" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">{{ $objectivesValue }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">{{ __('lms_catalog.instructor.courses.fields.objectives_hint') }}</p>
                    </div>
                </div>

                <h3 class="mb-3 mt-6 text-sm font-semibold text-slate-900">{{ __('lms_catalog.instructor.courses.sections.settings') }}</h3>
                <div class="space-y-2">
                    @foreach (['complete_lessons', 'pass_quizzes', 'submit_assignments'] as $conditionKey)
                        <div>
                            <input type="hidden" name="completion_conditions[{{ $conditionKey }}]" value="0" />
                            <label for="cc-{{ $conditionKey }}" class="flex cursor-pointer items-center gap-3 text-sm text-slate-700">
                                <input id="cc-{{ $conditionKey }}" type="checkbox" name="completion_conditions[{{ $conditionKey }}]" value="1" @checked(old('completion_conditions.'.$conditionKey, $conditions[$conditionKey] ?? true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500/30" />
                                <span>{{ __('lms_catalog.instructor.courses.fields.'.$conditionKey) }}</span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 class="mb-4 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.courses.sections.media') }}</h2>
                <p class="mb-4 text-xs text-slate-500">{{ __('lms_catalog.instructor.courses.fields.image_hint') }}</p>
                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="course-thumbnail" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.thumbnail') }}</label>
                        @if ($thumbnailUrl)
                            <img src="{{ $thumbnailUrl }}" alt="{{ __('lms_catalog.instructor.courses.fields.thumbnail') }}" class="mb-3 h-28 w-44 rounded-xl border border-slate-200 object-cover" />
                        @endif
                        <input id="course-thumbnail" name="thumbnail" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100" />
                        <input type="hidden" name="thumbnail_media_id" value="{{ old('thumbnail_media_id', $course->thumbnail_media_id) }}" />
                    </div>
                    <div>
                        <label for="course-cover" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.cover') }}</label>
                        @if ($coverUrl)
                            <img src="{{ $coverUrl }}" alt="{{ __('lms_catalog.instructor.courses.fields.cover') }}" class="mb-3 h-28 w-44 rounded-xl border border-slate-200 object-cover" />
                        @endif
                        <input id="course-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100" />
                        <input type="hidden" name="cover_media_id" value="{{ old('cover_media_id', $course->cover_media_id) }}" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="course-intro-video" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('lms_catalog.instructor.courses.fields.intro_video_url') }}</label>
                        <input id="course-intro-video" name="intro_video_url" type="url" maxlength="2048" value="{{ old('intro_video_url', $course->intro_video_url) }}" class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <a href="{{ lms_route('instructor.courses.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">{{ __('lms.common.cancel') }}</a>
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                    {{ __('lms_catalog.instructor.courses.actions.save') }}
                </button>
            </div>
        </form>

        @if ($course->exists)
            <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h2 class="mb-2 text-base font-semibold text-slate-900">{{ __('lms_catalog.instructor.courses.sections.publication') }}</h2>
                @if ($submittable)
                    <p class="mb-4 text-sm text-slate-600">{{ __('lms_catalog.instructor.courses.review_notes') }}: {{ __('lms_catalog.instructor.courses.submit.confirm') }}</p>
                    <form method="POST" action="{{ lms_route('instructor.courses.submit', $course) }}" onsubmit="return confirm(@js(__('lms_catalog.instructor.courses.submit.confirm')))">
                        @csrf
                        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
                            {{ __('lms_catalog.instructor.courses.submit.button') }}
                        </button>
                    </form>
                @else
                    <p class="text-sm text-slate-500">{{ __('lms_catalog.instructor.courses.errors.submit_invalid_state') }}</p>
                @endif
            </section>
        @endif
    </div>
@endsection
