<?php

namespace App\Filament\Resources\Users\Tables;

use App\Support\Locale;
use App\Support\Roles;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('naqsha.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('naqsha.fields.email'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('roles.name')
                    ->label(__('naqsha.admin.users.role'))
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Roles::label($state)),
                TextColumn::make('locale')
                    ->label(__('naqsha.nav.language'))
                    ->formatStateUsing(fn (string $state) => Locale::name($state)),
                IconColumn::make('is_active')
                    ->label(__('naqsha.admin.users.active'))
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
