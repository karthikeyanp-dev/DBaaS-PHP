<?php

use App\Cms\Icons;

// The icon set of design/icons/ (design/README.md, "Icons") and the icons the content names.

it('has the 36 icons of the design, 31 of them for editors', function () {
    expect(Icons::all())->toHaveCount(36)
        ->and(Icons::forEditors())->toHaveCount(31)
        ->and(Icons::forEditors())->not->toContain(...Icons::INTERFACE)
        ->and(Icons::all())->toContain(...Icons::INTERFACE);
});

it('has only line icons drawn as the README says', function (string $name) {
    $svg = (string) file_get_contents(Icons::directory()."/{$name}.svg");
    $width = in_array($name, ['menu', 'close'], true) ? '2' : '1.8';

    expect($svg)
        ->toStartWith('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"')
        ->toContain('stroke="currentColor"')
        ->toContain("stroke-width=\"{$width}\"")
        ->toContain('stroke-linecap="round"')
        ->toContain('stroke-linejoin="round"')
        ->not->toMatch('/<script|<style|<image|href=|on[a-z]+=|#[0-9a-f]{3,6}/i');
})->with(Icons::all());

it('fails when the content names an icon that editors may not use', function () {
    $content = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/content/site-content.json'), true);

    $named = [];
    array_walk_recursive($content, function (mixed $value, int|string $key) use (&$named) {
        if ($key === 'icon') {
            $named[] = $value;
        }
    });

    expect($named)->not->toBeEmpty();
    foreach (array_unique($named) as $name) {
        expect(Icons::forEditors())->toContain($name);
    }
});

it('knows an icon by its exact name only', function () {
    expect(Icons::exists('cloud'))->toBeTrue()
        ->and(Icons::exists('Cloud'))->toBeFalse()
        ->and(Icons::exists('../icons/cloud'))->toBeFalse()
        ->and(Icons::exists('rocket'))->toBeFalse();
});

it('draws an icon hidden from screen readers, with the attributes given', function () {
    $svg = Icons::svg('cloud', ['class' => 'size-20 text-brand', 'data-x' => '"<']);

    expect($svg)->toStartWith('<svg aria-hidden="true" focusable="false" class="size-20 text-brand" data-x="&quot;&lt;" xmlns=')
        ->toEndWith('</svg>');
});

it('refuses an icon that does not exist', function () {
    Icons::svg('rocket');
})->throws(InvalidArgumentException::class, "There is no icon called 'rocket'");
