@extends('layouts.app')

@section('title', $article['title'] . ' — Help Centre')

@section('content')
<div class="w-full max-w-3xl mx-auto space-y-5">

    <div class="flex items-center justify-between">
        <a href="{{ url('/') }}" class="flex items-center space-x-2">
            <img src="{{ asset('favicon.svg') }}" alt="EcoHost logo" class="w-8 h-8">
            <span class="font-heading font-black text-xl text-[var(--eh-ink)]">Eco<span class="text-[var(--eh-primary)]">Host</span></span>
        </a>
        <div class="flex items-center space-x-4 text-sm font-semibold text-[var(--eh-text-muted)]">
            <a href="{{ route('kb.index') }}" class="hover:text-[var(--eh-primary)]">Help centre</a>
            <a href="{{ route('support.contact') }}" class="hover:text-[var(--eh-primary)]">Contact support</a>
        </div>
    </div>

    <article class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-6 sm:p-8 shadow-sm">
        <p class="text-xs font-bold text-[var(--eh-primary)] uppercase tracking-widest">{{ $article['category'] }}</p>
        <h1 class="font-heading text-2xl sm:text-3xl font-black text-[var(--eh-ink)] tracking-tight mt-2">{{ $article['title'] }}</h1>
        <p class="text-sm text-[var(--eh-text-muted)] mt-2 leading-relaxed">{{ $article['excerpt'] }}</p>

        <div class="mt-6 space-y-4 text-sm leading-relaxed text-[var(--eh-text)]">
            @foreach ($article['body'] as $block)
                @if (isset($block['heading']))
                    <h2 class="font-heading font-extrabold text-lg text-[var(--eh-ink)] pt-2">{{ $block['heading'] }}</h2>
                @elseif (isset($block['p']))
                    <p>{{ $block['p'] }}</p>
                @elseif (isset($block['ul']))
                    <ul class="list-disc pl-5 space-y-1.5">
                        @foreach ($block['ul'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @elseif (isset($block['note']))
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[13px]">
                        {{ $block['note'] }}
                    </div>
                @endif
            @endforeach
        </div>
    </article>

    @if (!empty($related))
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-6 shadow-sm">
            <h2 class="font-heading font-extrabold text-base text-[var(--eh-ink)] mb-3">More in {{ $article['category'] }}</h2>
            <div class="space-y-2">
                @foreach ($related as $relatedSlug => $relatedArticle)
                    <a href="{{ route('kb.show', $relatedSlug) }}" class="block text-sm font-semibold text-[var(--eh-primary)] hover:underline">{{ $relatedArticle['title'] }}</a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-6 shadow-sm text-center">
        <p class="text-sm font-bold text-[var(--eh-ink)]">Still stuck?</p>
        <p class="text-xs text-[var(--eh-text-muted)] mt-1">Open a support ticket and we will reply by email.</p>
        <a href="{{ route('support.contact') }}"
           class="inline-block mt-3 px-5 py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] text-white font-bold rounded-xl text-sm shadow-md shadow-indigo-500/20 transition">
            Contact support
        </a>
    </div>
</div>
@endsection
