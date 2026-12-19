<?php

use App\Media\RefusedFile;
use App\Media\Svg\SvgCleaner;

/*
| SVGs are read and written again with only safe elements and attributes; one that cannot be read is refused
| (docs/decisions.md, "Pictures and files").
*/

function cleanSvg(string $svg): string
{
    return SvgCleaner::clean($svg)['svg'];
}

it('keeps the drawing', function () {
    $clean = cleanSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><title>Logo</title>'
        .'<defs><linearGradient id="g"><stop offset="0" stop-color="#9160A5"/></linearGradient></defs>'
        .'<g transform="translate(1 1)"><path d="M0 0h10v10z" fill="url(#g)"/><circle cx="5" cy="5" r="4"/>'
        .'<text x="1" y="20" font-family="Inter">DBaaS</text></g></svg>');

    expect($clean)->toContain('<title>Logo</title>')
        ->toContain('<linearGradient id="g">')
        ->toContain('fill="url(#g)"')
        ->toContain('<circle cx="5" cy="5" r="4"/>')
        ->toContain('DBaaS');
});

it('takes out scripts, event handlers and foreign content', function () {
    $clean = cleanSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10" onload="alert(1)">'
        .'<script>alert(2)</script><rect width="5" height="5" onclick="alert(3)"/>'
        .'<foreignObject><iframe src="https://example.com"></iframe></foreignObject>'
        .'<animate attributeName="href" to="javascript:alert(4)"/><set attributeName="onmouseover" to="alert(5)"/></svg>');

    expect($clean)->not->toContain('alert')
        ->not->toContain('script')
        ->not->toContain('foreignObject')
        ->not->toContain('iframe')
        ->not->toContain('animate')
        ->toContain('<rect width="5" height="5"/>');
});

it('keeps links inside the drawing and pictures written into it, and nothing else', function () {
    $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    $clean = cleanSvg('<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10">'
        .'<symbol id="s"><rect width="1" height="1"/></symbol><use href="#s"/><use xlink:href="#s"/>'
        .'<use href="https://example.com/sprite.svg#s"/><use href="javascript:alert(1)"/>'
        .'<image href="'.$png.'" width="1" height="1"/><image href="https://example.com/track.png" width="1" height="1"/>'
        .'<image href="data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=" width="1" height="1"/></svg>');

    expect($clean)->toContain('href="#s"')
        ->toContain($png)
        ->not->toContain('example.com')
        ->not->toContain('javascript')
        ->not->toContain('image/svg+xml');
});

it('takes out styles that point outside the drawing', function () {
    $clean = cleanSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10">'
        .'<rect width="1" height="1" style="fill: url(https://example.com/x)"/>'
        .'<rect width="2" height="2" style="fill: #9160A5"/>'
        .'<rect width="3" height="3" fill="url(https://example.com/x)"/>'
        .'<rect width="4" height="4" fill="url(#local)"/></svg>');

    expect($clean)->not->toContain('example.com')
        ->toContain('style="fill: #9160A5"')
        ->toContain('fill="url(#local)"');
});

it('refuses a style element that does more than colour the drawing', function (string $style) {
    expect(fn () => cleanSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><style>'.$style.'</style></svg>'))
        ->toThrow(RefusedFile::class, SvgCleaner::UNREADABLE);
})->with([
    'an import' => '@import url(https://example.com/a.css);',
    'a remote background' => 'rect { fill: url(https://example.com/a.svg#x); }',
    'a font from elsewhere' => '@font-face { font-family: x; src: url(//example.com/a.woff); }',
]);

it('keeps a style element that only colours the drawing', function () {
    expect(cleanSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><style>.a { fill: #9160A5; }</style>'
        .'<rect class="a" width="1" height="1"/></svg>'))->toContain('.a { fill: #9160A5; }');
});

it('refuses documents that name files or addresses to read in', function () {
    expect(fn () => cleanSvg('<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY secret SYSTEM "file:///etc/passwd">]>'
        .'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><text>&secret;</text></svg>'))
        ->toThrow(RefusedFile::class, SvgCleaner::UNREADABLE);
});

it('takes its size from width and height, or from the viewBox, and writes both', function (string $attributes, array $size, string $viewBox) {
    $clean = SvgCleaner::clean('<svg xmlns="http://www.w3.org/2000/svg" '.$attributes.'><rect width="1" height="1"/></svg>');

    expect([$clean['width'], $clean['height']])->toBe($size)
        ->and($clean['svg'])->toContain('viewBox="'.$viewBox.'"')
        ->toContain('width="'.$size[0].'"')
        ->toContain('height="'.$size[1].'"');
})->with([
    'viewBox only' => ['viewBox="0 0 120 40"', [120, 40], '0 0 120 40'],
    'width and height in pixels' => ['width="64px" height="32"', [64, 32], '0 0 64 32'],
    'both' => ['width="200" height="100" viewBox="0 0 20 10"', [200, 100], '0 0 20 10'],
]);

it('refuses drawings it cannot read', function (string $svg) {
    expect(fn () => SvgCleaner::clean($svg))->toThrow(RefusedFile::class, SvgCleaner::UNREADABLE);
})->with([
    'broken markup' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect></svg>',
    'no size at all' => '<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" height="1"/></svg>',
    'a size in centimetres only' => '<svg xmlns="http://www.w3.org/2000/svg" width="5cm" height="5cm"/>',
    'larger than 20,000' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20001 10"/>',
    'not a drawing' => '<html xmlns="http://www.w3.org/1999/xhtml"><body/></html>',
    'empty' => '',
]);
