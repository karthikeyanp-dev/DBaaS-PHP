{{--
    A page or a service of the website (App\Cms\Draw::page): the top of the page, then its sections in order, inside the
    frame of every page (<x-site.layout>). In the editor's canvas ($edit set) hidden sections are drawn too.

    $page: the page as App\Cms\PageData gives it. $shared: see App\Cms\Draw. $edit: null for visitors.
--}}
@use('App\Cms\Draw')
@use('App\Cms\EditMarks')
<x-site.layout :shared="$shared" :edit="$edit" :title="$shared['head']['title'] ?? ''" :description="$shared['head']['description'] ?? ''">
    @include('sections.hero', ['section' => is_array($page['hero'] ?? null) ? $page['hero'] : [], 'path' => 'hero', 'shared' => $shared, 'edit' => $edit])
    @foreach (EditMarks::shown($page['sections'] ?? [], $edit) as $section)
        @if (is_string($section['type'] ?? null) && is_string($section['id'] ?? null))
            @includeIf(Draw::view($section['type']), ['section' => $section, 'path' => 'sections.'.$section['id'], 'shared' => $shared, 'edit' => $edit])
        @endif
    @endforeach
</x-site.layout>
