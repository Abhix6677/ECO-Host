@extends('layouts.app')

@section('title', 'EcoHost Blog')

@section('content')
<div class="w-full max-w-3xl mx-auto space-y-5">

    <div class="flex items-center justify-between">
        <a href="{{ url('/') }}" class="flex items-center space-x-2">
            <img src="{{ asset('favicon.svg') }}" alt="EcoHost logo" class="w-8 h-8">
            <span class="font-heading font-black text-xl text-[var(--eh-ink)]">Eco<span class="text-[var(--eh-primary)]">Host</span></span>
        </a>
        <div class="flex items-center space-x-4 text-sm font-semibold text-[var(--eh-text-muted)]">
            <a href="{{ route('kb.index') }}" class="hover:text-[var(--eh-primary)]">Help centre</a>
            <a href="{{ route('support.contact') }}" class="hover:text-[var(--eh-primary)]">Support</a>
            <a href="{{ route('status') }}" class="hover:text-[var(--eh-primary)]">Status</a>
        </div>
    </div>

    <div>
        <h1 class="font-heading text-2xl sm:text-3xl font-black text-[var(--eh-ink)] tracking-tight">EcoHost blog</h1>
        <p class="text-sm text-[var(--eh-text-muted)] mt-1 leading-relaxed">Notes on the product, the cluster, and hosting — written by the EcoHost team.</p>
    </div>

    @if ($posts->isEmpty())
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-8 sm:p-12 text-center shadow-sm">
            <h3 class="text-lg font-heading font-black text-[var(--eh-ink)] mb-1.5">No posts yet</h3>
            <p class="text-[var(--eh-text-muted)] text-sm max-w-sm mx-auto">The first post is on its way. Check back soon.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($posts as $post)
                <a href="{{ route('blog.show', $post->slug) }}" class="block bg-white border border-[var(--eh-card-border)] rounded-2xl p-6 shadow-sm hover:border-indigo-200 transition">
                    <p class="text-xs font-bold text-[var(--eh-text-subtle)] uppercase tracking-wider">{{ $post->published_at->format('d M Y') }}</p>
                    <h2 class="font-heading font-extrabold text-lg text-[var(--eh-ink)] mt-1.5 leading-snug">{{ $post->title }}</h2>
                    @if ($post->excerpt)
                        <p class="text-sm text-[var(--eh-text-muted)] mt-2 leading-relaxed">{{ $post->excerpt }}</p>
                    @endif
                    <span class="inline-block mt-3 text-sm font-bold text-[var(--eh-primary)]">Read more →</span>
                </a>
            @endforeach
        </div>

        <div>
            {{ $posts->links() }}
        </div>
    @endif
</div>
@endsection
