<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use App\Media\MediaLibrary;
use App\Media\RefusedFile;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Uploads one file. Livewire keeps it in its private temporary folder until this page hands it to MediaLibrary, which
 * judges it by content and refuses it with a message that says what to do.
 */
class UploadMedia extends CreateRecord
{
    protected static string $resource = MediaResource::class;

    protected static bool $canCreateAnother = false;

    private bool $alreadyThere = false;

    public function getTitle(): string
    {
        return 'Upload a file';
    }

    public function getBreadcrumb(): string
    {
        return 'Upload';
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Upload');
    }

    protected function handleRecordCreation(array $data): Model
    {
        $file = Arr::first(Arr::wrap($data['file'] ?? null));

        if (! $file instanceof TemporaryUploadedFile) {
            throw ValidationException::withMessages(['data.file' => 'Choose a file to upload.']);
        }

        $by = auth()->user();

        try {
            $stored = app(MediaLibrary::class)->store(
                $file->getRealPath(),
                $file->getClientOriginalName(),
                ['alt' => (string) ($data['alt'] ?? ''), 'caption' => isset($data['caption']) ? (string) $data['caption'] : null],
                $by instanceof User ? $by : null,
            );
        } catch (RefusedFile $refused) {
            throw ValidationException::withMessages(['data.file' => $refused->getMessage()]);
        } finally {
            $file->delete();
        }

        $this->alreadyThere = $stored->alreadyThere;

        return $stored->media;
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title($this->alreadyThere ? 'This file was already in Pictures & files' : 'File uploaded')
            ->body($this->alreadyThere ? 'Nothing new was stored: it is the same file, with its own alt text.' : null);
    }

    protected function getRedirectUrl(): string
    {
        return MediaResource::getUrl('index');
    }
}
