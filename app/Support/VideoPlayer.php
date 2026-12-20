<?php

namespace App\Support;

/**
 * The player for a video on YouTube or Vimeo, from the address people copy (docs/content-model.md, "video"). YouTube
 * plays from youtube-nocookie.com and Vimeo without tracking. Any other address gives null, so nothing else can ever
 * be put into a page.
 */
final class VideoPlayer
{
    public static function for(string $address): ?string
    {
        if (! str_starts_with($address, 'https://')) {
            return null;
        }

        $parts = parse_url($address);
        if ($parts === false || ! isset($parts['host'])) {
            return null;
        }

        $host = (string) preg_replace('/^(www|m)\./', '', strtolower($parts['host']));
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        $youtube = match ($host) {
            'youtu.be' => substr($path, 1),
            'youtube.com', 'youtube-nocookie.com' => is_string($query['v'] ?? null)
                ? $query['v']
                : (string) preg_replace('#^/(embed|shorts|live)/#', '', $path),
            default => '',
        };

        if (preg_match('/^[\w-]{11}$/', $youtube) === 1) {
            return "https://www.youtube-nocookie.com/embed/{$youtube}?autoplay=1&rel=0";
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)
            && preg_match('#^(?:/video)?/(\d{5,12})$#', $path, $vimeo) === 1) {
            return "https://player.vimeo.com/video/{$vimeo[1]}?autoplay=1&dnt=1";
        }

        return null;
    }
}
