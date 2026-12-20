<?php

namespace App\Cms;

use App\Models\Document;
use Collator;
use Illuminate\Support\Facades\DB;
use Normalizer;

/**
 * The website's search at /search (docs/site-behaviour.md, "Search"), read from search_index and ranked here in PHP. The
 * index has one row for each live page, service and policy, and one for each open vacancy and shown certificate, tied to
 * the page that shows it (App\Cms\GoLive). A vacancy whose closing date has passed in the UK is left out when searching,
 * so it is gone at midnight without anybody publishing. What was searched for is never stored or logged.
 *
 * @phpstan-type Page array{kind: string, slug: string, title: string, description: string, text: string, titleWords: list<string>, names: list<list<string>>, about: list<string>, textTokens: list<array{0: string, 1: int}>, all: list<string>}
 */
final class Search
{
    public const int FEWEST_LETTERS = 2;

    public const int LONGEST_QUERY = 100;

    public const int MOST_RESULTS = 30;

    public const int EXCERPT_LENGTH = 160;

    /** Equal results: pages, then services, then policies, then A to Z. */
    private const array ORDER = ['page' => 0, 'service' => 1, 'policy' => 2];

    /** The ways of matching up to here are in the title, so the description says more than the words around them. */
    private const int LAST_OF_TITLE = 3;

    /**
     * The words looked for, or null when they have fewer than two letters or digits. Capitals, accents, curly quotes and
     * "&" or "and" make no difference.
     *
     * @return list<string>|null
     */
    public static function words(string $query): ?array
    {
        $words = array_column(self::tokens(mb_substr($query, 0, self::LONGEST_QUERY)), 0);

        return mb_strlen(implode('', $words)) >= self::FEWEST_LETTERS ? $words : null;
    }

    /**
     * The pages that have every word, best first, at most 30.
     *
     * @param  list<string>  $words  from words()
     * @param  string  $today  the day in the UK, such as 2026-12-21 (App\Support\UkDay)
     * @return list<array{address: string, title: string, excerpt: string}>
     */
    public static function find(array $words, string $today): array
    {
        $found = [];
        foreach (self::pages($today) as $page) {
            $place = self::rank($page, $words);
            if ($place !== null) {
                $found[] = ['page' => $page, 'place' => $place];
            }
        }

        $collator = new Collator('en_GB');
        usort($found, fn (array $a, array $b): int => $a['place'] <=> $b['place']
            ?: (self::ORDER[$a['page']['kind']] ?? 3) <=> (self::ORDER[$b['page']['kind']] ?? 3)
            ?: (int) $collator->compare($a['page']['title'], $b['page']['title']));

        return array_map(fn (array $one): array => [
            'address' => (string) Document::address($one['page']['slug']),
            'title' => $one['page']['title'],
            'excerpt' => self::excerptFor($one['page'], $words, $one['place']),
        ], array_slice($found, 0, self::MOST_RESULTS));
    }

    /**
     * Each live page with the vacancies and certificates it shows, its words taken apart once.
     *
     * @return list<Page>
     */
    private static function pages(string $today): array
    {
        $rows = DB::table('search_index')
            ->where(fn ($query) => $query->whereNull('closes_on')->orWhere('closes_on', '>=', $today))
            ->orderBy('id')
            ->get(['document_id', 'kind', 'slug', 'title', 'description', 'body']);

        $pages = [];
        $shown = [];
        foreach ($rows as $row) {
            if (isset(self::ORDER[$row->kind])) {
                $pages[$row->document_id] = [
                    'kind' => (string) $row->kind,
                    'slug' => (string) $row->slug,
                    'title' => (string) $row->title,
                    'description' => (string) $row->description,
                    'text' => (string) $row->body,
                ];
            } else {
                $shown[$row->document_id][] = ['name' => (string) $row->title, 'text' => (string) $row->body];
            }
        }

        $prepared = [];
        foreach ($pages as $id => $page) {
            $names = array_column($shown[$id] ?? [], 'name');
            $text = trim(implode(' ', [$page['text'], ...array_column($shown[$id] ?? [], 'text')]));
            $titleWords = array_column(self::tokens($page['title']), 0);
            $nameWords = array_map(fn (string $name): array => array_column(self::tokens($name), 0), $names);
            $about = [...$titleWords, ...array_column(self::tokens($page['description']), 0)];
            $textTokens = self::tokens($text);

            $prepared[] = [
                ...$page,
                'text' => $text,
                'titleWords' => $titleWords,
                'names' => $nameWords,
                'about' => $about,
                'textTokens' => $textTokens,
                'all' => [...$about, ...array_merge(...$nameWords), ...array_column($textTokens, 0)],
            ];
        }

        return $prepared;
    }

    /**
     * How good a match is, the best first (docs/site-behaviour.md); null when a word is missing.
     *
     * @param  Page  $page
     * @param  list<string>  $words
     */
    private static function rank(array $page, array $words): ?int
    {
        $text = array_column($page['textTokens'], 0);
        $ways = [
            fn (): bool => self::phraseAt($page['titleWords'], $words) !== null,
            fn (): bool => self::hasAll($page['titleWords'], $words, self::isWhole(...)),
            fn (): bool => self::hasAll($page['titleWords'], $words, self::isStart(...)),
            fn (): bool => self::hasAll($page['titleWords'], $words, self::isPart(...)),
            fn (): bool => array_filter($page['names'], fn (array $name): bool => self::hasAll($name, $words, self::isStart(...))) !== [],
            fn (): bool => self::hasAll($page['about'], $words, self::isStart(...)),
            fn (): bool => self::phraseAt($text, $words) !== null,
            fn (): bool => self::hasAll($page['all'], $words, self::isWhole(...)),
            fn (): bool => self::hasAll($page['all'], $words, self::isStart(...)),
            fn (): bool => self::hasAll($page['all'], $words, self::isPart(...)),
        ];

        foreach ($ways as $place => $way) {
            if ($way()) {
                return $place;
            }
        }

        return null;
    }

    /**
     * About 160 characters around the words found, or the description when they are in the title.
     *
     * @param  Page  $page
     * @param  list<string>  $words
     */
    private static function excerptFor(array $page, array $words, int $place): string
    {
        if ($place <= self::LAST_OF_TITLE && $page['description'] !== '') {
            return self::excerpt($page['description'], 0);
        }

        $tokens = $page['textTokens'];
        $phrase = self::phraseAt(array_column($tokens, 0), $words);
        $at = $phrase === null ? null : $tokens[$phrase][1];

        if ($at === null) {
            $longest = array_reduce($words, fn (string $best, string $word): string => mb_strlen($word) > mb_strlen($best) ? $word : $best, '');
            foreach ([self::isWhole(...), self::isStart(...), self::isPart(...)] as $fits) {
                foreach ($tokens as [$word, $offset]) {
                    if ($fits($word, $longest)) {
                        $at = $offset;
                        break 2;
                    }
                }
            }
        }

        if ($at === null && $page['description'] !== '') {
            return self::excerpt($page['description'], 0);
        }

        return self::excerpt($page['text'], $at ?? 0);
    }

    /** About 160 characters from the sentence the place is in, in whole words. $at counts characters. */
    private static function excerpt(string $text, int $at): string
    {
        if (mb_strlen($text) <= self::EXCERPT_LENGTH) {
            return $text;
        }

        $before = mb_substr($text, 0, $at);
        $sentence = 0;
        foreach (['. ', '! ', '? '] as $end) {
            $found = mb_strrpos($before, $end);
            $sentence = $found === false ? $sentence : max($sentence, $found + 2);
        }

        $start = $sentence;
        // A long sentence starts nearer the word, so that it is in view.
        if ($at - $start > 70) {
            $space = mb_strrpos(mb_substr($before, 0, $at - 50), ' ');
            $start = $space === false ? $start : max($start, $space + 1);
        }

        $rest = mb_substr($text, $start);
        $end = mb_strlen($rest);
        if ($end > self::EXCERPT_LENGTH) {
            $space = mb_strrpos(mb_substr($rest, 0, self::EXCERPT_LENGTH), ' ');
            $end = $space === false ? self::EXCERPT_LENGTH : $space;
        }

        $shown = rtrim(mb_substr($rest, 0, $end));
        // A cut is marked, unless it falls where a sentence ends anyway.
        $cutAfter = $end < mb_strlen($rest) && preg_match('/[.!?]$/u', $shown) !== 1;

        return ($start > 0 && $start !== $sentence ? '…' : '').$shown.($cutAfter ? '…' : '');
    }

    /**
     * The words of a text, simplified, with the character where each starts. "&" is the word "and".
     *
     * @return list<array{0: string, 1: int}>
     */
    private static function tokens(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}\p{M}]+|&/u', $text, $matches, PREG_OFFSET_CAPTURE);

        return array_map(fn (array $match): array => [
            $match[0] === '&' ? 'and' : self::simple($match[0]),
            mb_strlen(substr($text, 0, $match[1])),
        ], $matches[0]);
    }

    /** Without capitals or accents: "Café" is "cafe". */
    private static function simple(string $word): string
    {
        $apart = Normalizer::normalize($word, Normalizer::FORM_KD);

        return mb_strtolower((string) preg_replace('/\p{M}/u', '', $apart === false ? $word : $apart));
    }

    /**
     * @param  list<string>  $words
     * @param  list<string>  $wanted
     */
    private static function hasAll(array $words, array $wanted, callable $fits): bool
    {
        foreach ($wanted as $one) {
            $found = false;
            foreach ($words as $word) {
                if ($fits($word, $one)) {
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                return false;
            }
        }

        return true;
    }

    /**
     * Where the wanted words stand next to each other, in order, or null.
     *
     * @param  list<string>  $words
     * @param  list<string>  $wanted
     */
    private static function phraseAt(array $words, array $wanted): ?int
    {
        $count = count($wanted);
        for ($start = 0, $last = count($words) - $count; $start <= $last; $start++) {
            if (array_slice($words, $start, $count) === $wanted) {
                return $start;
            }
        }

        return null;
    }

    private static function isWhole(string $word, string $wanted): bool
    {
        return $word === $wanted;
    }

    private static function isStart(string $word, string $wanted): bool
    {
        return str_starts_with($word, $wanted);
    }

    private static function isPart(string $word, string $wanted): bool
    {
        return str_contains($word, $wanted);
    }
}
