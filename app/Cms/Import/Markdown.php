<?php

namespace App\Cms\Import;

use App\Cms\Fields\LinkField;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\ListBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ListItem;
use League\CommonMark\Extension\CommonMark\Node\Inline\Code;
use League\CommonMark\Extension\CommonMark\Node\Inline\Emphasis;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\CommonMark\Node\Inline\Strong;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Parser\MarkdownParser;

/**
 * The `$markdown` of the prepared content as long text (App\Cms\RichText): paragraphs, headings 2 to 4, lists, bold,
 * italic and links. The prepared content uses only paragraphs, headings, lists and bold. Anything else keeps its words
 * and loses its form: a quotation becomes paragraphs, code becomes text, a picture its description, and HTML is left
 * out, because long text never holds HTML.
 *
 * It reads with league/commonmark, which Laravel already brings for Str::markdown().
 */
final class Markdown
{
    /** @return list<array<string, mixed>> */
    public static function toRichText(string $markdown): array
    {
        $environment = new Environment;
        $environment->addExtension(new CommonMarkCoreExtension);

        return self::blocks((new MarkdownParser($environment))->parse($markdown)->children());
    }

    /**
     * @param  iterable<Node>  $nodes
     * @return list<array<string, mixed>>
     */
    private static function blocks(iterable $nodes): array
    {
        $blocks = [];
        foreach ($nodes as $node) {
            $block = match (true) {
                $node instanceof Heading => ['type' => 'heading', 'level' => max(2, min(4, $node->getLevel())), 'content' => self::inline($node)],
                $node instanceof Paragraph => ['type' => 'paragraph', 'content' => self::inline($node)],
                $node instanceof FencedCode, $node instanceof IndentedCode => ['type' => 'paragraph', 'content' => self::runs(self::oneLine($node->getLiteral()), [])],
                $node instanceof ListBlock => ['type' => 'list', 'ordered' => $node->getListData()->type === ListBlock::TYPE_ORDERED, 'items' => self::items($node)],
                default => null,
            };

            if ($node instanceof BlockQuote) {
                array_push($blocks, ...self::blocks($node->children()));
            } elseif ($block !== null && ($block['type'] === 'list' ? $block['items'] : $block['content']) !== []) {
                $blocks[] = $block;
            }
        }

        return $blocks;
    }

    /**
     * The words of each item. A list inside an item is drawn as more items of the same list.
     *
     * @return list<list<array<string, mixed>>>
     */
    private static function items(ListBlock $list): array
    {
        $items = [];
        foreach ($list->children() as $item) {
            if (! $item instanceof ListItem) {
                continue;
            }

            $content = [];
            $below = [];
            foreach ($item->children() as $child) {
                if ($child instanceof ListBlock) {
                    array_push($below, ...self::items($child));
                } elseif ($child instanceof Paragraph || $child instanceof Heading) {
                    $content = self::merge([...$content, ...($content === [] ? [] : [['text' => ' ']]), ...self::inline($child)]);
                }
            }

            if ($content !== []) {
                $items[] = $content;
            }
            array_push($items, ...$below);
        }

        return $items;
    }

    /** @return list<array<string, mixed>> */
    private static function inline(Node $parent): array
    {
        return self::merge(self::trim(self::walk($parent, [])));
    }

    /**
     * @param  array{bold?: true, italic?: true}  $marks
     * @return list<array<string, mixed>>
     */
    private static function walk(Node $parent, array $marks): array
    {
        $content = [];
        foreach ($parent->children() as $node) {
            $more = match (true) {
                $node instanceof Text, $node instanceof Code => self::runs($node->getLiteral(), $marks),
                $node instanceof Newline => self::runs(' ', $marks),
                $node instanceof Strong => self::walk($node, [...$marks, 'bold' => true]),
                $node instanceof Emphasis => self::walk($node, [...$marks, 'italic' => true]),
                $node instanceof Image => self::walk($node, $marks),
                $node instanceof Link => self::link($node, $marks),
                default => [],
            };
            array_push($content, ...$more);
        }

        return $content;
    }

    /**
     * @param  array{bold?: true, italic?: true}  $marks
     * @return list<array<string, mixed>>
     */
    private static function link(Link $node, array $marks): array
    {
        $runs = self::merge(self::trim(self::walk($node, $marks)));
        $to = $node->getUrl();

        if ($runs === [] || ! LinkField::isTarget($to)) {
            return $runs;
        }

        return [['link' => $to, ...(preg_match('#^https?://#', $to) === 1 ? ['newTab' => true] : []), 'runs' => $runs]];
    }

    /**
     * @param  array{bold?: true, italic?: true}  $marks
     * @return list<array<string, mixed>>
     */
    private static function runs(string $text, array $marks): array
    {
        $text = self::oneLine($text);

        return $text === '' ? [] : [['text' => $text, ...$marks]];
    }

    private static function oneLine(string $text): string
    {
        return (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text);
    }

    /**
     * Runs side by side with the same marks become one.
     *
     * @param  list<array<string, mixed>>  $content
     * @return list<array<string, mixed>>
     */
    private static function merge(array $content): array
    {
        $merged = [];
        foreach ($content as $inline) {
            $last = array_key_last($merged);
            if ($last !== null && isset($inline['text'], $merged[$last]['text'])
                && array_diff_key($inline, ['text' => true]) === array_diff_key($merged[$last], ['text' => true])) {
                $merged[$last]['text'] .= $inline['text'];
            } else {
                $merged[] = $inline;
            }
        }

        return $merged;
    }

    /**
     * Without spaces at the start and the end.
     *
     * @param  list<array<string, mixed>>  $content
     * @return list<array<string, mixed>>
     */
    private static function trim(array $content): array
    {
        $content = self::merge($content);
        foreach ([array_key_first($content), array_key_last($content)] as $index => $at) {
            if ($at === null || ! isset($content[$at]['text']) || ! is_string($content[$at]['text'])) {
                continue;
            }
            $content[$at]['text'] = $index === 0 ? ltrim($content[$at]['text']) : rtrim($content[$at]['text']);
        }

        return array_values(array_filter($content, fn (array $inline) => ($inline['text'] ?? null) !== ''));
    }
}
