<?php

use Illuminate\Support\Facades\Blade;

// <x-cms.icon>: the icons of design/icons/ in a template.

it('draws the icon with its attributes', function () {
    $html = Blade::render('<x-cms.icon name="shield-check" class="size-20 text-brand" />');

    expect($html)->toContain('<svg aria-hidden="true" focusable="false" class="size-20 text-brand"')
        ->toContain('viewBox="0 0 24 24"');
});

it('draws nothing for an icon left empty', function (?string $name) {
    expect(trim(Blade::render('<x-cms.icon :name="$name" />', ['name' => $name])))->toBe('');
})->with([null, '']);

it('refuses a name that is not an icon', function () {
    Blade::render('<x-cms.icon name="rocket" />');
})->throws(Exception::class, "There is no icon called 'rocket'");
