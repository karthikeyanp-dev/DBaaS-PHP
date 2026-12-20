<?php

use App\Cms\Check;
use App\Cms\Documents;
use App\Cms\Entries;
use App\Models\Certificate;
use App\Models\Logo;
use App\Models\Vacancy;
use App\Support\UkDay;
use Illuminate\Support\Carbon;

// The kinds of document and list entry, and the tables of vacancies, certificates and logos.

function vacancy(array $values = []): Vacancy
{
    $vacancy = new Vacancy(['key' => $values['key'] ?? 'role-'.Vacancy::query()->count(), 'status' => $values['status'] ?? 'open']);
    $vacancy->fillContent(['title' => 'A role', 'department' => 'engineering', ...$values['content'] ?? []]);
    $vacancy->closing_date = $values['closing'] ?? null;
    $vacancy->save();

    return $vacancy;
}

it('knows every kind of document and of list entry', function () {
    expect(array_keys(Documents::all()))->toBe(['menu', 'page', 'policy', 'recipients', 'service', 'site', 'wording'])
        ->and(array_keys(Entries::all()))->toBe(['certificate', 'logo', 'vacancy'])
        ->and(Documents::get('site')->hasAddress)->toBeFalse()
        ->and(Documents::get('service')->hasAddress)->toBeTrue();
});

it('gives new documents without an address the defaults inside their groups', function () {
    $menu = Documents::get('menu')->create([]);

    expect($menu['phoneBar']['callLabel'])->toBe('Call us')
        ->and($menu['spoken']['skipLink'])->toBe('Skip to content')
        ->and($menu['homeLabel'])->toBe('Home');
});

it('stores the fields of an entry in its columns and gives them back as the definition names them', function () {
    $points = [['id' => '01KBZ6E7X2P0M7Y9H3V5C8N4QR', 'text' => 'First point']];
    $vacancy = vacancy(['content' => ['location' => 'Orkney', 'responsibilities' => $points], 'closing' => '2026-12-31']);

    $read = Vacancy::query()->findOrFail($vacancy->id);

    expect($read->content())->toBe([
        'id' => $vacancy->id,
        'title' => 'A role',
        'department' => 'engineering',
        'location' => 'Orkney',
        'responsibilities' => $points,
        'closingDate' => '2026-12-31',
    ])->and(Vacancy::type()->check(array_diff_key($read->content(), ['id' => true]), Check::Publish))->toBe([]);
});

it('shows an open role until the end of its closing day in London', function () {
    $today = vacancy(['closing' => '2026-12-20']);
    vacancy(['closing' => '2026-12-19']);
    $always = vacancy();
    vacancy(['status' => 'closed']);
    vacancy(['status' => 'draft']);
    $binned = vacancy();
    $binned->deleted_at = Carbon::now();
    $binned->save();

    // The last second of 20 December in London, then the first of the 21st.
    Carbon::setTestNow(Carbon::parse('2026-12-20 23:59:59', 'Europe/London'));
    expect(Vacancy::query()->openOn(UkDay::today())->pluck('id')->all())->toEqualCanonicalizing([$today->id, $always->id]);

    Carbon::setTestNow(Carbon::parse('2026-12-21 00:00:00', 'Europe/London'));
    expect(Vacancy::query()->openOn(UkDay::today())->pluck('id')->all())->toBe([$always->id]);

    // On a summer night London is an hour ahead of UTC: at 23:30 UTC on 30 June it is already 1 July there.
    vacancy(['closing' => '2027-06-30', 'key' => 'summer']);
    Carbon::setTestNow(Carbon::parse('2027-06-30 23:30:00', 'UTC'));
    expect(UkDay::today())->toBe('2027-07-01')
        ->and(Vacancy::query()->where('key', 'summer')->openOn(UkDay::today())->exists())->toBeFalse();

    Carbon::setTestNow();
});

it('lists the live certificates and logos in their own order', function () {
    $second = (new Certificate(['status' => 'live', 'sort_order' => 20]))->fillContent(['title' => 'Second', 'kind' => 'iso']);
    $second->save();
    $first = (new Certificate(['status' => 'live', 'sort_order' => 10]))->fillContent(['title' => 'First', 'kind' => 'iso']);
    $first->save();
    (new Certificate(['status' => 'draft']))->fillContent(['title' => 'Draft', 'kind' => 'iso'])->save();
    (new Logo(['status' => 'live']))->fillContent(['title' => 'A client', 'kind' => 'client'])->save();

    expect(Certificate::query()->shown()->pluck('title')->all())->toBe(['First', 'Second'])
        ->and(Logo::query()->shown()->count())->toBe(1);
});
