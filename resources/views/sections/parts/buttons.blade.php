{{--
    The buttons of a section (App\Cms\Field::buttons()), in a row that wraps. Visitors get nothing without buttons.

    @include('sections.parts.buttons', ['dark' => true])   with $buttons, $path and $edit of the section
--}}
@if ($buttons !== [] || $edit !== null)
    <x-cms.items :path="$path.'.buttons'" :edit="$edit" class="flex flex-wrap gap-12">
        @foreach ($buttons as $button)
            <x-cms.item :item="$button" :edit="$edit">
                <x-cms.link-button :link="$button['link'] ?? null" :path="$path.'.buttons.'.$button['id'].'.link'" :edit="$edit" :dark="$dark" />
            </x-cms.item>
        @endforeach
    </x-cms.items>
@endif
