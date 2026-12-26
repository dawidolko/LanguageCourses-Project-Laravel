{{--
    The picture of a course: the photograph of the project, or the picture kept
    in "path" (an upload of the administrator, or the flag). The title stands
    next to it, so in lists it is silent.
--}}
@props(['course', 'sizes' => '100vw', 'eager' => false, 'silent' => true])

@if ($course->photoKey())
    <x-photo :name="$course->photoKey()" :sizes="$sizes" :eager="$eager" :silent="$silent" {{ $attributes }} />
@else
    <img {{ $attributes }} src="{{ $course->picture() }}" alt="" width="480" height="320" decoding="async" @if ($eager) fetchpriority="high" @else loading="lazy" @endif>
@endif
