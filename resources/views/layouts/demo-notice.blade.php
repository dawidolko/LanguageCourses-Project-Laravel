{{-- The public demo says what it is under the header of every page, and why a refused action did nothing. --}}
@if (config('demo.enabled'))
    <section class="lc-demo-notice" aria-label="Wersja pokazowa"><p>{{ __('demo_notice') }}</p></section>
    @if (session('demo_refused'))
        <div class="lc-shell mt-4">
            <div class="alert alert-info" role="alert">{{ __('demo_refused') }}</div>
        </div>
    @endif
@endif
