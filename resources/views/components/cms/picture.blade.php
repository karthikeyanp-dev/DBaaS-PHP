{{--
    A picture of Pictures & files, from the array App\Media\PictureData::of() makes. It announces only the widths that
    exist, so a small logo is not stretched from a file that is not there, and gives width and height so nothing moves
    when it arrives. Without a picture it draws nothing. Other attributes, such as class, go onto the <img>.

    <x-cms.picture :picture="$hero['picture']" sizes="(min-width: 1120px) 560px, 100vw" priority class="hero-picture" />

    priority: the main picture at the top of a page; it loads at once instead of when it comes into view.
--}}
@props(['picture' => null, 'sizes' => '100vw', 'priority' => false])
@if (is_array($picture) && isset($picture['src'], $picture['width'], $picture['height']))
    @php
        $srcset = implode(', ', array_map(fn (array $file): string => e($file['url']).' '.$file['width'].'w', $picture['srcset'] ?? []));
        $focalX = (int) ($picture['focalX'] ?? 50);
        $focalY = (int) ($picture['focalY'] ?? 50);
    @endphp
    <img
        src="{{ $picture['src'] }}"
        @if ($srcset !== '') srcset="{!! $srcset !!}" sizes="{{ $sizes }}" @endif
        width="{{ $picture['width'] }}"
        height="{{ $picture['height'] }}"
        alt="{{ $picture['alt'] ?? '' }}"
        @if ($priority) fetchpriority="high" @else loading="lazy" @endif
        decoding="async"
        @if ($focalX !== 50 || $focalY !== 50) style="object-position: {{ $focalX }}% {{ $focalY }}%" @endif
        {{ $attributes }}
    >
@endif
