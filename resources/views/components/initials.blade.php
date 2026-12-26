{{-- The initials of a teacher on the colour of the name, like the avatar of a person without a picture. --}}
@props(['name', 'size' => 'sm'])

<span {{ $attributes->class("lc-avatar lc-avatar--$size") }} style="background: {{ \App\Support\Avatar::ink($name) }}" aria-hidden="true">{{ \App\Support\Avatar::initials($name) }}</span>
