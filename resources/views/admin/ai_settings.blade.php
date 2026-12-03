@extends('layouts.app')

@section('title', 'Admin - AI Engine & Multi-Runtime Orchestrator Config')

@section('content')
<div x-data="aiSettingsConfig()" class="space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-indigo-50 border border-indigo-100 text-[var(--eh-primary)] font-extrabold text-[11px] uppercase tracking-wider mb-2">
                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                <span>OpenAI-Compatible AI Engine</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-heading font-black text-[var(--eh-ink)] tracking-tight">AI Multi-Runtime Orchestrator</h1>
            <p class="text-xs sm:text-sm font-medium text-[var(--eh-text-muted)] mt-1">Configure your LLM provider to inspect uploaded ZIPs and GitHub repositories, detect frameworks (Laravel, PHP, Node.js, Python, Static), and generate zero-config hosting parameters automatically.</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold {{ $setting->is_enabled ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                <span class="w-2 h-2 rounded-full {{ $setting->is_enabled ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                {{ $setting->is_enabled ? 'AI Engine Active' : 'AI Engine Disabled' }}
            </span>
        </div>
    </div>

    @if(session('success'))
    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-3">
        <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 shrink-0"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- Main Configuration Form -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- EcoHost AI Assistant (2 cols) -->
        <div class="lg:col-span-2">
            <!-- EcoHost AI Codebase & Terminal Assistant (Chat Interface) -->
            <div x-data="aiDevOpsChat()" class="bg-white rounded-3xl border border-[var(--eh-card-border)] shadow-sm flex flex-col overflow-hidden transition-all">

                <!-- Chat Header -->
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-slate-50 via-indigo-50/30 to-white">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-indigo-600 to-indigo-400 text-white flex items-center justify-center shadow-md shadow-indigo-500/20 shrink-0">
                            <i data-lucide="bot" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="font-heading font-black text-sm text-slate-900 tracking-tight">EcoHost AI Assistant</h3>
                                <span class="w-1.5 h-1.5 rounded-full {{ $setting->is_enabled ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                            </div>
                            <p class="text-[11px] text-slate-500 font-medium">Deployment Diagnostics &bull; Codebase Inspector &amp; Terminal Runner</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="clearChat()" title="Clear Chat History" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- Messages Scroll Area -->
                <div x-ref="chatBox" class="p-4 sm:p-5 space-y-4 overflow-y-auto max-h-[520px] min-h-[440px] bg-slate-50/40 text-xs">
                    <template x-for="(msg, idx) in messages" :key="idx">
                        <div>
                            <!-- User Message -->
                            <template x-if="msg.role === 'user'">
                                <div class="flex justify-end gap-2 pl-6 sm:pl-12">
                                    <div class="bg-indigo-600 text-white rounded-2xl rounded-tr-sm px-4 py-2.5 shadow-sm max-w-[85%] sm:max-w-[75%] text-[12px] leading-relaxed break-words">
                                        <p class="whitespace-pre-wrap" x-text="msg.content"></p>
                                        <span class="block text-[9px] text-indigo-200 text-right mt-1" x-text="msg.time"></span>
                                    </div>
                                </div>
                            </template>

                            <!-- Assistant Message -->
                            <template x-if="msg.role === 'assistant'">
                                <div class="flex items-start gap-2.5 pr-4 sm:pr-8">
                                    <div class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                                    </div>
                                    <div class="space-y-1.5 max-w-[92%] sm:max-w-[85%]">
                                        <!-- Tool Activity Pill (if tools were executed) -->
                                        <template x-if="msg.activity && msg.activity.length > 0">
                                            <div class="space-y-1">
                                                <template x-for="(act, aIdx) in msg.activity" :key="aIdx">
                                                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200/70 text-[10px] text-slate-700 font-mono">
                                                        <span class="w-1.5 h-1.5 rounded-full" :class="act.status === 'success' ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                                        <span class="font-bold text-indigo-600" x-text="act.tool"></span>
                                                        <span class="text-slate-400">|</span>
                                                        <span class="text-slate-600 truncate max-w-[280px]" x-text="act.summary"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>

                                        <!-- Message Content -->
                                        <div class="bg-white border border-slate-200/70 rounded-2xl rounded-tl-sm p-3.5 shadow-xs text-[12px] leading-relaxed text-slate-800 break-words" x-html="formatMarkdown(msg.content)"></div>
                                        <span class="block text-[9px] text-slate-400 pl-1" x-text="msg.time"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- Loading / Typing Indicator -->
                    <template x-if="loading">
                        <div class="flex items-start gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0 mt-0.5 animate-pulse">
                                <i data-lucide="loader" class="w-3.5 h-3.5 animate-spin"></i>
                            </div>
                            <div class="bg-white border border-slate-200/70 rounded-2xl rounded-tl-sm px-4 py-2.5 shadow-xs flex items-center gap-2 text-[11px] text-slate-600">
                                <div class="flex gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 animate-bounce"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 animate-bounce [animation-delay:0.2s]"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 animate-bounce [animation-delay:0.4s]"></span>
                                </div>
                                <span class="font-medium">Thinking, inspecting codebase &amp; executing...</span>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Quick Action Chips -->
                <div class="px-5 py-2.5 border-t border-slate-100 bg-white/70 overflow-x-auto flex items-center gap-2 no-scrollbar">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 shrink-0 flex items-center gap-1">
                        <i data-lucide="zap" class="w-3.5 h-3.5 text-amber-500"></i>
                        <span>Quick:</span>
                    </span>
                    <template x-for="(chip, cIdx) in quickChips" :key="cIdx">
                        <button type="button" @click="setPrompt(chip.prompt || chip, true)" class="px-3 py-1.5 rounded-lg bg-slate-100/90 hover:bg-indigo-50 hover:text-indigo-600 hover:border-indigo-200 text-slate-700 text-[11px] font-semibold whitespace-nowrap transition border border-slate-200/80 shadow-2xs shrink-0 flex items-center gap-1.5 active:scale-95">
                            <span x-text="chip.label || chip"></span>
                        </button>
                    </template>
                </div>

                <!-- Input Footer -->
                <div class="p-3.5 sm:p-4 border-t border-slate-100 bg-white">
                    <form @submit.prevent="sendMessage()" class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <input type="text"
                                x-ref="chatInput"
                                x-model="userInput"
                                :disabled="loading"
                                placeholder="e.g. Check Python deployment status or run uptime..."
                                class="w-full pl-3.5 pr-8 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 transition disabled:opacity-60">
                            <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[9px] font-mono text-slate-300 pointer-events-none hidden sm:inline">↵</span>
                        </div>
                        <button type="submit"
                            :disabled="loading || !userInput.trim()"
                            class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white text-xs font-bold transition flex items-center gap-2 shadow-sm shadow-indigo-500/25 disabled:opacity-40 disabled:cursor-not-allowed shrink-0 active:scale-95">
                            <span x-text="loading ? 'Running...' : 'Send'">Send</span>
                            <i data-lucide="send" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                    <div class="flex items-center justify-between text-[10px] text-slate-400 mt-2 px-0.5">
                        <span class="flex items-center gap-1">
                            <i data-lucide="shield-check" class="w-3 h-3 text-emerald-500"></i>
                            <span>Read-only Codebase Guarded</span>
                        </span>
                        <span>Multi-Turn Agent</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Settings Panel (.env Managed) (1 col) -->
        <div class="lg:col-span-1 bg-white rounded-3xl p-6 sm:p-7 border border-[var(--eh-card-border)] shadow-sm space-y-6">
            <div>
                <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-extrabold text-[10px] uppercase tracking-wider mb-2">
                    <i data-lucide="shield-check" class="w-3 h-3 text-emerald-600"></i>
                    <span>Secure .env Mode</span>
                </div>
                <h2 class="text-lg font-heading font-black text-[var(--eh-ink)] flex items-center gap-2">
                    <i data-lucide="sliders" class="w-5 h-5 text-[var(--eh-primary)]"></i>
                    AI Engine Configuration
                </h2>
                <p class="text-xs text-[var(--eh-text-subtle)] mt-1">Credentials and model parameters are securely managed via your server's <code>.env</code> file.</p>
            </div>

            <!-- Current .env Parameters Overview -->
            <div class="space-y-3 p-4 rounded-2xl bg-[var(--eh-surface)] border border-[var(--eh-card-border)] text-xs">
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                    <span class="font-bold text-slate-600">Engine Status</span>
                    <span class="inline-flex items-center gap-1.5 font-bold {{ $setting->is_enabled ? 'text-emerald-600' : 'text-slate-400' }}">
                        <span class="w-2 h-2 rounded-full {{ $setting->is_enabled ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                        {{ $setting->is_enabled ? 'Enabled' : 'Disabled' }}
                    </span>
                </div>

                <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                    <span class="font-bold text-slate-600">Model Name</span>
                    <span class="font-mono text-slate-800 font-bold bg-white px-2 py-0.5 rounded border border-slate-200/70">{{ $setting->model }}</span>
                </div>

                <div class="flex flex-col gap-1 pb-2 border-b border-slate-200/60">
                    <span class="font-bold text-slate-600">Endpoint Base URL</span>
                    <span class="font-mono text-[11px] text-slate-800 truncate" title="{{ $setting->base_url }}">{{ $setting->base_url }}</span>
                </div>

                <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                    <span class="font-bold text-slate-600">API Key</span>
                    @if(!empty($setting->api_key))
                        <span class="inline-flex items-center gap-1 text-[11px] font-mono font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                            <i data-lucide="check" class="w-3 h-3 text-emerald-600"></i>
                            Loaded from .env
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 text-[11px] font-mono text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">
                            <i data-lucide="alert-triangle" class="w-3 h-3 text-amber-600"></i>
                            Not set in .env
                        </span>
                    @endif
                </div>

                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-600">Timeout</span>
                    <span class="font-mono text-slate-800">{{ $setting->timeout ?? 30 }}s</span>
                </div>
            </div>

            <!-- Action: Test Connection -->
            <div class="pt-2 space-y-3">
                <button type="button" @click="runTest()" :disabled="testing" class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-2xl bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] hover:from-[var(--eh-primary-dark)] hover:to-[var(--eh-primary)] text-white font-extrabold text-xs uppercase tracking-wider shadow-lg shadow-indigo-500/20 transition disabled:opacity-50">
                    <i data-lucide="activity" class="w-4 h-4" :class="testing ? 'animate-spin' : ''"></i>
                    <span x-text="testing ? 'Testing Endpoint...' : 'Test .env AI Connection'">Test .env AI Connection</span>
                </button>

                <!-- Connection Diagnostics -->
                <div x-show="testing || testResult" x-cloak class="transition-all duration-200">
                    <template x-if="testing">
                        <div class="p-3 bg-indigo-50/80 border border-indigo-200/80 rounded-2xl flex items-center justify-between text-xs text-indigo-800">
                            <div class="flex items-center gap-2 font-medium">
                                <i data-lucide="loader-2" class="w-4 h-4 animate-spin text-indigo-600 shrink-0"></i>
                                <span>Testing .env configuration...</span>
                            </div>
                            <span class="text-[10px] font-mono font-bold text-indigo-500 uppercase tracking-wider">Test</span>
                        </div>
                    </template>

                    <template x-if="testResult">
                        <div class="p-3 rounded-2xl border transition-all" :class="testSuccess ? 'bg-emerald-50/90 border-emerald-200 text-emerald-950' : 'bg-rose-50/90 border-rose-200 text-rose-950'">
                            <div class="flex items-center justify-between gap-1.5">
                                <div class="flex items-center gap-1.5 font-black text-xs" :class="testSuccess ? 'text-emerald-800' : 'text-rose-800'">
                                    <i :data-lucide="testSuccess ? 'check-circle-2' : 'alert-circle'" class="w-4 h-4 shrink-0" :class="testSuccess ? 'text-emerald-600' : 'text-rose-600'"></i>
                                    <span x-text="testSuccess ? 'Verified' : 'Failed'"></span>
                                    <span class="text-[9px] font-mono px-1.5 py-0.5 rounded-full font-bold ml-1" :class="testSuccess ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-rose-100 text-rose-800 border border-rose-200'" x-text="(testResult.latency_ms || 0) + ' ms'"></span>
                                </div>
                                <button type="button" @click="testResult = null" title="Dismiss" class="text-slate-400 hover:text-slate-700 transition p-1">
                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                            <p class="text-[11px] mt-1.5 font-medium leading-relaxed" :class="testSuccess ? 'text-emerald-900' : 'text-rose-900'" x-text="testResult.message"></p>
                            <template x-if="testResult.response">
                                <div class="mt-2 p-2 bg-white/90 rounded-xl border border-emerald-200/60 font-mono text-[10px] text-slate-700 break-words max-h-20 overflow-y-auto" x-text="testResult.response"></div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Environment Setup Guide -->
            <div class="pt-4 border-t border-slate-100 space-y-2">
                <span class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                    <i data-lucide="file-code" class="w-3.5 h-3.5 text-slate-500"></i>
                    How to change in .env
                </span>
                <p class="text-[11px] text-slate-500 leading-relaxed">To update your credentials, edit your <code>.env</code> file directly:</p>
                <div class="p-3 bg-slate-900 rounded-xl text-slate-200 font-mono text-[10px] leading-relaxed overflow-x-auto select-all">
AI_ENABLED=true<br>
AI_BASE_URL=https://api.openai.com/v1<br>
AI_API_KEY=your_key_here<br>
AI_MODEL_NAME=gpt-4o-mini<br>
AI_TIMEOUT=30
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function aiSettingsConfig() {
    return {
        testing: false,
        testResult: null,
        testSuccess: false,

        async runTest() {
            this.testing = true;
            this.testResult = null;
            try {
                const resp = await fetch('{{ route('admin.ai.test') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({})
                });

                const data = await resp.json();
                this.testing = false;
                this.testSuccess = resp.ok && data.success;
                this.testResult = data;
                this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
            } catch (err) {
                this.testing = false;
                this.testSuccess = false;
                this.testResult = {
                    success: false,
                    message: 'Network request failed: ' + err.message
                };
                this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
            }
        }
    };
}

function copyCode(btn) {
    if (!btn) return;
    const pre = btn.closest('.code-card')?.querySelector('code');
    if (pre) {
        navigator.clipboard.writeText(pre.innerText).then(() => {
            btn.innerText = 'Copied!';
            setTimeout(() => { btn.innerText = 'Copy'; }, 2000);
        }).catch(() => {
            btn.innerText = 'Error';
            setTimeout(() => { btn.innerText = 'Copy'; }, 2000);
        });
    }
}

function aiDevOpsChat() {
    return {
        messages: [
            {
                role: 'assistant',
                content: '👋 **EcoHost AI Assistant** is active and ready!\n\nI can **diagnose deployments** (Python, Node.js, PHP, etc.), inspect **build & error logs**, verify **health status**, explore the **codebase**, or **execute terminal commands**.\n\nAsk me anything or select a quick action below:',
                activity: [],
                time: 'Just now'
            }
        ],
        userInput: '',
        loading: false,
        errorMessage: '',
        quickChips: [
            { label: 'Check Deployments', prompt: 'Check all deployments and Python receiver status' },
            { label: 'List Websites', prompt: 'List all hosted websites and active domains' },
            @if(isset($nodes) && $nodes->isNotEmpty())
            { label: 'Run Uptime', prompt: 'Run uptime on {{ $nodes->first()->name }}' },
            @else
            { label: 'Run Uptime', prompt: 'Run uptime on vyuhstack' },
            @endif
            { label: 'System Health', prompt: 'Check website health probes and response status' },
            { label: 'Terminal Sessions', prompt: 'List active terminal sessions and cluster compute nodes' }
        ],

        init() {
            this.$nextTick(() => {
                this.scrollDown();
                if (window.lucide) window.lucide.createIcons();
            });
        },

        scrollDown() {
            const el = this.$refs.chatBox;
            if (el) {
                el.scrollTop = el.scrollHeight;
            }
        },

        setPrompt(text, autoSend = false) {
            this.userInput = text;
            this.$nextTick(() => {
                this.$refs.chatInput?.focus();
                if (autoSend) {
                    this.sendMessage();
                }
            });
        },

        clearChat() {
            this.messages = [
                {
                    role: 'assistant',
                    content: '✨ Chat cleared. How can I assist you with your EcoHost cluster or codebase?',
                    activity: [],
                    time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
                }
            ];
            this.errorMessage = '';
            this.$nextTick(() => {
                this.scrollDown();
                if (window.lucide) window.lucide.createIcons();
            });
        },

        async sendMessage() {
            const text = this.userInput.trim();
            if (!text || this.loading) return;

            const nowTime = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

            this.messages.push({
                role: 'user',
                content: text,
                activity: [],
                time: nowTime
            });

            this.userInput = '';
            this.loading = true;
            this.errorMessage = '';
            this.$nextTick(() => {
                this.scrollDown();
                if (window.lucide) window.lucide.createIcons();
            });

            const history = this.messages.slice(-8).map(m => ({
                role: m.role,
                content: m.content
            }));

            try {
                const resp = await fetch('{{ route('admin.ai.chat') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        message: text,
                        history: history
                    })
                });

                const data = await resp.json();
                this.loading = false;

                if (resp.ok && data.status === 'success') {
                    this.messages.push({
                        role: 'assistant',
                        content: data.reply || 'Task finished successfully.',
                        activity: data.activity || [],
                        time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
                    });
                } else {
                    const err = data.message || 'Error occurred while contacting AI Assistant.';
                    this.errorMessage = err;
                    this.messages.push({
                        role: 'assistant',
                        content: '⚠️ **Notice:** ' + err,
                        activity: data.activity || [],
                        time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
                    });
                }
            } catch (err) {
                this.loading = false;
                this.errorMessage = err.message;
                this.messages.push({
                    role: 'assistant',
                    content: '⚠️ **Network Failure:** ' + err.message,
                    activity: [],
                    time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
                });
            }

            this.$nextTick(() => {
                this.scrollDown();
                if (window.lucide) window.lucide.createIcons();
            });
        },

        formatMarkdown(text) {
            if (!text) return '';
            let escaped = text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');

            // 1. Triple backtick code blocks: ```lang ... ```
            escaped = escaped.replace(/```([a-zA-Z0-9_\-\.]*)\n([\s\S]*?)```/g, function(match, lang, code) {
                const cleanCode = code.trim();
                const displayLang = lang || 'output';
                return '<div class="code-card my-2 rounded-xl bg-slate-950 border border-slate-800 text-slate-100 p-2.5 font-mono text-[11px] leading-relaxed relative group">' +
                    '<div class="flex justify-between items-center pb-1 mb-1.5 border-b border-slate-800 text-[10px] text-slate-400">' +
                        '<span class="font-bold uppercase tracking-wider text-indigo-400">' + displayLang + '</span>' +
                        '<button type="button" onclick="copyCode(this)" class="px-1.5 py-0.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 text-[9px] transition">Copy</button>' +
                    '</div>' +
                    '<pre class="overflow-x-auto whitespace-pre-wrap max-h-56"><code>' + cleanCode + '</code></pre>' +
                '</div>';
            });

            // 2. Inline code: `code`
            escaped = escaped.replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-100 text-indigo-700 font-mono text-[11px] font-semibold">$1</code>');

            // 3. Bold: **text**
            escaped = escaped.replace(/\*\*([^*]+)\*\*/g, '<strong class="font-bold text-slate-900">$1</strong>');

            // 4. Bullet lists: - item or * item
            escaped = escaped.replace(/^\s*[-*]\s+(.+)$/gm, '<div class="flex items-start gap-1.5 my-0.5"><span class="text-indigo-500 font-bold shrink-0">•</span><span>$1</span></div>');

            // 5. Paragraph double newlines
            escaped = escaped.replace(/\n\n/g, '<div class="h-2"></div>');

            // 6. Single newlines
            escaped = escaped.replace(/\n/g, '<br>');

            return escaped;
        }
    };
}

document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) window.lucide.createIcons();
});
document.addEventListener('alpine:initialized', () => {
    if (window.lucide) {
        setTimeout(() => window.lucide.createIcons(), 60);
    }
});
</script>
@endsection
