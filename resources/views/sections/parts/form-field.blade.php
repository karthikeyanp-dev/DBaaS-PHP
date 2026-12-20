{{--
    One field of a form, from its description (App\Cms\FormFields): the label with "(required)" on its line, the
    control, its hint and, when it is wrong, what is wrong with it. Of a single choice, such as "Send it by", the first
    option is chosen. Choices are a fieldset with a legend; its first box carries the field's id, so that the summary
    of problems can lead to it. The tick box is drawn by the form itself, because its words end with links.

    @include('sections.parts.form-field', ['field' => $field, 'form' => $type, 'words' => $words, 'problems' => $problems, 'values' => $values])
    $words: the forms group of the website's words ("required", "optional", the messages).
    $problems and $values: what a form sent without JavaScript came to (App\Forms\FormAnswer::state()), by field.
    resources/js/forms.ts shows and takes away the same problem in the same way.
--}}
@php
    $id = 'f-'.$form.'-'.$field['name'];
    // "(required)" stands out in the brand colour; "(optional)" is part of the label, as in the mockups.
    $mark = $field['required'] ? (string) ($words['required'] ?? '') : '';
    $optional = ! $field['required'] && ($field['marked'] ?? false) ? trim((string) ($words['optional'] ?? '')) : '';
    $hintId = ($field['hint'] ?? '') !== '' ? $id.'-hint' : null;
    $problem = is_string($problems[$field['name']] ?? null) ? $problems[$field['name']] : null;
    $describedBy = trim(($hintId ?? '').($problem !== null ? ' '.$id.'-error' : ''));
    $value = $values[$field['name']] ?? null;
    $text = is_string($value) ? $value : '';
    $prefix = trim((string) ($words['messages']['errorPrefix'] ?? ''));
@endphp
@if ($field['kind'] === 'choices')
    @php($several = $field['several'] ?? false)
    @php($chosen = $several ? (is_array($value) ? $value : []) : (in_array($text, array_column($field['options'] ?? [], 'value'), true) ? $text : ($field['options'][0]['value'] ?? '')))
    <fieldset data-field="{{ $field['name'] }}" class="m-0 min-w-0 border-0 p-0" @if ($problem !== null) aria-describedby="{{ $id }}-error" @endif>
        <legend class="mb-10 p-0 text-small font-semibold text-ink">
            {{ $field['label'] }}
            @if ($mark !== '')
                <span class="whitespace-nowrap font-medium text-brand">{{ $mark }}</span>
            @endif
        </legend>
        <div @class([
            'grid grid-cols-[repeat(auto-fit,minmax(min(100%,260px),1fr))] gap-x-20 gap-y-10' => ($field['look'] ?? '') === 'grid',
            'flex flex-wrap gap-x-20 gap-y-10' => ($field['look'] ?? '') === 'row',
            'flex flex-wrap gap-8' => ($field['look'] ?? '') === 'pills',
        ])>
            @foreach ($field['options'] ?? [] as $option)
                <label @class([
                    'cursor-pointer text-small text-ink',
                    'inline-flex items-center gap-8 rounded-full border border-field-line bg-white px-16 py-9' => ($field['look'] ?? '') === 'pills',
                    'flex items-start gap-10' => ($field['look'] ?? '') === 'grid',
                    'flex items-center gap-8' => ($field['look'] ?? '') === 'row',
                ])>
                    <input type="{{ $several ? 'checkbox' : 'radio' }}" name="{{ $field['name'] }}{{ $several ? '[]' : '' }}" value="{{ $option['value'] }}"
                        @if ($loop->first) id="{{ $id }}" @endif
                        @checked($several ? in_array($option['value'], $chosen, true) : $option['value'] === $chosen)
                        @class(['m-0 shrink-0 accent-brand', 'size-16' => ($field['look'] ?? '') === 'pills', 'size-18' => ($field['look'] ?? '') !== 'pills', 'mt-3' => ($field['look'] ?? '') === 'grid'])>
                    <span>{{ $option['label'] }}</span>
                </label>
            @endforeach
        </div>
        @if ($problem !== null)
            <p id="{{ $id }}-error" data-problem class="m-0 mt-8 text-14 font-medium text-error"><span class="sr-only">{{ $prefix }} </span>{{ $problem }}</p>
        @endif
    </fieldset>
@else
    <div data-field="{{ $field['name'] }}" class="flex min-w-0 flex-col gap-6">
        <label for="{{ $id }}" class="flex flex-wrap items-baseline gap-x-6 text-small font-semibold text-ink">
            {{ $field['label'] }}{{ $optional !== '' ? ' '.$optional : '' }}
            @if ($mark !== '')
                <span class="whitespace-nowrap font-medium text-brand">{{ $mark }}</span>
            @endif
        </label>
        @switch($field['kind'])
            @case('select')
                <select id="{{ $id }}" name="{{ $field['name'] }}" @class(['form-field', 'border-error' => $problem !== null])
                    @if (($field['autocomplete'] ?? '') !== '') autocomplete="{{ $field['autocomplete'] }}" @endif
                    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                    @if ($problem !== null) aria-invalid="true" @endif
                    @if ($field['required']) required aria-required="true" @endif>
                    <option value="">{{ $field['first'] ?? '' }}</option>
                    @foreach ($field['options'] ?? [] as $option)
                        <option value="{{ $option['value'] }}" @selected($option['value'] === $text)>{{ $option['label'] }}</option>
                    @endforeach
                </select>
                @break
            @case('message')
                <textarea id="{{ $id }}" name="{{ $field['name'] }}" rows="5" maxlength="{{ $field['max'] ?? 1000 }}" @class(['form-field resize-y', 'border-error' => $problem !== null])
                    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                    @if ($problem !== null) aria-invalid="true" @endif
                    @if ($field['required']) required aria-required="true" @endif>{{ $text }}</textarea>
                @break
            @case('file')
                <input type="file" id="{{ $id }}" name="{{ $field['name'] }}" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                    @class(['form-field', 'border-error' => $problem !== null])
                    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                    @if ($problem !== null) aria-invalid="true" @endif
                    @if ($field['required']) required aria-required="true" @endif>
                @break
            @default
                <input type="{{ $field['type'] ?? 'text' }}" id="{{ $id }}" name="{{ $field['name'] }}" @class(['form-field', 'border-error' => $problem !== null])
                    @if ($text !== '') value="{{ $text }}" @endif
                    @isset($field['max']) maxlength="{{ $field['max'] }}" @endisset
                    @if (($field['autocomplete'] ?? '') !== '') autocomplete="{{ $field['autocomplete'] }}" @endif
                    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                    @if ($problem !== null) aria-invalid="true" @endif
                    @if ($field['required']) required aria-required="true" @endif>
        @endswitch
        @if ($hintId !== null)
            <span id="{{ $hintId }}" class="text-13 text-muted">{{ $field['hint'] }}</span>
        @endif
        @if ($problem !== null)
            <p id="{{ $id }}-error" data-problem class="m-0 text-14 font-medium text-error"><span class="sr-only">{{ $prefix }} </span>{{ $problem }}</p>
        @endif
    </div>
@endif
