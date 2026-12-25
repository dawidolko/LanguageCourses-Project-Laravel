{{--
    The one avatar of the site (App\Support\Avatar): the picture a person
    uploaded, otherwise the initials on the colour of the name.

    Expects:
      $user  - User, or null for a deleted account
      $size  - sm (header, tables) or lg (profile, settings)
      $label - set it only where the name does not stand next to the avatar;
               otherwise the avatar is decoration and stays silent
--}}
@props(['user' => null, 'size' => 'sm', 'label' => null])

@php
    $lcName = $user?->name ?? '';
    $lcPicture = \App\Support\Avatar::picture($user);
@endphp

@if ($lcPicture)
    <img {{ $attributes->class("lc-avatar lc-avatar--$size") }} src="{{ $lcPicture }}" alt="{{ $label }}" width="96" height="96" decoding="async">
@else
    <span {{ $attributes->class("lc-avatar lc-avatar--$size") }} style="background: {{ \App\Support\Avatar::ink($lcName) }}" @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>{{ \App\Support\Avatar::initials($lcName) }}</span>
@endif
