{{--
    Steps one after the other (sections/ProcessSteps.php), in four looks:
    - dark: "How we engage" of mockup 01-Home, a word and a large number above each step, on dark purple;
    - timeline: "Our journey" of mockup 02-About, a dot on a line and a small label above each step;
    - numbered: the steps in a column, each behind a number in a circle, the heading beside them;
    - panel: the same with a dark panel of figures under the heading, as "How it works" of mockup 05-Service-Detail.
    The line of the time line takes the outline colour: the mockup's own pink is not one of the design's colours.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $variant = $section['variant'] ?? 'dark';
    $dark = $variant === 'dark';
    $steps = EditMarks::shown($section['steps'] ?? [], $edit);
    $background = $section['background'] ?? 'white';
    $headingId = 'h-'.($section['id'] ?? '');
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
    $aside = is_array($section['aside'] ?? null) ? $section['aside'] : [];
    $figures = EditMarks::shown($aside['items'] ?? [], $edit);
    $stepLabel = trim((string) ($section['stepLabel'] ?? ''));
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'processSteps') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
    @class(['bg-deep' => $dark, 'bg-white' => ! $dark && $background === 'white', 'bg-tint' => ! $dark && $background !== 'white'])
>
    <div class="mx-auto max-w-page px-24 py-104 max-640:py-64">
        @if ($variant === 'numbered' || $variant === 'panel')
            <div class="flex flex-wrap gap-56">
                <div class="min-w-0 flex-[1_1_360px]">
                    <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :id="$headingId" />
                    @if ($variant === 'panel' && ($figures !== [] || $edit !== null))
                        <div class="mt-28 rounded-card bg-deep p-28 text-on-dark-2">
                            <x-cms.text :value="$aside['title'] ?? null" :path="$path.'.aside.title'" :edit="$edit" class="mb-16 font-semibold text-white" />
                            <x-cms.items :path="$path.'.aside.items'" :edit="$edit" as="dl" class="m-0">
                                @foreach ($figures as $figure)
                                    @php($at = $path.'.aside.items.'.$figure['id'])
                                    <x-cms.item :item="$figure" :edit="$edit" @class(['flex justify-between gap-16 border-t border-deep-line pt-10', 'pb-10' => ! $loop->last])>
                                        <dt><x-cms.text :value="$figure['label'] ?? null" :path="$at.'.label'" :edit="$edit" as="span" /></dt>
                                        <dd class="m-0 text-right font-semibold text-white"><x-cms.text :value="$figure['value'] ?? null" :path="$at.'.value'" :edit="$edit" as="span" /></dd>
                                    </x-cms.item>
                                @endforeach
                            </x-cms.items>
                        </div>
                    @endif
                </div>

                <x-cms.items :path="$path.'.steps'" :edit="$edit" as="ol" class="m-0 min-w-0 flex-[1.4_1_520px] list-none p-0">
                    @foreach ($steps as $step)
                        @php($at = $path.'.steps.'.$step['id'])
                        <x-cms.item :item="$step" :edit="$edit" as="li" class="flex gap-24 border-t border-line py-28">
                            <span class="flex size-52 shrink-0 items-center justify-center rounded-full bg-brand font-heading text-lead font-extrabold text-white" aria-hidden="true">{{ $loop->iteration }}</span>
                            <div class="min-w-0">
                                <x-cms.text :value="$step['title'] ?? null" :path="$at.'.title'" :edit="$edit" as="h3" class="mb-6 text-21 font-bold" />
                                <x-cms.text :value="$step['text'] ?? null" :path="$at.'.text'" :edit="$edit" kind="paragraph" class="m-0 max-w-640 text-16" />
                            </div>
                        </x-cms.item>
                    @endforeach
                </x-cms.items>
            </div>
        @else
            <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :dark="$dark" :id="$headingId"
                @class(['mb-48' => $dark, 'mb-56' => ! $dark]) />

            <x-cms.items :path="$path.'.steps'" :edit="$edit" as="ol" @class(['m-0 flex list-none flex-wrap p-0', 'gap-32' => $dark, 'gap-40' => ! $dark])>
                @foreach ($steps as $step)
                    @php($at = $path.'.steps.'.$step['id'])
                    @if ($dark)
                        <x-cms.item :item="$step" :edit="$edit" as="li" class="min-w-0 flex-[1_1_240px] border-t-2 border-brand pt-14">
                            <p class="mb-14 flex items-baseline gap-12 font-heading text-lilac">
                                @if ($stepLabel !== '')
                                    <span class="text-eyebrow uppercase">{{ $stepLabel }}</span>
                                @endif
                                <span class="text-38 leading-none font-extrabold tracking-heading opacity-45">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            </p>
                            <x-cms.text :value="$step['title'] ?? null" :path="$at.'.title'" :edit="$edit" as="h3" class="mb-8 text-21 font-bold text-white" />
                            <x-cms.text :value="$step['text'] ?? null" :path="$at.'.text'" :edit="$edit" kind="paragraph" class="m-0 text-small text-on-dark-2" />
                        </x-cms.item>
                    @else
                        <x-cms.item :item="$step" :edit="$edit" as="li" class="relative min-w-0 flex-[1_1_280px] border-t-2 border-outline pt-28">
                            <span class="absolute -top-8 left-0 size-14 rounded-full bg-brand" aria-hidden="true"></span>
                            <x-cms.text :value="$step['label'] ?? null" :path="$at.'.label'" :edit="$edit" class="mb-8 text-eyebrow uppercase text-brand" />
                            <x-cms.text :value="$step['title'] ?? null" :path="$at.'.title'" :edit="$edit" as="h3" class="mb-10 text-22 font-bold" />
                            <x-cms.text :value="$step['text'] ?? null" :path="$at.'.text'" :edit="$edit" kind="paragraph" class="m-0 text-16" />
                        </x-cms.item>
                    @endif
                @endforeach
            </x-cms.items>
        @endif
    </div>
</section>
