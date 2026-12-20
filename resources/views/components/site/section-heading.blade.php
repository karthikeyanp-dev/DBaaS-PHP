{{--
    The small label, heading and introduction above a section (App\Cms\Field::heading()). Visitors get none of it when
    the heading is empty; the editor always shows the three, so they can be filled in.

    <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :dark="$dark" :id="$headingId" />
--}}
@props(['heading' => [], 'path', 'edit' => null, 'dark' => false, 'id' => null])
@php($heading = is_array($heading) ? $heading : [])
@if ($edit !== null || trim((string) ($heading['heading'] ?? '')) !== '')
    <div {{ $attributes->class(['max-w-720']) }}>
        <x-cms.text :value="$heading['eyebrow'] ?? null" :path="$path.'.eyebrow'" :edit="$edit"
            @class(['mb-14 text-eyebrow uppercase', 'text-lilac' => $dark, 'text-brand' => ! $dark]) />
        <x-cms.text :value="$heading['heading'] ?? null" :path="$path.'.heading'" :edit="$edit" as="h2" :id="$id"
            @class(['m-0 text-h2 font-extrabold', 'text-white' => $dark]) />
        <x-cms.text :value="$heading['intro'] ?? null" :path="$path.'.intro'" :edit="$edit" kind="paragraph"
            @class(['mt-18', 'text-on-dark' => $dark]) />
    </div>
@endif
