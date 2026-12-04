{{--
    Currency selector (INR / USD). Posts to CurrencyController@set, which
    stores the choice in the session. Prices are stored in INR and
    converted for DISPLAY only via App\Support\Currency — the USD rate
    is fetched live (cached 6h) with the static config rate as fallback
    and is labelled indicative below; it is not a billing rate.
--}}
<form method="POST" action="{{ route('currency.set') }}" class="inline-flex items-center">
    @csrf
    <div class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-50 p-0.5" role="group" aria-label="Display currency">
        <button type="submit" name="currency" value="INR"
                class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition {{ \App\Support\Currency::current() === 'INR' ? 'bg-white text-[var(--eh-ink)] shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
            ₹ INR
        </button>
        <button type="submit" name="currency" value="USD"
                class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition {{ \App\Support\Currency::current() === 'USD' ? 'bg-white text-[var(--eh-ink)] shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
            $ USD
        </button>
    </div>
    @if (\App\Support\Currency::current() === 'USD')
        <span class="ml-2 text-[11px] text-[var(--eh-text-subtle)] hidden sm:inline">USD prices are indicative</span>
    @endif
</form>
