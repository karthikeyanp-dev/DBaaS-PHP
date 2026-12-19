<?php

namespace App\Cms\Fields;

use App\Cms\Check;
use App\Cms\Field;
use App\Cms\Ids;
use App\Cms\Path;
use App\Cms\Problems;

/**
 * A link: { to, label, style, arrow, newTab } (docs/content-model.md, "link"). `to` is a document or a file by its id
 * ({ document: id } or { file: id }), so the link follows a change of address, or a typed address: #anchor, /address,
 * https://, http://, mailto: or tel:. Nothing else can be stored, so no javascript: link can reach a page.
 */
class LinkField extends Field
{
    public const array STYLES = ['primary' => 'Solid purple', 'outline' => 'Outline', 'text' => 'Text'];

    protected bool $textOnly = false;

    /** Always drawn in the text style: no choice of style is offered or stored. */
    public function textOnly(): static
    {
        $this->textOnly = true;

        return $this;
    }

    public function kind(): string
    {
        return 'link';
    }

    public function isEmpty(mixed $value): bool
    {
        return ! is_array($value) || (empty($value['to']) && trim((string) ($value['label'] ?? '')) === '');
    }

    protected function checkShape(mixed $value, string $path, Problems $problems): void
    {
        if (! is_array($value) || ($value !== [] && array_is_list($value))) {
            $problems->add($path, 'This must be a link.');

            return;
        }

        foreach (array_keys($value) as $key) {
            if (! in_array($key, ['to', 'label', 'style', 'arrow', 'newTab'], true)) {
                $problems->add(Path::join($path, (string) $key), "There is no field called '{$key}' here.");
            }
        }

        if (isset($value['to']) && ! self::isTarget($value['to'])) {
            $problems->add(Path::join($path, 'to'), 'This address cannot be used. Choose a page or a file, or type an address that starts with https://, mailto:, tel:, / or #.');
        }

        $label = $value['label'] ?? '';
        if (! is_string($label) || preg_match('/[\x00-\x1F\x7F]/', $label) === 1) {
            $problems->add(Path::join($path, 'label'), 'Keep the words of the link on one line.');
        } elseif (mb_strlen($label) > 80) {
            $problems->add(Path::join($path, 'label'), 'Use 80 characters at most.');
        }

        $styles = $this->textOnly ? ['text'] : array_keys(self::STYLES);
        if (isset($value['style']) && ! in_array($value['style'], $styles, true)) {
            $problems->add(Path::join($path, 'style'), 'Choose one of the looks.');
        }

        foreach (['arrow', 'newTab'] as $flag) {
            if (isset($value[$flag]) && ! is_bool($value[$flag])) {
                $problems->add(Path::join($path, $flag), 'This must be yes or no.');
            }
        }
    }

    protected function checkComplete(mixed $value, string $path, Problems $problems, Check $check): void
    {
        if ($this->isEmpty($value)) {
            parent::checkComplete($value, $path, $problems, $check);

            return;
        }

        // Started, so it has to be finished: a link needs somewhere to go and words to show.
        if (! is_array($value) || empty($value['to'])) {
            $problems->add(Path::join($path, 'to'), 'Choose where this link goes.');
        }
        if (! is_array($value) || trim((string) ($value['label'] ?? '')) === '') {
            $problems->add(Path::join($path, 'label'), 'Give this link its words.');
        }
    }

    /** A target that can be stored: a document or file by id, or a typed address of the allowed kinds. */
    public static function isTarget(mixed $to): bool
    {
        if (is_array($to)) {
            return count($to) === 1 && (Ids::isValid($to['document'] ?? null) || Ids::isValid($to['file'] ?? null));
        }

        if (! is_string($to) || $to === '' || mb_strlen($to) > 2000 || preg_match('/[\s\x00-\x1F\x7F<>"]/', $to) === 1) {
            return false;
        }

        return match (true) {
            str_starts_with($to, '#') => preg_match('/^#[A-Za-z][A-Za-z0-9_-]*$/', $to) === 1,
            str_starts_with($to, '/') => ! str_starts_with($to, '//') && preg_match('#^/[A-Za-z0-9\-._~/%]*(\?[A-Za-z0-9\-._~%&=+]*)?(\#[A-Za-z][A-Za-z0-9_-]*)?$#', $to) === 1,
            str_starts_with($to, 'mailto:') => filter_var(substr($to, 7), FILTER_VALIDATE_EMAIL) !== false,
            str_starts_with($to, 'tel:') => preg_match('/^tel:\+?[0-9()\-.]{3,30}$/', $to) === 1,
            default => self::isWebAddress($to),
        };
    }

    private static function isWebAddress(string $to): bool
    {
        $parts = parse_url($to);

        return $parts !== false
            && in_array(strtolower($parts['scheme'] ?? ''), ['https', 'http'], true)
            && isset($parts['host']) && $parts['host'] !== ''
            && ! isset($parts['user']) && ! isset($parts['pass'])
            && filter_var($to, FILTER_VALIDATE_URL) !== false;
    }

    protected function details(): array
    {
        return ['styles' => $this->textOnly ? ['text' => self::STYLES['text']] : self::STYLES];
    }
}
