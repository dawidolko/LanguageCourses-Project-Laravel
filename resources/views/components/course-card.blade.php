{{--
    One course in a list (home page and course list). The order is the order
    of the choice: which course, what it is made of and who leads it, what it
    is about. The whole card is one link, named by the title; the flag repeats
    the language, so it stays silent.

    Expects: $course with lessons_count and its teacher.
--}}
@props(['course'])

<article class="showcase">
    <div class="showcase-banner">
        <img src="{{ asset('storage/img/' . $course->path) }}" alt="" class="product-img" width="480" height="320" loading="lazy" decoding="async">
    </div>

    <div class="showcase-head">
        <h3 class="showcase-title"><a href="{{ route('courses.show', ['id' => $course->id]) }}">{{ $course->name }}</a></h3>
        <p class="lc-card-facts">
            <span>{{ $course->language }}</span>
            <span>{{ \App\Support\Polish::lessons($course->lessons_count) }}</span>
        </p>
    </div>

    <div class="showcase-body">
        @if ($course->description)
            <p class="lc-card-excerpt">{{ $course->description }}</p>
        @endif
        <p class="lc-card-foot">
            @if ($course->teacher)
                <span><i class="bi bi-person" aria-hidden="true"></i> <span class="lc-visually-hidden">Prowadzi:</span> {{ $course->teacher->name }}</span>
            @endif
            <span class="lc-card-more" aria-hidden="true">Plan lekcji <i class="bi bi-arrow-right"></i></span>
        </p>
    </div>
</article>
