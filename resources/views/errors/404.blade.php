@extends('frontend.layout')

@section('title', __('frontend.not_found'))
@section('meta_description', __('frontend.not_found_description'))
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="mx-auto w-full max-w-3xl px-4 py-14 sm:px-6 lg:py-20">
        <section class="card-surface relative overflow-hidden px-6 py-12 text-center sm:px-12 sm:py-16">
            <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full bg-brand-100/60 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 -left-16 h-48 w-48 rounded-full bg-accent-100/60 blur-2xl" aria-hidden="true"></div>

            <div class="relative">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    @include('frontend.components.icon', ['name' => 'compass', 'class' => 'h-8 w-8'])
                </span>
                <p class="mt-5 text-6xl font-black tracking-tight text-brand-600">404</p>
                <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ __('frontend.not_found') }}</h1>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">{{ __('frontend.not_found_description') }}</p>
                <p class="mx-auto mt-1 max-w-md text-xs text-slate-400">{{ __('frontend.page_unavailable_hint') }}</p>

                <div class="mt-7 flex flex-wrap justify-center gap-3">
                    <a href="{{ home_url() }}" class="btn-primary">
                        @include('frontend.components.icon', ['name' => 'home', 'class' => 'h-4 w-4'])
                        {{ __('frontend.back_home') }}
                    </a>
                    <a href="{{ \App\Support\Lms\PublicRoute::url('courses.index', [], 'courses') }}" class="btn-secondary">
                        {{ __('frontend.page_explore_courses') }}
                    </a>
                    <a href="{{ \App\Support\Lms\PublicRoute::url('blog.index', [], 'blog') }}" class="btn-secondary">
                        {{ __('frontend.page_explore_blog') }}
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection
