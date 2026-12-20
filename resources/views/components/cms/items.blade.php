{{--
    A list of the content, such as the cards of a section. It marks the list for the editor, which drags and moves its
    items; each item is an <x-cms.item>. Loop over \App\Cms\EditMarks::shown($items, $edit), so visitors do not get the
    hidden ones. Other attributes go onto the element.

    <x-cms.items :path="$path.'.cards'" :edit="$edit" class="grid gap-20">
        @foreach (\App\Cms\EditMarks::shown($section['cards'] ?? [], $edit) as $card)
            <x-cms.item :item="$card" :edit="$edit">…</x-cms.item>
        @endforeach
    </x-cms.items>
--}}
@props(['path', 'edit' => null, 'as' => 'div'])
@php($tag = in_array($as, ['div', 'ul', 'ol', 'dl', 'tbody'], true) ? $as : 'div')
<{{ $tag }} {{ \App\Cms\EditMarks::list($edit, $path) }} {{ $attributes }}>{{ $slot }}</{{ $tag }}>
