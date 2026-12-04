@extends('layouts.app')

@section('title', 'Settings')

@section('content')
<div x-data="{ activeTab: 'profile' }" class="space-y-4 sm:space-y-5">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-100 text-[var(--eh-primary)] font-extrabold text-[10px] sm:text-[11px] uppercase tracking-wider mb-1.5">
                <i data-lucide="sliders" class="w-3 h-3"></i>
                <span>Configuration Center</span>
            </div>
            <h2 class="text-lg sm:text-xl md:text-2xl font-heading font-black text-[var(--eh-ink)] tracking-tight flex items-center space-x-2.5">
                <i data-lucide="settings" class="w-5 h-5 text-[var(--eh-primary)]"></i>
                <span>Account &amp; System Settings</span>
            </h2>
            <p class="text-xs sm:text-sm font-medium text-[var(--eh-text-muted)] mt-0.5">
                Manage your EcoHost profile, credentials, and cloud hosting engine configuration
            </p>
        </div>

        <!-- Node Status Badge -->
        <div class="shrink-0 flex items-center space-x-2 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold shadow-xs">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <i data-lucide="cpu" class="w-3.5 h-3.5 text-emerald-600"></i>
            <span>EcoHost 24/7 Engine Connected</span>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex p-1 bg-white border border-[var(--eh-card-border)] rounded-xl gap-1.5 shadow-xs max-w-md">
        <button @click="activeTab = 'profile'"
                :class="activeTab === 'profile' ? 'bg-[var(--eh-primary)] text-white font-extrabold shadow-sm shadow-indigo-600/25' : 'text-slate-600 hover:text-[var(--eh-primary)] font-bold'"
                class="flex-1 py-1.5 sm:py-2 px-3 rounded-lg text-xs transition flex items-center justify-center space-x-1.5">
            <i data-lucide="user" class="w-3.5 h-3.5"></i>
            <span>Profile</span>
        </button>

        <button @click="activeTab = 'node'"
                :class="activeTab === 'node' ? 'bg-[var(--eh-primary)] text-white font-extrabold shadow-sm shadow-indigo-600/25' : 'text-slate-600 hover:text-[var(--eh-primary)] font-bold'"
                class="flex-1 py-1.5 sm:py-2 px-3 rounded-lg text-xs transition flex items-center justify-center space-x-1.5">
            <i data-lucide="server" class="w-3.5 h-3.5"></i>
            <span>Cloud Engine</span>
        </button>

        <button @click="activeTab = 'security'"
                :class="activeTab === 'security' ? 'bg-[var(--eh-primary)] text-white font-extrabold shadow-sm shadow-indigo-600/25' : 'text-slate-600 hover:text-[var(--eh-primary)] font-bold'"
                class="flex-1 py-1.5 sm:py-2 px-3 rounded-lg text-xs transition flex items-center justify-center space-x-1.5">
            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
            <span>Security</span>
        </button>
    </div>

    <!-- TAB 1: Profile Settings -->
    <div x-show="activeTab === 'profile'" x-transition class="space-y-4">
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 sm:p-6 shadow-xs max-w-2xl space-y-4 sm:space-y-5">
            <div>
                <h3 class="text-base sm:text-lg font-heading font-black text-[var(--eh-ink)] flex items-center space-x-2">
                    <i data-lucide="user-check" class="w-4 h-4 text-[var(--eh-primary)]"></i>
                    <span>Profile Details</span>
                </h3>
                <p class="text-xs text-[var(--eh-text-muted)] font-medium mt-0.5">Update your personal account credentials</p>
            </div>

            <form method="POST" action="{{ route('settings.profile') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-[var(--eh-ink)] mb-1.5">Full Name</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="user" class="w-4 h-4"></i>
                        </div>
                        <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
                               class="w-full pl-9 pr-3.5 py-2 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[var(--eh-ink)] text-xs sm:text-sm font-semibold focus:outline-none focus:bg-white focus:border-[var(--eh-primary)] focus:ring-2 focus:ring-indigo-500/20 transition shadow-xs">
                    </div>
                    @error('name')
                        <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-[var(--eh-ink)] mb-1.5">Email Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="mail" class="w-4 h-4"></i>
                        </div>
                        <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
                               class="w-full pl-9 pr-3.5 py-2 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[var(--eh-ink)] text-xs sm:text-sm font-semibold focus:outline-none focus:bg-white focus:border-[var(--eh-primary)] focus:ring-2 focus:ring-indigo-500/20 transition shadow-xs">
                    </div>
                    @error('email')
                        <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-1">
                    <button type="submit"
                            class="px-4 py-2 sm:py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-extrabold text-xs rounded-xl shadow-md shadow-indigo-500/20 eh-glow-button transition flex items-center space-x-1.5 active:scale-95">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        <span>Save Profile Changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- TAB 2: EcoHost Cloud Node Info -->
    <div x-show="activeTab === 'node'" x-transition class="space-y-4">
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 sm:p-6 shadow-xs max-w-2xl space-y-4 sm:space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base sm:text-lg font-heading font-black text-[var(--eh-ink)] flex items-center space-x-2">
                        <i data-lucide="cpu" class="w-4 h-4 text-[var(--eh-primary)]"></i>
                        <span>EcoHost Cloud Engine Specs</span>
                    </h3>
                    <p class="text-xs text-[var(--eh-text-muted)] font-medium mt-0.5">Live status and configuration parameters of your hosting engine</p>
                </div>

                @if ($nodeInfo['online'])
                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200 shadow-xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Online (HTTP 200)</span>
                    </span>
                @else
                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-[11px] font-bold border border-rose-200 shadow-xs">
                        <span>Offline</span>
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 sm:p-3.5 space-y-1 shadow-xs">
                    <span class="text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Receiver Endpoint URL</span>
                    <p class="font-mono text-xs font-bold text-[var(--eh-primary)] break-all">{{ $nodeInfo['url'] }}</p>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 sm:p-3.5 space-y-1 shadow-xs">
                    <span class="text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Storage Environment</span>
                    <p class="font-heading font-bold text-xs text-[var(--eh-ink)]">{{ $nodeInfo['environment'] }}</p>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 sm:p-3.5 space-y-1 shadow-xs">
                    <span class="text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Max ZIP Extracted Capacity</span>
                    <p class="font-heading font-bold text-xs text-[var(--eh-ink)]">{{ $nodeInfo['storage_limit'] }}</p>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 sm:p-3.5 space-y-1 shadow-xs">
                    <span class="text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">Max Files Per Project</span>
                    <p class="font-heading font-bold text-xs text-[var(--eh-ink)]">{{ $nodeInfo['max_files'] }}</p>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 sm:p-3.5 space-y-1 sm:col-span-2 shadow-xs">
                    <span class="text-[10px] sm:text-[11px] font-extrabold text-[var(--eh-text-subtle)] uppercase tracking-wider">API Authentication Token</span>
                    <p class="font-mono text-xs text-slate-500 font-semibold truncate">{{ $nodeInfo['token_masked'] }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 3: Security & Password -->
    <div x-show="activeTab === 'security'" x-transition class="space-y-4">
        <div class="bg-white border border-[var(--eh-card-border)] rounded-2xl p-4 sm:p-6 shadow-xs max-w-2xl space-y-4 sm:space-y-5">
            <div>
                <h3 class="text-base sm:text-lg font-heading font-black text-[var(--eh-ink)] flex items-center space-x-2">
                    <i data-lucide="lock" class="w-4 h-4 text-[var(--eh-primary)]"></i>
                    <span>Update Password</span>
                </h3>
                <p class="text-xs text-[var(--eh-text-muted)] font-medium mt-0.5">Your password must be exactly 6 digits</p>
            </div>

            <form method="POST" action="{{ route('settings.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-[var(--eh-ink)] mb-1.5">Current Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="key" class="w-4 h-4"></i>
                        </div>
                        <input type="password" name="current_password" id="current_password" required
                               class="w-full pl-9 pr-3.5 py-2 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[var(--eh-ink)] text-xs sm:text-sm font-semibold focus:outline-none focus:bg-white focus:border-[var(--eh-primary)] focus:ring-2 focus:ring-indigo-500/20 transition shadow-xs">
                    </div>
                    @error('current_password')
                        <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-[var(--eh-ink)] mb-1.5">New Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                        </div>
                        <input type="password" name="password" id="password" required maxlength="6" inputmode="numeric" placeholder="Exactly 6 digits"
                               class="w-full pl-9 pr-3.5 py-2 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[var(--eh-ink)] text-xs sm:text-sm font-semibold focus:outline-none focus:bg-white focus:border-[var(--eh-primary)] focus:ring-2 focus:ring-indigo-500/20 transition shadow-xs">
                    </div>
                    @error('password')
                        <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-[var(--eh-ink)] mb-1.5">Confirm New Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                        </div>
                        <input type="password" name="password_confirmation" id="password_confirmation" required
                               class="w-full pl-9 pr-3.5 py-2 sm:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[var(--eh-ink)] text-xs sm:text-sm font-semibold focus:outline-none focus:bg-white focus:border-[var(--eh-primary)] focus:ring-2 focus:ring-indigo-500/20 transition shadow-xs">
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit"
                            class="px-4 py-2 sm:py-2.5 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-extrabold text-xs rounded-xl shadow-md shadow-indigo-500/20 eh-glow-button transition flex items-center space-x-1.5 active:scale-95">
                        <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
                        <span>Update Password</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
