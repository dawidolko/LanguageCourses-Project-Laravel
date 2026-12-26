{{--
    One labelled control of an admin form with its hint and error. The control
    itself is the slot when the plain text input is not enough.
--}}
@props(['name', 'label', 'id' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'max' => 255, 'required' => false, 'rows' => null])

@php
    $lcId = $id ?? $name;
    $lcDescribed = trim(($hint ? "$lcId-hint " : '').($errors->has($name) ? "$lcId-error" : ''));
@endphp

<div {{ $attributes->class('lc-field') }}>
    <label for="{{ $lcId }}">{{ $label }}</label>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @elseif ($rows)
        <textarea class="form-control @error($name) is-invalid @enderror" id="{{ $lcId }}" name="{{ $name }}" rows="{{ $rows }}" maxlength="{{ $max }}" @required($required) @if ($lcDescribed) aria-describedby="{{ $lcDescribed }}" @endif @error($name) aria-invalid="true" @enderror>{{ $value }}</textarea>
    @else
        <input class="form-control @error($name) is-invalid @enderror" id="{{ $lcId }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" @if ($type === 'number') min="0" max="{{ $max }}" inputmode="numeric" @elseif ($type !== 'time') maxlength="{{ $max }}" @endif @required($required) @if ($lcDescribed) aria-describedby="{{ $lcDescribed }}" @endif @error($name) aria-invalid="true" @enderror>
    @endif
    @if ($hint)
        <span class="lc-hint" id="{{ $lcId }}-hint">{{ $hint }}</span>
    @endif
    @error($name)
        <span class="invalid-feedback" id="{{ $lcId }}-error">{{ $message }}</span>
    @enderror
</div>
