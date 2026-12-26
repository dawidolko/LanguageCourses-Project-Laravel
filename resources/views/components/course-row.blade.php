{{--
    One course in a list: the photograph, then the order of the choice, which is
    what it is, at what level and how long, when it meets and what it costs. The
    whole row is one link, named by the title.

    Expects: $course from Course::forList(); $heading is the level of the title.
--}}
@props(['course', 'heading' => 'h3', 'brief' => false])

@php $lcStart = \App\Support\Timetable::starts($course, 1)[0] ?? null; @endphp

<li {{ $attributes->class(['lc-course', 'lc-course--brief' => $brief]) }}>
    <x-course-picture :course="$course" class="lc-course-photo" sizes="(min-width: 768px) 240px, 128px" />

    <div class="lc-course-main">
        <{{ $heading }} class="lc-course-title"><a href="{{ route('courses.show', ['id' => $course->id]) }}">{{ $course->name }}</a></{{ $heading }}>
        <p class="lc-course-facts">
            <span><x-flag :language="$course->language" />{{ $course->language }}</span>
            @if ($course->level)
                <span><b>{{ $course->level }}</b> {{ $course->levelName() }}</span>
            @endif
            @if ($course->lessons_count)
                <span>{{ \App\Support\Polish::lessons($course->lessons_count) }}, {{ \App\Support\Polish::hours($course->minutes()) }}</span>
            @endif
        </p>
        @unless ($brief)
            <p class="lc-course-text">{{ $course->description }}</p>
            @if ($course->teacher)
                <p class="lc-course-teacher">Prowadzi {{ $course->teacher->name }}</p>
            @endif
        @endunless
    </div>

    <dl class="lc-course-side">
        <div>
            <dt class="lc-visually-hidden">Cena</dt>
            <dd class="lc-price">{{ \App\Support\Polish::price($course->price) }}</dd>
        </div>
        @if ($lcStart)
            <div>
                <dt>Najbliższy start</dt>
                <dd><time datetime="{{ $lcStart->toDateString() }}">{{ \App\Support\Polish::day($lcStart) }}</time></dd>
            </div>
        @endif
    </dl>
</li>
