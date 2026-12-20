<?php

namespace App\Cms;

use App\Cms\Fields\ChoiceField;
use App\Cms\Fields\DateField;
use App\Cms\Fields\FileField;
use App\Cms\Fields\GroupField;
use App\Cms\Fields\IconField;
use App\Cms\Fields\LinkField;
use App\Cms\Fields\ListField;
use App\Cms\Fields\LongTextField;
use App\Cms\Fields\NumberField;
use App\Cms\Fields\ParagraphField;
use App\Cms\Fields\PictureField;
use App\Cms\Fields\ReferenceField;
use App\Cms\Fields\ReferencesField;
use App\Cms\Fields\SectionField;
use App\Cms\Fields\SectionsField;
use App\Cms\Fields\TextField;
use App\Cms\Fields\ToggleField;

/**
 * One field of a section, a document or a list item. The definition is the schema: it checks what is saved and what
 * is published, and later gives the editor's panels, the search text and the import mapping (BUILD-PLAN.md,
 * architecture 1). Kinds, choices and limits come from docs/content-model.md.
 *
 * A value that is left out is empty. Nothing is stored that the definition does not name.
 */
abstract class Field
{
    protected bool $required = false;

    protected ?string $help = null;

    /** @var list<array{field: string, values: list<string>}> */
    protected array $when = [];

    protected mixed $default = null;

    public function __construct(public readonly string $label = '') {}

    // The kinds of field.

    /** One line of text. */
    public static function text(string $label = ''): TextField
    {
        return new TextField($label);
    }

    /** Plain text of one or more paragraphs ("text" in content-model.md). */
    public static function paragraph(string $label = ''): ParagraphField
    {
        return new ParagraphField($label);
    }

    /** Long text with headings, lists, bold, italic and links, stored as our own small tree (RichText). */
    public static function longText(string $label = ''): LongTextField
    {
        return new LongTextField($label);
    }

    /** One of the 31 icons editors may use. */
    public static function icon(string $label = 'Icon'): IconField
    {
        return new IconField($label);
    }

    /** @param  array<int|string, string>  $options  value => label */
    public static function choice(array $options, string $label = ''): ChoiceField
    {
        return new ChoiceField($options, $label);
    }

    /** Yes or no. */
    public static function toggle(string $label = ''): ToggleField
    {
        return new ToggleField($label);
    }

    public static function number(string $label = ''): NumberField
    {
        return new NumberField($label);
    }

    public static function date(string $label = ''): DateField
    {
        return new DateField($label);
    }

    /** A list of items, each with its own id and the given fields. */
    public static function list(string $label = ''): ListField
    {
        return new ListField($label);
    }

    /** @param  array<string, Field>  $fields */
    public static function group(array $fields, string $label = ''): GroupField
    {
        return new GroupField($fields, $label);
    }

    /** A picture with its description and focus point, which belong to this place on the page. */
    public static function picture(string $label = 'Picture'): PictureField
    {
        return new PictureField($label);
    }

    /** A file of Pictures & files, by its id: a PDF or a video. */
    public static function file(string $label = 'File'): FileField
    {
        return new FileField($label);
    }

    public static function link(string $label = 'Link'): LinkField
    {
        return new LinkField($label);
    }

    /** Another document by its id, such as a service. */
    public static function reference(string $kind, string $label = ''): ReferenceField
    {
        return new ReferenceField($kind, $label);
    }

    /** Documents or list entries chosen and put in order here, such as the services a section shows. */
    public static function references(string $kind, string $label = ''): ReferencesField
    {
        return new ReferencesField($kind, $label);
    }

    /** One section of a fixed kind in its fixed place, such as the top of a page. */
    public static function section(Section $section, string $label = ''): SectionField
    {
        return new SectionField($section, $label);
    }

    /** The sections of a page, of every kind in the gallery. */
    public static function sections(string $label = 'Sections'): SectionsField
    {
        return new SectionsField($label);
    }

    // Shared pieces (docs/content-model.md, "Shared pieces").

    /** Up to two buttons, each an item of its own so it can be moved and hidden. */
    public static function buttons(int $max = 2): ListField
    {
        return self::list('Buttons')->one('Button')->max($max)->item([
            'link' => self::link('Button')->required(),
        ]);
    }

    /** white, tint (light tint) or deep (dark purple). */
    public static function background(string $default = 'white'): ChoiceField
    {
        return self::choice(['white' => 'White', 'tint' => 'Light tint', 'deep' => 'Dark purple'], 'Background')
            ->default($default);
    }

    /** white or tint: for the sections that are drawn for light backgrounds only. */
    public static function lightBackground(string $default = 'white'): ChoiceField
    {
        return self::choice(['white' => 'White', 'tint' => 'Light tint'], 'Background')->default($default);
    }

    /** A name for links such as /it-services#catalogue. */
    public static function anchor(): TextField
    {
        return self::text('Anchor')
            ->max(60)
            ->pattern('/^[A-Za-z][A-Za-z0-9_-]*$/', 'Start with a letter, and use only letters, numbers, hyphens and underscores.')
            ->help('An optional name for links to this part of the page, such as /it-services#catalogue.');
    }

    /** The small label, heading and introduction above a section. Without a heading none of it is drawn. */
    public static function heading(): GroupField
    {
        return self::group([
            'eyebrow' => self::text('Small label')->max(60),
            'heading' => self::text('Heading')->max(120),
            'intro' => self::paragraph('Introduction')->max(400),
        ], 'Section heading');
    }

    /** What search engines and shared links show. The fallbacks are in docs/site-behaviour.md, "Pages, breadcrumbs and SEO". */
    public static function seo(): GroupField
    {
        return self::group([
            'title' => self::text('Title in search results')->max(120),
            'description' => self::text('Description in search results')->max(400),
            'image' => self::picture('Picture when the page is shared'),
        ], 'Search engines and sharing');
    }

    /** An email address. */
    public static function email(string $label = 'Email address'): TextField
    {
        return self::text($label)->max(254)
            ->pattern('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', 'Type an email address, such as name@example.com.');
    }

    /** One line of words, as the lists of choices in the forms hold them. */
    public static function options(string $label, string $one = 'Choice'): ListField
    {
        return self::list($label)->one($one)->max(60)->item(['label' => self::text('Choice')->max(120)->required()]);
    }

    // Settings shared by every kind.

    /** Needed before publishing. A draft may still leave it empty. */
    public function required(bool $required = true): static
    {
        $this->required = $required;

        return $this;
    }

    public function help(string $text): static
    {
        $this->help = $text;

        return $this;
    }

    /**
     * Asked for only when another field beside it has one of the given values: the hero asks for a video only when it
     * shows a video. Otherwise it is not required, and what it holds is kept but not drawn. Called again, every rule
     * must hold: the steps beside a form need both the right form and the tick to show them.
     *
     * @param  string|bool|list<string|bool>  $values
     */
    public function when(string $field, string|bool|array $values): static
    {
        $values = array_map(fn (string|bool $value) => is_bool($value) ? ($value ? '1' : '0') : $value, (array) $values);
        $this->when[] = ['field' => $field, 'values' => $values];

        return $this;
    }

    public function default(mixed $value): static
    {
        $this->default = $value;

        return $this;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function defaultValue(): mixed
    {
        return $this->default;
    }

    /** @param  array<array-key, mixed>  $siblings  the values beside this field */
    public function applies(array $siblings): bool
    {
        foreach ($this->when as $rule) {
            $value = $siblings[$rule['field']] ?? null;
            $value = is_bool($value) ? ($value ? '1' : '0') : $value;

            if (! is_scalar($value) || ! in_array((string) $value, $rule['values'], true)) {
                return false;
            }
        }

        return true;
    }

    /** The name of the kind, as the editor knows it. */
    abstract public function kind(): string;

    /** Adds what is wrong with the shape or the limits of the value. The value is never null here. */
    abstract protected function checkShape(mixed $value, string $path, Problems $problems): void;

    /** Whether the value counts as empty for "required". Only called on a value of the right shape. */
    public function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    /** Checks a value that is present. A field that was left out is checked by the object around it. */
    public function check(mixed $value, string $path, Problems $problems, Check $check): void
    {
        $before = count($problems->all());
        $this->checkShape($value, $path, $problems);

        if ($check === Check::Publish && count($problems->all()) === $before) {
            $this->checkComplete($value, $path, $problems, $check);
        }
    }

    /** Adds what is missing before publishing. Fields with parts (groups, lists, links) look inside as well. */
    protected function checkComplete(mixed $value, string $path, Problems $problems, Check $check): void
    {
        if ($this->required && $this->isEmpty($value)) {
            $problems->add($path, 'This is needed before publishing.');
        }
    }

    /** Called for a field that was left out, before publishing. */
    public function checkMissing(string $path, Problems $problems): void
    {
        if ($this->required) {
            $problems->add($path, 'This is needed before publishing.');
        }
    }

    /** The value with an id on every list item that has none, as when a sample or prepared content is put in. */
    public function withIds(mixed $value): mixed
    {
        return $value;
    }

    /**
     * What the editor needs to know about the field.
     *
     * @return array<string, mixed>
     */
    public function describe(): array
    {
        return array_filter([
            'kind' => $this->kind(),
            'label' => $this->label,
            'required' => $this->required ?: null,
            'help' => $this->help,
            'when' => $this->when ?: null,
            'default' => $this->default,
            ...$this->details(),
        ], fn (mixed $value) => $value !== null);
    }

    /** @return array<string, mixed> what describe() adds for this kind */
    protected function details(): array
    {
        return [];
    }
}
