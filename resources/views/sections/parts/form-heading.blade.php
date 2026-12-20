{{--
    The small label, heading and introduction of a form: large (as a section heading) beside the CV and certificate
    forms, smaller inside the panel of the contact and quote forms.

    @include('sections.parts.form-heading', ['large' => true])   with $section, $path, $edit and $headingId of the form
--}}
<div>
    <x-cms.text :value="$section['eyebrow'] ?? null" :path="$path.'.eyebrow'" :edit="$edit" class="mb-14 text-eyebrow uppercase text-brand" />
    <x-cms.text :value="$section['title'] ?? null" :path="$path.'.title'" :edit="$edit" as="h2" :id="$headingId"
        @class(['m-0 font-extrabold', 'text-h2' => $large, 'mb-6 text-30' => ! $large]) />
    <x-cms.text :value="$section['intro'] ?? null" :path="$path.'.intro'" :edit="$edit" kind="paragraph"
        @class(['m-0', 'mt-18' => $large, 'text-16' => ! $large]) />
</div>
