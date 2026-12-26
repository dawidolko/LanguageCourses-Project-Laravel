{{--
    One photograph of the project in two sizes (App\Support\Photos). Its author
    and licence are on the credits page, which reads the same list.

    Expects:
      $name     - key in config/photos.php
      $sizes    - how wide it is shown, for the browser's choice of file
      $eager    - true for the picture of the first screen
      $silent   - true where the text beside it already says what it shows
--}}
@props(['name', 'sizes' => '100vw', 'eager' => false, 'silent' => false])

<img {{ $attributes }} src="{{ \App\Support\Photos::url($name, 640) }}" srcset="{{ \App\Support\Photos::srcset($name) }}" sizes="{{ $sizes }}"
     alt="{{ $silent ? '' : \App\Support\Photos::info($name)['alt'] }}" width="1280" height="854" decoding="async"
     @if ($eager) fetchpriority="high" @else loading="lazy" @endif>
