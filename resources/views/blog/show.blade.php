@extends('layouts.app')

@section('title', $post->title . ' — EcoHost Blog')

@section('content')
<div class="w-full max-w-3xl mx-auto space-y-5">

    <div class="flex items-center justify-between">
        <a href="{{ url('/') }}" class="flex items-center space-x-2">
            <img src="{{ asset('favicon.svg') }}" alt="EcoHost logo" class="w-8 h-8">
            <span class="font-heading font-black text-xl text-[var(--eh-ink)]">Eco<span class="text-[var(--eh-primary)]">Host</span></span>
        </a>
        <a href="{{ route('blog.index') }}" class="text-sm font-semibold text-[var(--eh-text-muted)] hover:text-[var(--eh-primary)]">← All posts</a>
    </div>

    <article class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-6 sm:p-8 shadow-sm">
        <p class="text-xs font-bold text-[var(--eh-text-subtle)] uppercase tracking-wider">{{ $post->published_at->format('d M Y') }}</p>
        <h1 class="font-heading text-2xl sm:text-3xl font-black text-[var(--eh-ink)] tracking-tight mt-2 leading-tight">{{ $post->title }}</h1>
        @if ($post->excerpt)
            <p class="text-base text-[var(--eh-text-muted)] mt-3 leading-relaxed">{{ $post->excerpt }}</p>
        @endif

        <div class="mt-6 space-y-4 text-sm sm:text-base leading-relaxed text-[var(--eh-text)]">
            @foreach ($post->paragraphs() as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </div>
    </article>

    @if ($more->isNotEmpty())
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-6 shadow-sm">
            <h2 class="font-heading font-extrabold text-base text-[var(--eh-ink)] mb-3">More from the blog</h2>
            <div class="space-y-2">
                @foreach ($more as $other)
                    <a href="{{ route('blog.show', $other->slug) }}" class="block text-sm font-semibold text-[var(--eh-primary)] hover:underline">{{ $other->title }}</a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
