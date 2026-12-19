{{--
    Preloads the Latin files of both fonts, so headings and text are drawn in them from the first paint
    (resources/css/fonts.css). Put it in the <head> before the stylesheet.
--}}
@foreach (['resources/fonts/plus-jakarta-sans-latin.woff2', 'resources/fonts/inter-latin.woff2'] as $font)
    <link rel="preload" href="{{ Vite::asset($font) }}" as="font" type="font/woff2" crossorigin>
@endforeach
