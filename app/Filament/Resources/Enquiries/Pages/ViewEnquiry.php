<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Submission;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

/** One enquiry. Opening it changes nothing, its status included. */
class ViewEnquiry extends ViewRecord
{
    protected static string $resource = EnquiryResource::class;

    public function getTitle(): string
    {
        $record = $this->getRecord();
        assert($record instanceof Submission);
        $kind = $record->kind === 'cv' ? 'CV' : 'Enquiry';

        return $record->name === '' ? $kind : "{$kind} from {$record->name}";
    }

    public function getBreadcrumb(): string
    {
        return 'Open';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label(fn (Submission $record): string => $record->kind === 'cv' ? 'Download the CV' : 'Download the file')
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (Submission $record): bool => $record->file !== null)
                ->url(fn (Submission $record): string => route('admin.enquiries.file', $record)),
        ];
    }
}
