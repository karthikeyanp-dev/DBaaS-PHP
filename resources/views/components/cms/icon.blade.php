{{--
    An icon of design/icons/ as inline SVG (App\Cms\Icons). Without a name it draws nothing, so an optional icon that
    was left empty leaves no gap. Other attributes, such as class, go onto the <svg>.

    <x-cms.icon name="cloud" class="size-20 text-brand" />
--}}
@props(['name' => null])
@if (is_string($name) && $name !== '')
    {!! \App\Cms\Icons::svg($name, array_map(strval(...), $attributes->getAttributes())) !!}
@endif
