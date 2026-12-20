{{--
    One item of an <x-cms.items> list, marked with its id for the editor. Other attributes go onto the element.
--}}
@props(['item', 'edit' => null, 'as' => 'div'])
@php($tag = in_array($as, ['div', 'li', 'article', 'tr'], true) ? $as : 'div')
<{{ $tag }} {{ \App\Cms\EditMarks::item($edit, $item) }} {{ $attributes }}>{{ $slot }}</{{ $tag }}>
