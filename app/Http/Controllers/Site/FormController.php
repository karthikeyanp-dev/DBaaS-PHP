<?php

namespace App\Http\Controllers\Site;

use App\Cms\Draw;
use App\Forms\Deliveries;
use App\Forms\FormAnswer;
use App\Forms\TakeForm;
use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

use function Illuminate\Support\defer;

/**
 * A form sent to the page that shows it: the contact, quote, certificate request or CV form, whichever the page's
 * published form section is, so the kind never comes from the request (App\Forms\TakeForm). A page stands at most one
 * form (`once` in its definition).
 *
 * With JavaScript the browser asks for JSON and shows the answer in place. Without it, the page comes back drawn with
 * its messages and what was typed: no redirect, because a public page has no session to carry them. Either way the
 * answer is never kept by the browser or the page cache, and the emails are tried after it has gone out.
 */
class FormController extends Controller
{
    public function __invoke(Request $request, TakeForm $forms, ?string $slug = null): Response|JsonResponse
    {
        $document = Document::query()->live()->where('live_slug', $slug ?? Document::HOME)->first();
        $section = $document === null ? null : self::formOf($document->published ?? []);
        abort_if($document === null || $section === null, 404);

        try {
            $answer = $forms->take($request, $document, $section);
        } catch (Throwable $failed) {
            // Never the form itself: it holds personal data. The kind of problem is enough to look further.
            Log::error('A form could not be taken on '.Document::address($document->live_slug).': '.class_basename($failed));
            $answer = FormAnswer::refused('failed', 500);
        }

        $submission = $answer->submission;
        if ($submission !== null) {
            defer(fn () => Deliveries::tryNow($submission));
        }

        $response = $request->expectsJson()
            ? new JsonResponse($answer->json(), $answer->status)
            : new Response(Draw::page($document, form: $answer->state()), $answer->status, ['Content-Type' => 'text/html; charset=UTF-8']);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /**
     * The form of a published page, if it shows one.
     *
     * @param  array<array-key, mixed>  $content
     * @return array<array-key, mixed>|null
     */
    public static function formOf(array $content): ?array
    {
        foreach (is_array($content['sections'] ?? null) ? $content['sections'] : [] as $section) {
            if (is_array($section) && ($section['type'] ?? null) === 'form' && ($section['hidden'] ?? false) !== true) {
                return $section;
            }
        }

        return null;
    }
}
