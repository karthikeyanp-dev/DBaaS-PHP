<?php

namespace App\Filament\Resources\Enquiries;

use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Filament\Resources\Enquiries\Pages\ViewEnquiry;
use App\Models\Delivery;
use App\Models\Submission;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

/**
 * Enquiries, first part (Phase 4): the forms visitors sent, newest first, and one of them with its answers in the words
 * the visitor saw, its file and what became of its emails. Admins only, by SubmissionPolicy. Opening one never changes
 * its status. Status, notes, filter, search, the spreadsheet and deleting come in Phase 6.
 */
class EnquiryResource extends Resource
{
    protected static ?string $model = Submission::class;

    protected static ?string $slug = 'enquiries';

    protected static ?string $modelLabel = 'enquiry';

    protected static ?string $pluralModelLabel = 'enquiries';

    protected static ?string $navigationLabel = 'Enquiries';

    protected static ?int $navigationSort = 50;

    protected static ?string $recordTitleAttribute = 'name';

    /** Times are shown as they are in the UK, where the company is. */
    public const string TIME_ZONE = 'Europe/London';

    public const string TIME = 'j M Y, H:i';

    public static function getTitleCaseModelLabel(): string
    {
        return ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return ucfirst(static::getPluralModelLabel());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['deliveries', 'file']))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime(self::TIME, self::TIME_ZONE)
                    ->sortable(),
                TextColumn::make('kind')
                    ->label('Form')
                    ->formatStateUsing(fn (string $state): string => Submission::KINDS[$state] ?? $state),
                TextColumn::make('name')
                    ->label('Name'),
                TextColumn::make('email')
                    ->label('Email address'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('file')
                    ->label('File')
                    ->state(fn (Submission $record): string => $record->file === null ? '' : ($record->kind === 'cv' ? 'CV' : 'Attachment')),
                TextColumn::make('emails')
                    ->label('Emails')
                    ->state(fn (Submission $record): string => self::emailsInShort($record))
                    ->color(fn (string $state): ?string => $state === 'Email not sent' ? 'danger' : null),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No enquiries yet')
            ->emptyStateDescription('Forms sent from the website appear here.');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('From')
                ->columns(2)
                ->schema([
                    TextEntry::make('kind')->label('Form')->formatStateUsing(fn (string $state): string => Submission::KINDS[$state] ?? $state),
                    TextEntry::make('created_at')->label('Received')->dateTime(self::TIME, self::TIME_ZONE),
                    TextEntry::make('name')->label('Name')->placeholder('No name given'),
                    TextEntry::make('email')->label('Email address')->copyable(),
                    TextEntry::make('page')->label('Sent from page')->placeholder('Not known'),
                    TextEntry::make('status')->label('Status')->badge()->formatStateUsing(fn (string $state): string => ucfirst($state)),
                ]),
            Section::make('Answers')
                ->schema(fn (Submission $record): array => [
                    ...array_map(
                        fn (array $answer, int $at): TextEntry => TextEntry::make("answer{$at}")
                            ->label($answer['label'])
                            // Line breaks stay; what the visitor typed is never HTML.
                            ->state(nl2br(e(is_array($answer['value']) ? implode(', ', $answer['value']) : $answer['value'])))
                            ->html(),
                        $record->answers,
                        array_keys($record->answers),
                    ),
                    TextEntry::make('ticked_words')
                        ->label($record->ticked_means === 'accuracy' ? 'Confirmed the details are correct' : 'Agreed to be contacted')
                        ->visible($record->ticked_words !== null)
                        ->formatStateUsing(fn (string $state): string => 'Ticked: “'.$state.'”'),
                ]),
            Section::make('File')
                ->visible(fn (Submission $record): bool => $record->private_file_id !== null)
                ->schema([
                    TextEntry::make('file_name')
                        ->hiddenLabel()
                        ->state(fn (Submission $record): string => $record->file === null
                            ? 'The file is no longer there.'
                            : $record->file->name.' ('.Number::fileSize($record->file->bytes, maxPrecision: 1).')'),
                ]),
            Section::make('Emails')
                ->schema([
                    TextEntry::make('emails')
                        ->hiddenLabel()
                        ->listWithLineBreaks()
                        ->state(fn (Submission $record): array => self::emailsInFull($record))
                        ->placeholder('Nobody is set to receive this form, so it is only stored here.'),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnquiries::route('/'),
            'view' => ViewEnquiry::route('/{record}'),
        ];
    }

    /** "Email not sent" when one of its emails was given up on, "Waiting" while one is still to go, else "Sent". */
    public static function emailsInShort(Submission $submission): string
    {
        $states = $submission->deliveries->pluck('state')->all();

        return match (true) {
            in_array(Delivery::FAILED, $states, true) => 'Email not sent',
            in_array(Delivery::WAITING, $states, true) => 'Waiting',
            in_array(Delivery::SENT, $states, true) => 'Sent',
            default => '',
        };
    }

    /** @return list<string> one line per email */
    public static function emailsInFull(Submission $submission): array
    {
        return array_values($submission->deliveries->map(function (Delivery $delivery): string {
            $to = ($delivery->recipient === 'team' ? 'To the team' : 'To the visitor').", {$delivery->to_address}: ";
            $tries = $delivery->tries === 1 ? '1 try' : "{$delivery->tries} tries";

            return $to.match ($delivery->state) {
                Delivery::SENT => 'sent '.$delivery->sent_at?->timezone(self::TIME_ZONE)->format(self::TIME),
                Delivery::FAILED => "Email not sent, given up after {$tries} ({$delivery->last_error})",
                Delivery::SKIPPED => 'not sent, because the words of this email were empty',
                default => $delivery->tries === 0
                    ? 'waiting to be sent'
                    : "not sent yet, tried again at {$delivery->next_try_at?->timezone(self::TIME_ZONE)->format('H:i')} ({$tries} so far: {$delivery->last_error})",
            };
        })->all());
    }
}
