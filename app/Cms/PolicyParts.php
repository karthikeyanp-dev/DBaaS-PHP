<?php

namespace App\Cms;

/**
 * The text of a policy cut into its parts at each large heading (h2), as mockup 09-Policy-GDPR draws it: each part
 * under a line, its heading with an anchor for "On this page". A heading that starts with its number ("1. Introduction
 * and scope") shows the number apart, in the brand colour. What comes before the first large heading stands alone.
 *
 * @phpstan-type Part array{anchor: string, number: string, title: string, blocks: list<array<array-key, mixed>>}
 */
final class PolicyParts
{
    /**
     * @param  mixed  $blocks  the text as App\Cms\PageData gives it
     * @return array{intro: list<array<array-key, mixed>>, parts: list<Part>}
     */
    public static function of(mixed $blocks): array
    {
        $intro = [];
        /** @var list<Part> $parts */
        $parts = [];
        /** @var Part|null $part */
        $part = null;
        $taken = [];

        foreach (is_array($blocks) ? $blocks : [] as $block) {
            if (! is_array($block)) {
                continue;
            }
            if (($block['type'] ?? null) === 'heading' && ($block['level'] ?? null) === 2) {
                if ($part !== null) {
                    $parts[] = $part;
                }
                $words = trim(RichTextHtml::words($block['content'] ?? []));
                preg_match('/^(\d+(?:\.\d+)*\.?)\s+(.+)$/u', $words, $numbered);
                $title = $numbered[2] ?? $words;
                $part = ['anchor' => RichTextHtml::anchor($title, $taken), 'number' => $numbered[1] ?? '', 'title' => $title, 'blocks' => []];

                continue;
            }
            if ($part === null) {
                $intro[] = $block;
            } else {
                $part['blocks'][] = $block;
            }
        }
        if ($part !== null) {
            $parts[] = $part;
        }

        return ['intro' => $intro, 'parts' => $parts];
    }
}
