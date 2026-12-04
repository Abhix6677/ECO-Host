{{--
    EcoHost support widget — a "leave a message" form that creates a real
    support ticket (POST /support/tickets). It is NOT a live chat: it never
    claims a human is online, never shows an "Online" badge, and never
    fakes replies. Support answers tickets by email.
--}}
<div x-data="{ supportWidgetOpen: false }" class="fixed bottom-4 right-4 sm:bottom-5 sm:right-5 z-50">
    {{-- Floating button --}}
    <button type="button"
            @click="supportWidgetOpen = !supportWidgetOpen"
            :aria-expanded="supportWidgetOpen"
            aria-label="Leave a message for EcoHost support"
            class="w-14 h-14 rounded-full bg-[var(--eh-primary)] hover:bg-[var(--eh-primary-dark)] text-white shadow-lg shadow-indigo-500/30 flex items-center justify-center transition">
        <span x-show="!supportWidgetOpen">
            <i data-lucide="message-circle" class="w-6 h-6"></i>
        </span>
        <span x-show="supportWidgetOpen" x-cloak>
            <i data-lucide="x" class="w-6 h-6"></i>
        </span>
    </button>

    {{-- Message panel --}}
    <div x-show="supportWidgetOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="absolute bottom-16 right-0 w-[calc(100vw-2.5rem)] max-w-sm bg-white border border-[var(--eh-card-border)] rounded-2xl shadow-2xl overflow-hidden">
        <div class="bg-[var(--eh-ink)] px-5 py-4">
            <p class="font-heading font-extrabold text-white text-base">Leave a message</p>
            <p class="text-indigo-200 text-xs mt-0.5 leading-relaxed">No live chat yet — your message opens a support ticket and we reply by email.</p>
        </div>

        <form method="POST" action="{{ route('support.tickets.store') }}" class="p-5 space-y-3">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="widget-name" class="block text-[11px] font-bold text-[var(--eh-ink)] mb-1">Name</label>
                    <input id="widget-name" name="name" type="text" required maxlength="120"
                           value="{{ auth()->user()->name ?? '' }}"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="widget-email" class="block text-[11px] font-bold text-[var(--eh-ink)] mb-1">Email</label>
                    <input id="widget-email" name="email" type="email" required maxlength="255"
                           value="{{ auth()->user()->email ?? '' }}"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>
            <div>
                <label for="widget-subject" class="block text-[11px] font-bold text-[var(--eh-ink)] mb-1">Subject</label>
                <input id="widget-subject" name="subject" type="text" required maxlength="200"
                       class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       placeholder="How can we help?">
            </div>
            <div>
                <label for="widget-message" class="block text-[11px] font-bold text-[var(--eh-ink)] mb-1">Message</label>
                <textarea id="widget-message" name="message" rows="3" required maxlength="10000"
                          class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                          placeholder="Describe your issue…"></textarea>
            </div>
            <button type="submit"
                    class="w-full py-2.5 px-4 bg-gradient-to-r from-[var(--eh-primary)] to-[var(--eh-primary-2)] text-white font-bold rounded-xl text-sm shadow-md shadow-indigo-500/20 transition">
                Send message
            </button>
            <p class="text-[11px] text-[var(--eh-text-subtle)] text-center leading-relaxed">
                Prefer the full form? <a href="{{ route('support.contact') }}" class="text-[var(--eh-primary)] font-semibold hover:underline">Contact support</a>
                · <a href="{{ route('kb.index') }}" class="text-[var(--eh-primary)] font-semibold hover:underline">Help centre</a>
            </p>
        </form>
    </div>
</div>
