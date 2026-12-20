{{--
    A text of the content: short text (kind "text") or text with line breaks (kind "paragraph"). Visitors get nothing for
    an empty text, so an optional one leaves no gap. In the editor it is always drawn, empty or not, so it can be clicked
    and typed into; the editor adds the field's name as a hint where it is empty. Other attributes go onto the element.

    <x-cms.text :value="$section['heading'] ?? null" :path="$path.'.heading'" :edit="$edit" as="h2" class="text-h2" />
--}}
@props(['value' => null, 'path', 'edit' => null, 'as' => 'p', 'kind' => 'text'])
@php
    $text = is_string($value) ? $value : '';
    $tag = in_array($as, ['p', 'span', 'h1', 'h2', 'h3', 'h4', 'div', 'strong'], true) ? $as : 'p';
@endphp
@if ($edit !== null)
    <{{ $tag }} {{ \App\Cms\EditMarks::field($edit, $path, $kind) }} {{ $attributes }}>{{ $text }}</{{ $tag }}>
@elseif (trim($text) !== '')
    <{{ $tag }} {{ $attributes }}>{!! $kind === 'paragraph' ? nl2br(e($text), false) : e($text) !!}</{{ $tag }}>
@endif
