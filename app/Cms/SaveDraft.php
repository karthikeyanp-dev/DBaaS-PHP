<?php

namespace App\Cms;

use App\Models\Document;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Saves a batch of operations into the draft of a document (BUILD-PLAN.md, architecture 3). In one transaction: lock
 * the document row, look up the batch id, apply each operation against the definition, store the draft and the batch
 * id with its answer. A batch sent again after a lost answer gets the earlier answer, so it is applied once.
 *
 * The answer: the draft version after the batch, whether visitors see exactly this draft, the operations that were not
 * applied with their problem, and `latest` (the draft as it is now) whenever the editor's copy is not it any more:
 * somebody else saved in between, or an operation was not applied.
 *
 * Who may change which document is checked by the caller (DocumentPolicy); this class checks the content.
 */
final class SaveDraft
{
    /** Batches are kept this long, which is far longer than any editor keeps trying to send one. */
    public const int KEEP_HOURS = 24;

    public const int MOST_OPERATIONS = 500;

    /**
     * @param  list<mixed>  $operations
     * @return array{version: int, isPublished: bool, conflicts: list<array<string, mixed>>, latest?: array{version: int, content: array<array-key, mixed>}, repeated?: true}
     */
    public function save(string $documentId, User $by, string $batch, int $base, array $operations): array
    {
        if (preg_match('/^[A-Za-z0-9-]{8,40}$/', $batch) !== 1) {
            throw new InvalidArgumentException('This save has no batch id.');
        }
        if (count($operations) > self::MOST_OPERATIONS) {
            throw new InvalidArgumentException('Too many changes at once.');
        }

        $read = [];
        foreach ($operations as $operation) {
            $one = Operations::read($operation);
            if (is_string($one)) {
                throw new InvalidArgumentException($one);
            }
            $read[] = $one;
        }

        return DB::transaction(function () use ($documentId, $by, $batch, $base, $read): array {
            $document = Document::query()->whereKey($documentId)->whereNull('deleted_at')->lockForUpdate()->first()
                ?? throw (new ModelNotFoundException)->setModel(Document::class, [$documentId]);

            $earlier = DB::table('applied_saves')->where('document_id', $document->id)->where('batch', $batch)->value('answer');
            if (is_string($earlier)) {
                /** @var array{version: int, isPublished: bool, conflicts: list<array<string, mixed>>} $answer */
                $answer = JsonContent::decode($earlier);

                return [...$answer, ...$this->latest($document, $answer['version'] !== $document->draft_version), 'repeated' => true];
            }

            $before = $document->draft_version;
            $result = (new Operations($document->type(), fn (string $id): ?string => self::fileKind($id)))
                ->applyAll($document->draft, $read);

            if (! JsonContent::same($result['content'], $document->draft)) {
                $document->draft = $result['content'];
                $document->draft_version = $before + 1;
                $document->changed_by = $by->id;
                $document->changed_at = now();
                $document->save();
            }

            $answer = [
                'version' => $document->draft_version,
                'isPublished' => $document->isPublished(),
                'conflicts' => $result['conflicts'],
            ];

            DB::table('applied_saves')->where('document_id', $document->id)
                ->where('created_at', '<', now()->subHours(self::KEEP_HOURS))->delete();
            DB::table('applied_saves')->insert([
                'document_id' => $document->id,
                'batch' => $batch,
                'user_id' => $by->id,
                'answer' => JsonContent::encode($answer),
                'created_at' => now(),
            ]);

            return [...$answer, ...$this->latest($document, $base !== $before || $result['conflicts'] !== [])];
        });
    }

    /** @return array{latest?: array{version: int, content: array<array-key, mixed>}} */
    private function latest(Document $document, bool $needed): array
    {
        return $needed ? ['latest' => ['version' => $document->draft_version, 'content' => $document->draft]] : [];
    }

    private static function fileKind(string $id): ?string
    {
        $kind = Media::query()->whereKey($id)->value('kind');

        return is_string($kind) ? $kind : null;
    }
}
