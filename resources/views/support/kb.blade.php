@extends('layouts.app')

@section('title', 'Help Centre')

@section('content')
<div class="w-full max-w-3xl mx-auto space-y-5">

    <div class="flex items-center justify-between">
        <a href="{{ url('/') }}" class="flex items-center space-x-2">
            <img src="{{ asset('favicon.svg') }}" alt="EcoHost logo" class="w-8 h-8">
            <span class="font-heading font-black text-xl text-[var(--eh-ink)]">Eco<span class="text-[var(--eh-primary)]">Host</span></span>
        </a>
        <div class="flex items-center space-x-4 text-sm font-semibold text-[var(--eh-text-muted)]">
            <a href="{{ route('support.contact') }}" class="hover:text-[var(--eh-primary)]">Contact support</a>
            <a href="{{ route('blog.index') }}" class="hover:text-[var(--eh-primary)]">Blog</a>
            <a href="{{ route('status') }}" class="hover:text-[var(--eh-primary)]">Status</a>
        </div>
    </div>

    <div>
        <h1 class="font-heading text-2xl sm:text-3xl font-black text-[var(--eh-ink)] tracking-tight">Help centre</h1>
        <p class="text-sm text-[var(--eh-text-muted)] mt-1 leading-relaxed">
            {{ $count }} guides covering what EcoHost actually does today. If an answer is missing,
            <a href="{{ route('support.contact') }}" class="text-[var(--eh-primary)] font-semibold hover:underline">open a support ticket</a>.
        </p>
    </div>

    @foreach ($grouped as $category => $articles)
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-slate-100">
                <h2 class="font-heading font-extrabold text-base text-[var(--eh-ink)]">{{ $category }}</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach ($articles as $slug => $article)
                    <a href="{{ route('kb.show', $slug) }}" class="block px-5 sm:px-6 py-4 hover:bg-indigo-50/40 transition">
                        <p class="text-sm font-bold text-[var(--eh-ink)]">{{ $article['title'] }}</p>
                        <p class="text-xs text-[var(--eh-text-muted)] mt-0.5 leading-relaxed">{{ $article['excerpt'] }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
@endsection
