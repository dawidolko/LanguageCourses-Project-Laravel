{{-- How much of a course is behind the learner: words first, the bar repeats them. Expects $plan from Enrollment::plan(). --}}
@props(['plan'])

@php
    $lcDone = count(array_filter($plan, fn ($entry) => $entry['done']));
    $lcAll = count($plan);
@endphp

<div {{ $attributes->class('lc-progress') }}>
    <span>{{ $lcDone }} z {{ $lcAll }} lekcji</span>
    <span class="lc-progress-bar" aria-hidden="true"><span style="width: {{ $lcAll ? round(100 * $lcDone / $lcAll) : 0 }}%"></span></span>
</div>
