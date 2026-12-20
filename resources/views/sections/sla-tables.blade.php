{{--
    Small tables and ticked lists next to each other (sections/SlaTables.php), as mockup 03-IT-Services draws "Service
    levels & performance audits": the tables on the left, the checklists on the right, under them when there is no
    room. A table scrolls sideways on its own on a small screen, and can be scrolled by keyboard. A column without a
    heading is left out.

    $section: the section as App\Cms\PageData gives it. $path: "sections.<id>". $edit: null for visitors.
--}}
@use('App\Cms\EditMarks')
@php
    $tables = EditMarks::shown($section['tables'] ?? [], $edit);
    $checklists = EditMarks::shown($section['checklists'] ?? [], $edit);
    $background = $section['background'] ?? 'tint';
    $headingId = 'h-'.($section['id'] ?? '');
    $hasHeading = $edit !== null || trim((string) ($section['intro']['heading'] ?? '')) !== '';
    $widths = ['first' => 'w-2/5', 'second' => '', 'third' => ''];
@endphp
<section
    {{ EditMarks::section($edit, $section, $section['id'] ?? '', 'slaTables') }}
    @if (($section['anchor'] ?? '') !== '') id="{{ $section['anchor'] }}" @endif
    @if ($hasHeading) aria-labelledby="{{ $headingId }}" @endif
    @class(['bg-white' => $background === 'white', 'bg-tint' => $background !== 'white'])
>
    <div class="mx-auto max-w-page px-24 py-104 max-640:py-64">
        <x-site.section-heading :heading="$section['intro'] ?? []" :path="$path.'.intro'" :edit="$edit" :id="$headingId" class="mb-44 max-w-760" />

        <div class="flex flex-wrap gap-24">
            @if ($tables !== [] || $edit !== null)
                <x-cms.items :path="$path.'.tables'" :edit="$edit" class="flex min-w-0 flex-[1_1_560px] flex-col gap-32">
                    @foreach ($tables as $table)
                        @php
                            $at = $path.'.tables.'.$table['id'];
                            $headings = is_array($table['headings'] ?? null) ? $table['headings'] : [];
                            $columns = array_values(array_filter(['first', 'second', 'third'], fn (string $column): bool => $edit !== null || trim((string) ($headings[$column] ?? '')) !== ''));
                            $rows = EditMarks::shown($table['rows'] ?? [], $edit);
                            $titleId = 't-'.$table['id'];
                        @endphp
                        <x-cms.item :item="$table" :edit="$edit" class="flex flex-col gap-14">
                            <x-cms.text :value="$table['title'] ?? null" :path="$at.'.title'" :edit="$edit" as="h3" :id="$titleId" class="m-0 text-20 font-bold" />
                            <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="{{ $titleId }}">
                                <table class="w-full min-w-520 border-separate border-spacing-0 overflow-clip rounded-16 border border-line bg-white">
                                    <thead>
                                        <tr>
                                            @foreach ($columns as $column)
                                                <th scope="col" class="{{ $widths[$column] }} border-b border-line bg-tint px-18 py-14 text-left text-eyebrow tracking-label uppercase text-muted">
                                                    <x-cms.text :value="$headings[$column] ?? null" :path="$at.'.headings.'.$column" :edit="$edit" as="span" />
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <x-cms.items :path="$at.'.rows'" :edit="$edit" as="tbody">
                                        @foreach ($rows as $row)
                                            <x-cms.item :item="$row" :edit="$edit" as="tr">
                                                @foreach ($columns as $column)
                                                    @php($cell = $at.'.rows.'.$row['id'].'.'.$column)
                                                    @if ($loop->first)
                                                        <th scope="row" @class(['px-18 py-16 text-left align-top text-small font-semibold text-ink', 'border-b border-line' => ! $loop->parent->last])>
                                                            <x-cms.text :value="$row[$column] ?? null" :path="$cell" :edit="$edit" as="span" />
                                                        </th>
                                                    @else
                                                        <td @class(['px-18 py-16 align-top text-small', 'border-b border-line' => ! $loop->parent->last])>
                                                            <x-cms.text :value="$row[$column] ?? null" :path="$cell" :edit="$edit" as="span" />
                                                        </td>
                                                    @endif
                                                @endforeach
                                            </x-cms.item>
                                        @endforeach
                                    </x-cms.items>
                                </table>
                            </div>
                        </x-cms.item>
                    @endforeach
                </x-cms.items>
            @endif

            @if ($checklists !== [] || $edit !== null)
                <x-cms.items :path="$path.'.checklists'" :edit="$edit" class="flex min-w-0 flex-[1_1_380px] flex-col gap-14">
                    @foreach ($checklists as $checklist)
                        @php($at = $path.'.checklists.'.$checklist['id'])
                        <x-cms.item :item="$checklist" :edit="$edit" @class(['rounded-card p-28', 'bg-tint' => $background === 'white', 'bg-white' => $background !== 'white'])>
                            <x-cms.text :value="$checklist['title'] ?? null" :path="$at.'.title'" :edit="$edit" as="h3" class="mb-14 text-19 font-bold" />
                            <x-cms.items :path="$at.'.items'" :edit="$edit" as="ul" class="m-0 flex list-none flex-col gap-10 p-0 text-small">
                                @foreach (EditMarks::shown($checklist['items'] ?? [], $edit) as $point)
                                    <x-cms.item :item="$point" :edit="$edit" as="li" class="flex gap-10">
                                        <x-cms.icon name="check" class="size-20 shrink-0 text-brand" />
                                        <x-cms.text :value="$point['text'] ?? null" :path="$at.'.items.'.$point['id'].'.text'" :edit="$edit" as="span" />
                                    </x-cms.item>
                                @endforeach
                            </x-cms.items>
                        </x-cms.item>
                    @endforeach
                </x-cms.items>
            @endif
        </div>
    </div>
</section>
