<?php

namespace App\Filament\Resources\Media;

use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\Media\Pages\UploadMedia;
use App\Media\Detected;
use App\Models\Media;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;

/**
 * Pictures & files (Phase 1): the list, and uploading a file with its alt text. Files are judged, resized and stored by
 * App\Media\MediaLibrary; this screen only collects them. Editors and admins, by MediaPolicy.
 */
class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static ?string $slug = 'pictures-and-files';

    protected static ?string $modelLabel = 'file';

    protected static ?string $pluralModelLabel = 'pictures & files';

    protected static ?string $navigationLabel = 'Pictures & files';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'name';

    // Headings in sentence case, in plain words: "Pictures & files", not "Pictures & Files".
    public static function getTitleCaseModelLabel(): string
    {
        return ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return ucfirst(static::getPluralModelLabel());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('file')
                ->label('File')
                ->required()
                ->storeFiles(false)
                // 50 MB, counted as Laravel, Windows and our own messages count it: 1,024 bytes to a kilobyte. The
                // upload field shows sizes that way when told to, but reads this limit as 1,000-byte kilobytes:
                // 52,429 of those is 50 MB and 200 bytes. Livewire's upload rule (config/livewire.php) and
                // MediaLibrary hold the exact limits.
                ->maxSize(52429)
                ->extraInputAttributes(['data-file-size-base' => '1024'])
                ->helperText('A picture (JPEG, PNG, WebP, GIF, AVIF or SVG) or a PDF of up to 25 MB, or a video (MP4 or '
                    .'WebM) of up to 50 MB. Pictures are made smaller for the website when you upload them.'),
            TextInput::make('alt')
                ->label('Alt text')
                ->required()
                ->maxLength(300)
                ->helperText('Say what the picture shows, for people who cannot see it. For a PDF or a video, say what it is.'),
            TextInput::make('caption')
                ->label('Caption')
                ->maxLength(200)
                ->helperText('Optional. Shown under the file where the page design allows.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('current'))
            ->columns([
                ImageColumn::make('preview')
                    ->label('Preview')
                    ->state(fn (Media $record): ?string => self::previewUrl($record))
                    ->imageHeight(48),
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kind')
                    ->label('Kind')
                    ->state(fn (Media $record): string => $record->kindLabel()),
                TextColumn::make('size')
                    ->label('Size')
                    ->state(fn (Media $record): string => self::size($record)),
                TextColumn::make('alt')
                    ->label('Alt text')
                    ->limit(60)
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMedia::route('/'),
            'create' => UploadMedia::route('/upload'),
        ];
    }

    private static function previewUrl(Media $media): ?string
    {
        $current = $media->current;

        return match (true) {
            $current === null => null,
            $media->kind === Detected::PICTURE => url($current->url(160)),
            $media->kind === Detected::SVG => url($current->url()),
            default => null,
        };
    }

    private static function size(Media $media): string
    {
        $current = $media->current;

        if ($current === null) {
            return '';
        }

        $weight = Number::fileSize($current->bytes, precision: 1);

        return $current->width !== null && $current->height !== null
            ? "{$current->width} × {$current->height} px, {$weight}"
            : $weight;
    }
}
