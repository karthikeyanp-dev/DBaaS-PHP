<?php

namespace App\Filament\Resources\People;

use App\Auth\Role;
use App\Filament\Resources\People\Pages\ListPeople;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * People basics (Phase 1): who can sign in, with which role, and whether an admin's authenticator app is set up.
 * Admins only, by UserPolicy.
 */
class PersonResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'people';

    protected static ?string $modelLabel = 'person';

    protected static ?string $pluralModelLabel = 'people';

    protected static ?string $navigationLabel = 'People';

    protected static ?int $navigationSort = 90;

    protected static ?string $recordTitleAttribute = 'name';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('role')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (Role $state): string => $state->label()),
                TextColumn::make('app')
                    ->label('Authenticator app')
                    ->state(fn (User $record): string => match (true) {
                        ! $record->isAdmin() => 'Not needed',
                        $record->hasApp() => 'Set up',
                        default => 'Not set up yet',
                    }),
                TextColumn::make('switched_off_at')
                    ->label('Signing in')
                    ->state(fn (User $record): string => $record->isSwitchedOff() ? 'Switched off' : 'On'),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeople::route('/'),
        ];
    }
}
