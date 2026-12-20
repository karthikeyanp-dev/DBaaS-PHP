{{--
    The line above a page's heading that says where it is (App\Cms\Breadcrumb), as mockup 05-Service-Detail draws it.
    Nothing for the home page, or when there is only the page itself.

    <x-site.breadcrumb :shared="$shared" :dark="$dark" />
--}}
@props(['shared', 'dark' => false])
@php($steps = is_array($shared['breadcrumb'] ?? null) ? $shared['breadcrumb'] : [])
@if (count($steps) > 1)
    <nav aria-label="{{ $shared['spoken']['breadcrumb'] ?? '' }}" {{ $attributes->class(['mb-24 text-14', 'text-on-dark-2' => $dark, 'text-muted' => ! $dark]) }}>
        <ol class="flex flex-wrap gap-8">
            @foreach ($steps as $step)
                <li class="flex gap-8">
                    @unless ($loop->first)
                        <span aria-hidden="true">/</span>
                    @endunless
                    @if ($loop->last)
                        <span aria-current="page" @class(['font-semibold', 'text-white' => $dark, 'text-deep' => ! $dark])>{{ $step['label'] }}</span>
                    @elseif ($step['href'] !== null)
                        <a href="{{ $step['href'] }}" @class(['no-underline', 'text-on-dark-2 hover:text-white' => $dark, 'text-muted hover:text-brand' => ! $dark])>{{ $step['label'] }}</a>
                    @else
                        <span>{{ $step['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
