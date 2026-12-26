{{-- In the demo the panel can be looked at but not changed (App\Http\Middleware\DemoMode); the page says so before a form is filled in. --}}
@if (config('demo.enabled'))
    <div class="alert alert-info">{{ __('demo_readonly') }}</div>
@endif
