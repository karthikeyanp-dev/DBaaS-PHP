{{--
    A page of the website (App\Cms\Draw::page): the top of the page, then its sections in order. The header, the footer,
    the cookie notice and the SEO fallbacks come in Phase 3. In the editor's canvas ($edit set) hidden sections are drawn
    too, and the page gets the canvas's script and styles (resources/js/canvas.ts); visitors get neither.

    $page: the page as App\Cms\PageData gives it. $edit: null for visitors.
--}}
@use('App\Cms\Draw')
@use('App\Cms\EditMarks')
<!DOCTYPE html>
<html lang="en-GB" @if ($edit !== null) data-cms-canvas @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ($page['seo']['title'] ?? '') !== '' ? $page['seo']['title'] : ($page['title'] ?? '') }}</title>
    @if (($page['seo']['description'] ?? '') !== '')
        <meta name="description" content="{{ $page['seo']['description'] }}">
    @endif
    <x-site.font-preload />
    @vite(['resources/css/site.css', 'resources/js/site.ts'])
    @if ($edit !== null)
        @vite(['resources/css/canvas.css', 'resources/js/canvas.ts'])
    @endif
</head>
<body>
<main id="main">
    @include('sections.hero', ['section' => is_array($page['hero'] ?? null) ? $page['hero'] : [], 'path' => 'hero', 'edit' => $edit])
    @foreach (EditMarks::shown($page['sections'] ?? [], $edit) as $section)
        @if (is_string($section['type'] ?? null) && is_string($section['id'] ?? null))
            @includeIf(Draw::view($section['type']), ['section' => $section, 'path' => 'sections.'.$section['id'], 'edit' => $edit])
        @endif
    @endforeach
</main>
</body>
</html>
