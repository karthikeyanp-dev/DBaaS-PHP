<?php

namespace App\Cms\Import;

use App\Cms\Documents;
use App\Cms\Entries;
use App\Cms\Sections;
use Closure;
use InvalidArgumentException;

/**
 * Turns prepared content (content/site-content.json, format in content/README.md) into content as the CMS stores it,
 * with the renames at the top of docs/content-model.md. `$media` becomes a file id, `$ref` the id of a document or a list
 * entry, and `$markdown` long text (Markdown). Ids are looked up by the caller, so this class needs no database.
 *
 * A `$ref` that cannot be found becomes nothing: a link to a document that is not there is left out anyway.
 */
final class Prepared
{
    /** The page above the services of each category; company services stand on their own. */
    private const array PARENTS = ['it' => 'page/it-services', 'web' => 'page/website-services'];

    /**
     * @param  Closure(string): ?string  $media  a path under assets/ to the id of its file in Pictures & files
     * @param  Closure(string): ?string  $document  "page/contact" or "certificate/iso-9001" to the id of that document or entry
     * @param  list<array<string, mixed>>  $certificates  the prepared certificates, for the badges chosen by a tick there
     * @param  list<array<string, mixed>>  $logos  the prepared logos, for the logo grid that chose them by kind
     */
    public function __construct(
        private readonly Closure $media,
        private readonly Closure $document,
        private readonly array $certificates = [],
        private readonly array $logos = [],
    ) {}

    /**
     * A page: its name, its top, its sections and what search engines show.
     *
     * @param  array<string, mixed>  $page
     * @param  list<string>|null  $types  the kinds of section to keep; null keeps every kind
     * @return array<string, mixed>
     */
    public function page(array $page, ?array $types = null): array
    {
        return Documents::get('page')->create($this->withoutEmpty([
            'title' => $page['title'] ?? null,
            'hero' => is_array($page['hero'] ?? null) ? $this->hero($page['hero']) : null,
            'sections' => $this->sections($page['sections'] ?? [], $types),
            'seo' => $this->seo($page['seo'] ?? null),
        ]));
    }

    /**
     * A service: a page with a card of its own, under the page of its category.
     *
     * @param  array<string, mixed>  $service
     * @return array<string, mixed>
     */
    public function service(array $service): array
    {
        $parent = self::PARENTS[$service['category'] ?? ''] ?? null;

        return Documents::get('service')->create($this->withoutEmpty([
            'title' => $service['title'] ?? null,
            'parent' => $parent === null ? null : ($this->document)($parent),
            'cardTitle' => $service['cardTitle'] ?? null,
            'cardSummary' => $service['cardSummary'] ?? null,
            'icon' => $service['icon'] ?? null,
            'logo' => $this->picture($service['logo'] ?? null),
            'hero' => is_array($service['hero'] ?? null) ? $this->hero($service['hero']) : null,
            'sections' => $this->sections($service['sections'] ?? [], null, $this->ids($service['relatedServices'] ?? [])),
            'seo' => $this->seo($service['seo'] ?? null),
        ]));
    }

    /**
     * @param  array<string, mixed>  $policy
     * @return array<string, mixed>
     */
    public function policy(array $policy): array
    {
        $related = [];
        foreach ((array) ($policy['relatedDocuments'] ?? []) as $document) {
            if (is_array($document)) {
                $related[] = $this->withoutEmpty(['label' => $document['label'] ?? null, 'file' => $this->file($document['file'] ?? null)]);
            }
        }

        return Documents::get('policy')->create($this->withoutEmpty([
            'title' => $policy['title'] ?? null,
            'eyebrow' => $policy['eyebrow'] ?? null,
            'effectiveDate' => $policy['effectiveDate'] ?? null,
            'nextReview' => $policy['nextReview'] ?? null,
            'owner' => $policy['owner'] ?? null,
            'version' => $policy['version'] ?? null,
            'body' => $this->convert($policy['body'] ?? null),
            'pdf' => $this->file($policy['pdf'] ?? null),
            'relatedDocuments' => $related,
            'seo' => $this->seo($policy['seo'] ?? null),
        ]));
    }

    /**
     * The fields of a vacancy. Its key, status and place in the list are the caller's.
     *
     * @param  array<string, mixed>  $vacancy
     * @return array<string, mixed>
     */
    public function vacancy(array $vacancy): array
    {
        return Entries::get('vacancy')->create($this->withoutEmpty((array) $this->convert(array_intersect_key($vacancy, array_flip([
            'title', 'department', 'location', 'type', 'summary', 'responsibilities', 'requirements', 'description', 'closingDate',
        ])))));
    }

    /**
     * The fields of a certificate. Its PDF goes to the private store, which is the caller's.
     *
     * @param  array<string, mixed>  $certificate
     * @return array<string, mixed>
     */
    public function certificate(array $certificate): array
    {
        return Entries::get('certificate')->create($this->withoutEmpty([
            'title' => $certificate['name'] ?? null,
            'subtitle' => $certificate['subtitle'] ?? null,
            'standardCode' => $certificate['standardCode'] ?? null,
            'kind' => $certificate['kind'] ?? null,
            'badge' => $this->picture($certificate['badge'] ?? null),
            'issuer' => $certificate['issuer'] ?? null,
            'summary' => $certificate['summary'] ?? null,
            'validUntil' => $certificate['validUntil'] ?? null,
        ]));
    }

    /**
     * @param  array<string, mixed>  $logo
     * @return array<string, mixed>
     */
    public function logo(array $logo): array
    {
        return Entries::get('logo')->create($this->withoutEmpty([
            'title' => $logo['name'] ?? null,
            'kind' => $logo['kind'] ?? null,
            'image' => $this->picture($logo['image'] ?? null),
        ]));
    }

    /**
     * The company details, with the shorter names of the CMS.
     *
     * @param  array<string, mixed>  $site
     * @return array<string, mixed>
     */
    public function site(array $site): array
    {
        $logos = (array) ($site['logos'] ?? []);
        $seo = (array) ($site['defaultSeo'] ?? []);
        $cookies = (array) ($site['cookieBanner'] ?? []);
        $notFound = (array) ($site['notFound'] ?? []);

        $social = [];
        foreach ((array) ($site['socialLinks'] ?? []) as $link) {
            if (is_array($link)) {
                $social[] = ['network' => $link['platform'] ?? null, 'address' => $link['url'] ?? null];
            }
        }

        $choices = ['choicesHeading' => $cookies['preferencesHeading'] ?? null, 'choicesBody' => $cookies['preferencesBody'] ?? null];
        unset($cookies['preferencesHeading'], $cookies['preferencesBody']);

        return Documents::get('site')->create($this->withoutEmpty((array) $this->convert([
            ...array_intersect_key($site, array_flip(['companyName', 'legalName', 'companyNumber', 'vatNumber', 'address', 'phone', 'email'])),
            'logoOnLight' => $logos['onLight'] ?? null,
            'logoOnDark' => $logos['onDark'] ?? null,
            'browserIcon' => $logos['icon'] ?? null,
            'footerText' => $site['footerBlurb'] ?? null,
            'phoneLink' => $site['phoneHref'] ?? null,
            'whatsapp' => $site['whatsappUrl'] ?? null,
            'topBarNote' => $site['enquiriesNote'] ?? null,
            'social' => $social,
            'seo' => ['titleEnding' => $seo['titleSuffix'] ?? null, 'description' => $seo['description'] ?? null, 'image' => $seo['image'] ?? null],
            'cookies' => [...$cookies, ...$choices],
            'notFound' => [...$notFound, 'buttons' => $this->buttons($notFound['buttons'] ?? [])],
        ])));
    }

    /**
     * The menus and the footer. The bar at the bottom of phones was part of the site settings.
     *
     * @param  array<string, mixed>  $menu
     * @param  array<string, mixed>  $site
     * @return array<string, mixed>
     */
    public function menu(array $menu, array $site): array
    {
        $bar = (array) ($site['stickyBar'] ?? []);
        $phones = (array) ($menu['mobileMenu'] ?? []);
        $items = fn (mixed $items): array => array_map($this->menuItem(...), array_values(array_filter((array) $items, is_array(...))));

        $columns = [];
        foreach ((array) ($menu['footerColumns'] ?? []) as $column) {
            if (is_array($column)) {
                $columns[] = ['heading' => $column['heading'] ?? null, 'links' => $items($column['links'] ?? [])];
            }
        }

        return Documents::get('menu')->create($this->withoutEmpty((array) $this->convert([
            'mainMenu' => $items($menu['mainMenu'] ?? []),
            'headerButton' => $menu['headerCta'] ?? null,
            'homeLabel' => $menu['homeLabel'] ?? null,
            'footerColumns' => $columns,
            'footerCertificates' => $menu['footerAccreditations'] ?? [],
            'footerFrameworks' => $menu['footerFrameworks'] ?? [],
            'policyLinks' => $items($menu['policyLinks'] ?? []),
            'copyrightText' => $menu['copyrightText'] ?? null,
            'phoneBar' => [
                'callLabel' => $bar['callLabel'] ?? null,
                'button' => is_array($bar['quoteLink'] ?? null) ? $this->textLink([...$bar['quoteLink'], 'label' => $bar['quoteLabel'] ?? null]) : null,
            ],
            'spoken' => [
                'skipLink' => $menu['skipLinkLabel'] ?? null,
                'menu' => $phones['menu'] ?? null,
                'openMenu' => $phones['open'] ?? null,
                'closeMenu' => $phones['close'] ?? null,
                'subMenu' => $menu['submenuLabel'] ?? null,
                'policies' => $menu['policiesLabel'] ?? null,
                'certificates' => $menu['accreditationsLabel'] ?? null,
                'frameworks' => $menu['frameworksLabel'] ?? null,
            ],
        ])));
    }

    /**
     * The words of the website, as prepared. The policies the consent links go to become their ids.
     *
     * @param  array<string, mixed>  $wording
     * @return array<string, mixed>
     */
    public function wording(array $wording): array
    {
        return Documents::get('wording')->create($this->withoutEmpty((array) $this->convert($wording)));
    }

    /**
     * Who gets each form. It was part of the site settings.
     *
     * @param  array<string, mixed>  $site
     * @return array<string, mixed>
     */
    public function recipients(array $site): array
    {
        $to = (array) ($site['formRecipients'] ?? []);

        return Documents::get('recipients')->create($this->withoutEmpty([
            'contact' => $to['contact'] ?? null,
            'quote' => $to['quote'] ?? null,
            'cv' => $to['careers'] ?? null,
            'certificate' => $to['certificateRequest'] ?? null,
        ]));
    }

    /**
     * @param  array<string, mixed>  $hero
     * @return array<string, mixed>
     */
    public function hero(array $hero): array
    {
        $aside = is_array($hero['aside'] ?? null) ? $hero['aside'] : [];
        unset($hero['aside']);

        $hero['buttons'] = $this->buttons($hero['buttons'] ?? []);
        $hero['beside'] = is_string($aside['type'] ?? null) ? $aside['type'] : 'none';

        foreach (['image', 'poster'] as $name) {
            if (($picture = $this->picture($aside[$name] ?? null)) !== null) {
                $hero[$name] = $picture;
            }
        }
        if (($video = $this->file($aside['video'] ?? null)) !== null) {
            $hero['video'] = $video;
        }
        if (is_array($aside['stats'] ?? null)) {
            $hero['stats'] = $aside['stats'];
        }
        if (is_array($aside['contactCards'] ?? null)) {
            $hero['contactCards'] = $aside['contactCards'];
        }
        if ($hero['beside'] === 'badges') {
            $hero['badges'] = $this->entries('certificate', $this->certificates, fn (array $entry) => ($entry['showInHero'] ?? false) === true);
        }

        return $this->withoutEmpty($hero);
    }

    /**
     * One section, with the renames of its kind.
     *
     * @param  array<string, mixed>  $section
     * @param  list<string>  $relatedServices  the ids of the related services of the service the section stands on
     * @return array<string, mixed>
     */
    public function section(array $section, array $relatedServices = []): array
    {
        $type = $section['type'] ?? null;
        if (! is_string($type) || ! Sections::has($type)) {
            throw new InvalidArgumentException('There is no section of the kind '.json_encode($type).'.');
        }

        $linkLabel = null;
        $section = match ($type) {
            'cardsGrid' => $this->cardsGrid($section),
            'cta' => $this->cta($section),
            'badgeStrip' => [
                ...$section,
                'link' => is_array($section['link'] ?? null) ? $this->textLink($section['link']) : null,
                'certificates' => $this->entries('certificate', $this->certificates, fn (array $entry) => ($entry['showOnHome'] ?? false) === true),
            ],
            'servicePortfolio' => $this->servicePortfolio($section),
            'serviceLists' => $this->serviceLists($section),
            'serviceCards' => $this->serviceCards($section, $relatedServices, $linkLabel),
            'processSteps' => $this->processSteps($section),
            'slaTables' => $this->slaTables($section),
            'faq' => $this->faq($section),
            'logoGrid' => $this->logoGrid($section),
            'trustPanels' => $this->trustPanels($section),
            'certificationGrid' => $this->renamed($section, 'certifications', 'certificates'),
            'form' => $this->form($section),
            default => $section,
        };

        $values = $this->withoutEmpty((array) $this->convert($section));
        unset($values['type']);
        if ($linkLabel !== null) {
            // An empty label is kept: it draws no link, where a missing one would become "Read more".
            $values['linkLabel'] = $linkLabel;
        }

        return Sections::get($type)->create($values);
    }

    /**
     * @param  list<string>|null  $types
     * @param  list<string>  $relatedServices
     * @return list<array<string, mixed>>
     */
    private function sections(mixed $sections, ?array $types, array $relatedServices = []): array
    {
        $kept = [];
        foreach (is_array($sections) ? $sections : [] as $section) {
            if (! is_array($section) || ! is_string($section['type'] ?? null)) {
                continue;
            }
            if ($types === null || in_array($section['type'], $types, true)) {
                $kept[] = $this->section($section, $relatedServices);
            }
        }

        return $kept;
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function cardsGrid(array $section): array
    {
        $section['cards'] = array_map(function (mixed $card): mixed {
            if (is_array($card) && is_array($card['link'] ?? null)) {
                $card['link'] = $this->textLink($card['link']);
            }

            return $card;
        }, (array) ($section['cards'] ?? []));

        return $section;
    }

    /**
     * The download and the flipbook of the company profile panel become two ordinary buttons.
     *
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function cta(array $section): array
    {
        $buttons = (array) ($section['buttons'] ?? []);

        if (($file = $this->file($section['file'] ?? null)) !== null) {
            $buttons[] = ['to' => ['file' => $file], 'label' => $section['fileLabel'] ?? 'Download', 'style' => 'primary'];
        }
        if (is_string($section['flipbookUrl'] ?? null) && $section['flipbookUrl'] !== '') {
            $buttons[] = ['to' => $section['flipbookUrl'], 'label' => $section['flipbookLabel'] ?? 'View flipbook', 'style' => 'outline', 'newTab' => true];
        }

        $section['buttons'] = $this->buttons($buttons);
        unset($section['file'], $section['fileLabel'], $section['flipbookUrl'], $section['flipbookLabel']);

        return $section;
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function servicePortfolio(array $section): array
    {
        $section['engines'] = array_map(function (mixed $engine): mixed {
            if (is_array($engine) && is_array($engine['link'] ?? null)) {
                $engine['link'] = $this->textLink($engine['link']);
            }

            return $engine;
        }, (array) ($section['engines'] ?? []));

        return $section;
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function serviceLists(array $section): array
    {
        $section['lists'] = array_map(function (mixed $list): mixed {
            if (is_array($list) && is_array($list['link'] ?? null)) {
                $list['link'] = $this->textLink($list['link']);
            }

            return $list;
        }, (array) ($section['lists'] ?? []));

        return $section;
    }

    /**
     * "Use the related services instead" becomes the small cards of those services. Cards without links keep an empty
     * label.
     *
     * @param  array<string, mixed>  $section
     * @param  list<string>  $relatedServices
     * @return array<string, mixed>
     */
    private function serviceCards(array $section, array $relatedServices, ?string &$linkLabel): array
    {
        if (($section['showLinks'] ?? true) === false) {
            $linkLabel = '';
        }
        if (($section['useRelatedServices'] ?? false) === true) {
            $section['style'] = 'related';
            $section['services'] = $relatedServices;
        }
        unset($section['showLinks'], $section['useRelatedServices']);

        return $section;
    }

    /**
     * Numbered steps with a panel of figures are the style `panel`. Only the dark style stands on dark purple, and it
     * always does, so `deep` is not kept.
     *
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function processSteps(array $section): array
    {
        $aside = is_array($section['aside'] ?? null) ? $section['aside'] : [];
        $hasPanel = ($section['variant'] ?? null) === 'numbered' && is_array($aside['items'] ?? null) && $aside['items'] !== [];

        if ($hasPanel) {
            $section['variant'] = 'panel';
        } else {
            unset($section['aside']);
        }
        if (($section['background'] ?? null) === 'deep') {
            unset($section['background']);
        }

        return $section;
    }

    /**
     * Panels of the kind table become tables of up to three columns, those of the kind list checklists.
     *
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function slaTables(array $section): array
    {
        $columns = function (mixed $cells): array {
            $words = [];
            foreach (array_values(is_array($cells) ? $cells : []) as $index => $cell) {
                $name = ['first', 'second', 'third'][$index] ?? null;
                if ($name === null) {
                    throw new InvalidArgumentException('A table of service levels has more than three columns.');
                }
                $words[$name] = is_array($cell) ? ($cell['text'] ?? null) : null;
            }

            return $words;
        };

        $tables = [];
        $checklists = [];
        foreach ((array) ($section['panels'] ?? []) as $panel) {
            if (! is_array($panel)) {
                continue;
            }
            if (($panel['kind'] ?? 'table') === 'list') {
                $checklists[] = ['title' => $panel['title'] ?? null, 'items' => $panel['items'] ?? []];
            } else {
                $tables[] = [
                    'title' => $panel['title'] ?? null,
                    'headings' => $columns($panel['headers'] ?? []),
                    'rows' => array_map(fn (mixed $row) => $columns(is_array($row) ? ($row['cells'] ?? []) : []), (array) ($panel['rows'] ?? [])),
                ];
            }
        }
        unset($section['panels']);

        return [...$section, 'tables' => $tables, 'checklists' => $checklists];
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function faq(array $section): array
    {
        $section['firstOpen'] = ($section['defaultOpen'] ?? 0) === 0;
        unset($section['defaultOpen']);

        return $section;
    }

    /**
     * Clients and partners were all the logos of their kind. Now they are chosen in the section, in the same order.
     *
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function logoGrid(array $section): array
    {
        $ofKind = fn (string $kind) => fn (array $logo) => ($logo['kind'] ?? null) === $kind;
        $section['clients'] = ($section['showClients'] ?? true) === true ? $this->entries('logo', $this->logos, $ofKind('client')) : [];
        $section['partners'] = ($section['showPartners'] ?? true) === true ? $this->entries('logo', $this->logos, $ofKind('partner')) : [];
        unset($section['showClients'], $section['showPartners']);

        return $section;
    }

    /**
     * The colours of the panels follow from their order now: dark, then light.
     *
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function trustPanels(array $section): array
    {
        $panels = [];
        foreach (array_values((array) ($section['panels'] ?? [])) as $index => $panel) {
            if (! is_array($panel)) {
                continue;
            }
            if (($panel['tone'] ?? 'deep') !== ($index % 2 === 1 ? 'tint' : 'deep')) {
                throw new InvalidArgumentException('The colours of the trust panels follow from their order: dark, then light.');
            }
            unset($panel['tone']);
            $panels[] = $this->renamed($panel, 'certifications', 'certificates');
        }

        return [...$section, 'panels' => $panels];
    }

    /**
     * What stood beside the form: the steps, the company details and the map.
     *
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function form(array $section): array
    {
        $aside = is_array($section['aside'] ?? null) ? $section['aside'] : [];
        unset($section['aside']);
        $details = ($aside['showCompanyDetails'] ?? false) === true;
        $steps = is_array($aside['steps'] ?? null) ? $aside['steps'] : null;

        return [
            ...$section,
            'beside' => $steps !== null ? $steps !== [] : $details,
            'stepsTitle' => $aside['stepsTitle'] ?? null,
            'steps' => $steps,
            'detailsTitle' => $details ? ($aside['companyDetailsTitle'] ?? null) : null,
            'map' => $aside['mapImage'] ?? null,
        ];
    }

    /**
     * A menu item has its words in its link now.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function menuItem(array $item): array
    {
        $below = $item['children'] ?? $item['subItems'] ?? null;
        $link = is_array($item['link'] ?? null) ? $item['link'] : [];

        return $this->withoutEmpty([
            'link' => $this->textLink([...$link, 'label' => $item['label'] ?? null]),
            'children' => is_array($below) ? array_map($this->menuItem(...), array_values(array_filter($below, is_array(...)))) : null,
        ]);
    }

    /**
     * Buttons are items of their own, each with its link, so that they can be moved and hidden.
     *
     * @return list<array{link: array<string, mixed>}>
     */
    private function buttons(mixed $buttons): array
    {
        $items = [];
        foreach (is_array($buttons) ? $buttons : [] as $button) {
            if (is_array($button)) {
                $items[] = ['link' => $this->link($button)];
            }
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $link
     * @return array<string, mixed>
     */
    public function link(array $link): array
    {
        $to = $link['to'] ?? null;
        if (is_array($to) && is_string($to['$ref'] ?? null)) {
            $id = ($this->document)($to['$ref']);
            $to = $id === null ? null : ['document' => $id];
        } elseif (is_array($to) && isset($to['$media'])) {
            $id = $this->file($to);
            $to = $id === null ? null : ['file' => $id];
        }

        // Buttons find their colours on dark backgrounds themselves (docs/decisions.md, "Design").
        $style = ($link['style'] ?? null) === 'on-dark' ? 'outline' : ($link['style'] ?? null);

        return array_filter([
            'to' => $to,
            'label' => $link['label'] ?? null,
            'style' => $style,
            'arrow' => ($link['arrow'] ?? false) === true ? true : null,
            'newTab' => ($link['newTab'] ?? false) === true ? true : null,
        ], fn (mixed $value) => $value !== null);
    }

    /**
     * A link that is always drawn in the text style, so it stores no style.
     *
     * @param  array<string, mixed>  $link
     * @return array<string, mixed>
     */
    private function textLink(array $link): array
    {
        $link = $this->link($link);
        unset($link['style']);

        return $link;
    }

    /**
     * Prepared values as they are stored: `$markdown` as long text, `$ref` as an id, `$media` as a picture, and every
     * link with its target looked up. Empty values are left out.
     */
    private function convert(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        if (array_key_exists('$markdown', $value)) {
            return is_string($value['$markdown']) ? Markdown::toRichText($value['$markdown']) : null;
        }
        if (array_key_exists('$ref', $value)) {
            return is_string($value['$ref']) ? ($this->document)($value['$ref']) : null;
        }
        if (array_key_exists('$media', $value)) {
            return $this->picture($value);
        }
        if (! array_is_list($value) && array_key_exists('to', $value)) {
            return $this->link($value);
        }

        $converted = [];
        foreach ($value as $key => $item) {
            $item = $this->convert($item);
            if ($item !== null && $item !== '' && $item !== []) {
                $converted[$key] = $item;
            }
        }

        return array_is_list($value) ? array_values($converted) : $converted;
    }

    /**
     * The ids of the entries of a list that pass the test, in the order of the list.
     *
     * @param  list<array<string, mixed>>  $entries
     * @param  Closure(array<string, mixed>): bool  $test
     * @return list<string>
     */
    private function entries(string $kind, array $entries, Closure $test): array
    {
        $ids = [];
        foreach ($entries as $entry) {
            if ($test($entry) && is_string($entry['key'] ?? null) && ($id = ($this->document)("{$kind}/{$entry['key']}")) !== null) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /** @return list<string> the ids of a list of `$ref`s */
    private function ids(mixed $refs): array
    {
        $ids = [];
        foreach (is_array($refs) ? $refs : [] as $ref) {
            $id = $this->convert($ref);
            if (is_string($id)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function renamed(array $values, string $from, string $to): array
    {
        if (array_key_exists($from, $values)) {
            $values[$to] = $values[$from];
            unset($values[$from]);
        }

        return $values;
    }

    /** @return array<string, mixed> */
    private function seo(mixed $seo): array
    {
        $seo = is_array($seo) ? $seo : [];

        return $this->withoutEmpty([
            'title' => $seo['title'] ?? null,
            'description' => $seo['description'] ?? null,
            'image' => $this->picture($seo['image'] ?? null),
        ]);
    }

    /** @return array{file: string}|null */
    private function picture(mixed $value): ?array
    {
        $id = $this->file($value);

        return $id === null ? null : ['file' => $id];
    }

    private function file(mixed $value): ?string
    {
        return is_array($value) && is_string($value['$media'] ?? null) ? ($this->media)($value['$media']) : null;
    }

    /**
     * Empty fields are left out of the prepared content already; this also drops empty strings and lists that the
     * renames leave behind.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function withoutEmpty(array $values): array
    {
        return array_filter($values, fn (mixed $value) => $value !== null && $value !== '' && $value !== []);
    }
}
