<?php

/*
| The design tokens in resources/css/theme.css against design/README.md and the mockups. The README is read, not
| copied here, so a change on either side fails until both agree. Values the README does not list must at least be
| values the mockups use, or settled in docs/decisions.md.
*/

function themeCss(): string
{
    return (string) file_get_contents(dirname(__DIR__, 2).'/resources/css/theme.css');
}

/** @return array<string, string> file name => contents, for every stylesheet of the website and the editor */
function stylesheets(): array
{
    $sheets = [];
    foreach (glob(dirname(__DIR__, 2).'/resources/css/*.css') ?: [] as $file) {
        $sheets[basename($file)] = (string) file_get_contents($file);
    }

    return $sheets;
}

function designReadme(): string
{
    return (string) file_get_contents(dirname(__DIR__, 2).'/design/README.md');
}

/** @return array<string, string> token name without the leading dashes => value, from the @theme block */
function themeTokens(): array
{
    preg_match('/@theme\s*\{(.*?)\n\}/s', themeCss(), $block);
    $body = preg_replace('#/\*.*?\*/#s', '', $block[1] ?? '') ?? '';
    preg_match_all('/--([a-z0-9*-]+)\s*:\s*([^;]+);/', $body, $matches, PREG_SET_ORDER);

    $tokens = [];
    foreach ($matches as [, $name, $value]) {
        $tokens[$name] = trim($value);
    }

    return $tokens;
}

/** @return list<string> every value of a CSS property in the page mockups, such as "15px" */
function mockupValues(string $property): array
{
    $values = [];
    foreach (glob(dirname(__DIR__, 2).'/design/mockups/{0[1-9],1[0-9]}-*.html', GLOB_BRACE) ?: [] as $file) {
        preg_match_all('/(?<![-a-z])'.preg_quote($property, '/').':\s*([0-9.]+px)/', (string) file_get_contents($file), $found);
        array_push($values, ...$found[1]);
    }

    return array_values(array_unique($values));
}

it('switches off every one of Tailwind\'s own tokens first', function () {
    expect(array_key_first(themeTokens()))->toBe('*')
        ->and(themeTokens()['*'])->toBe('initial');
});

it('has every colour of the README with the same value', function () {
    preg_match('/## Colour tokens(.*?)\n## /s', designReadme(), $section);
    preg_match_all('/^\| ([a-z0-9-]+) \| (#[0-9A-F]{6})(?: \/ (#[0-9A-F]{6}))? \|/mi', $section[1], $rows, PREG_SET_ORDER);

    expect($rows)->toHaveCount(17);

    foreach ($rows as $row) {
        expect(themeTokens()['color-'.$row[1]] ?? null)->toBe(strtolower($row[2]), "colour {$row[1]}");

        if (isset($row[3])) {
            expect(themeTokens()['color-'.$row[1].'-2'] ?? null)->toBe(strtolower($row[3]), "colour {$row[1]}-2");
        }
    }
});

it('has no colour the README and the decisions do not name', function () {
    preg_match_all('/#[0-9A-F]{6}/i', designReadme(), $readme);
    $settled = ['#FFFFFF', '#B42318', '#9160A5', '#C9A3D7', '#8C6A9A'];
    $allowed = array_map(strtolower(...), [...$readme[0], ...$settled]);

    foreach (themeTokens() as $name => $value) {
        if (str_starts_with($name, 'color-')) {
            expect($allowed)->toContain($value);
        }
    }

    // And the decisions really settled the two that are not in the README.
    $decisions = (string) file_get_contents(dirname(__DIR__, 2).'/docs/decisions.md');
    foreach (array_slice($settled, 1) as $colour) {
        expect($decisions)->toContain($colour);
    }
});

it('has no colour written anywhere else in the stylesheets, the editor\'s included', function () {
    expect(stylesheets())->toHaveKeys(['theme.css', 'site.css', 'fonts.css']);

    foreach (stylesheets() as $name => $css) {
        $outside = preg_replace('/@theme\s*\{.*?\n\}/s', '', $css) ?? '';
        $outside = preg_replace('#/\*.*?\*/#s', '', $outside) ?? '';

        expect($outside)->not->toMatch('/#[0-9a-f]{3,8}\b|rgba?\(|hsla?\(|oklch\(/i', $name);
    }
});

it('has the type of the README', function () {
    $tokens = themeTokens();
    $readme = designReadme();

    $sizes = [
        'h1-home' => '/Home h1 (\d+) px \/ ([\d.]+)/',
        'h1' => '/inner page h1 (\d+) px \/ ([\d.]+)/',
        'h1-doc' => '/policy h1 (\d+) px \/ ([\d.]+)/',
        'h2' => '/; h2 (\d+) px \/ ([\d.]+)/',
        'base' => '/body (\d+) px \/ ([\d.]+)/',
    ];

    foreach ($sizes as $role => $pattern) {
        expect(preg_match($pattern, $readme, $found))->toBe(1, "README names the {$role} size")
            ->and($tokens["text-{$role}"])->toBe("{$found[1]}px")
            ->and($tokens["text-{$role}--line-height"])->toBe($found[2]);
    }

    preg_match('/small (\d+) px/', $readme, $small);
    preg_match('/Eyebrow: (\d+) px, (\d+), uppercase, letter-spacing ([\d.]+em)/', $readme, $eyebrow);
    preg_match('/letter-spacing about (-[\d.]+em)/', $readme, $heading);

    expect($tokens['text-small'])->toBe("{$small[1]}px")
        ->and($tokens['text-eyebrow'])->toBe("{$eyebrow[1]}px")
        ->and($tokens['text-eyebrow--font-weight'])->toBe($eyebrow[2])
        ->and($tokens['text-eyebrow--letter-spacing'])->toBe($eyebrow[3])
        ->and($tokens['tracking-eyebrow'])->toBe($eyebrow[3])
        ->and($tokens['tracking-heading'])->toBe($heading[1])
        ->and($tokens['font-heading'])->toStartWith("'Plus Jakarta Sans'")
        ->and($tokens['font-body'])->toStartWith("'Inter'");
});

it('changes the type at 640 px and below as the README says', function () {
    preg_match('/At 640 px and below: h1 (\d+) px, h2 (\d+) px, lead (\d+) px/', designReadme(), $phone);
    preg_match('/@media \(width < 641px\)\s*\{\s*:root\s*\{(.*?)\}/s', themeCss(), $block);

    expect($block[1] ?? '')
        ->toContain("--text-h1-home: {$phone[1]}px;")
        ->toContain("--text-h1: {$phone[1]}px;")
        ->toContain("--text-h1-doc: {$phone[1]}px;")
        ->toContain("--text-h2: {$phone[2]}px;")
        ->toContain("--text-lead: {$phone[3]}px;");
});

it('has only text sizes and radii that the mockups use', function () {
    $sizes = mockupValues('font-size');
    $radii = mockupValues('border-radius');

    foreach (themeTokens() as $name => $value) {
        // Sizes only: text-h2, text-21, not text-h2--line-height.
        if (preg_match('/^text-[a-z0-9]+(-[a-z0-9]+)*$/', $name) === 1) {
            expect($sizes)->toContain($value);
        }
        if (str_starts_with($name, 'radius-')) {
            expect($radii)->toContain($value);
        }
    }
});

it('has the layout of the README', function () {
    $tokens = themeTokens();
    $readme = designReadme();

    preg_match('/Container max (\d+) px with (\d+) px side padding/', $readme, $container);
    preg_match('/Radii: (\d+) px large panels and forms, (\d+) px cards, (\d+) px logo tiles, (\d+) px icon chips/', $readme, $radii);
    preg_match('/Shadow \(stats card only\): `0 (\d+)px (\d+)px (-\d+)px rgba\((\d+), (\d+), (\d+), ([\d.]+)\)`/', $readme, $shadow);

    // The README's width is the content's, as in the mockups, so the sides come on top of it.
    expect($tokens['container-page'])->toBe("calc({$container[1]}px + 2 * {$container[2]}px)")
        ->and($tokens['radius-panel'])->toBe("{$radii[1]}px")
        ->and($tokens['radius-card'])->toBe("{$radii[2]}px")
        ->and($tokens['radius-tile'])->toBe("{$radii[3]}px")
        ->and($tokens['radius-chip'])->toBe("{$radii[4]}px")
        ->and($tokens['shadow-stats'])
        ->toBe("0 {$shadow[1]}px {$shadow[2]}px {$shadow[3]}px rgb({$shadow[4]} {$shadow[5]} {$shadow[6]} / {$shadow[7]})");
});

it('has the three breakpoints of the plan and no other', function () {
    $breakpoints = array_filter(themeTokens(), fn (string $name) => str_starts_with($name, 'breakpoint-'), ARRAY_FILTER_USE_KEY);

    // Named after the widest width of the smaller layout: max-640: is 640 px and below, like the mockups' max-width.
    expect($breakpoints)->toBe([
        'breakpoint-640' => '641px',
        'breakpoint-1000' => '1001px',
        'breakpoint-1120' => '1121px',
    ]);

    preg_match_all('/@container page \(max-width: (\d+)px\)/', (string) file_get_contents(dirname(__DIR__, 2).'/design/mockups/01-Home.html'), $queries);
    expect(array_unique($queries[1]))->toEqualCanonicalizing(['1000', '640']);
});
