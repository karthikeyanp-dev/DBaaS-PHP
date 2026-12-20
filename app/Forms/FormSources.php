<?php

namespace App\Forms;

use App\Models\Certificate;
use App\Models\Document;
use App\Models\Vacancy;
use App\Support\UkDay;

/**
 * What the choices of the forms are made of (App\Cms\FormFields), from what is published: the names of the services, in
 * the order they were made, the live certificates in their own order, and the roles open today, UK time. The page
 * draws its form from these, and the server checks what was sent against the same ones.
 */
final class FormSources
{
    /** @return array{services: list<array{title: string}>, certificates: list<array{title: string, subtitle: string|null, kind: string|null}>} */
    public static function of(): array
    {
        $services = [];
        foreach (Document::query()->live()->where('kind', 'service')->orderBy('created_at')->orderBy('id')->get(['id', 'published']) as $service) {
            $title = $service->published['title'] ?? null;
            if (is_string($title) && trim($title) !== '') {
                $services[] = ['title' => trim($title)];
            }
        }

        $certificates = [];
        foreach (Certificate::query()->shown()->get() as $certificate) {
            $content = $certificate->content();
            if (is_string($content['title'] ?? null) && trim($content['title']) !== '') {
                $certificates[] = [
                    'title' => trim($content['title']),
                    'subtitle' => is_string($content['subtitle'] ?? null) ? $content['subtitle'] : null,
                    'kind' => is_string($content['kind'] ?? null) ? $content['kind'] : null,
                ];
            }
        }

        return ['services' => $services, 'certificates' => $certificates];
    }

    /** @return list<array{key: string, title: string}> the roles open today, in their order */
    public static function openRoles(): array
    {
        return array_values(array_map(
            fn (Vacancy $vacancy): array => ['key' => $vacancy->key, 'title' => (string) $vacancy->title],
            Vacancy::query()->openOn(UkDay::today())->orderBy('sort_order')->orderBy('id')->get()->all(),
        ));
    }

    /**
     * The name of a role that is no longer open, such as one that closed while the visitor was writing, or null when
     * there never was one with this key. A role in the bin keeps its key, so it is found too; a draft was never shown.
     */
    public static function roleTitle(string $key): ?string
    {
        $title = Vacancy::query()->where('key', $key)->whereIn('status', ['open', 'closed'])->value('title');

        return is_string($title) && trim($title) !== '' ? trim($title) : null;
    }
}
