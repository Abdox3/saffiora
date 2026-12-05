<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Support\Locale;
use App\Support\Roles;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('naqsha.admin.users.label'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label(__('naqsha.fields.name'))
                                ->required()
                                ->maxLength(255),
                            TextInput::make('email')
                                ->label(__('naqsha.fields.email'))
                                ->email()
                                ->required()
                                ->unique(ignoreRecord: true),
                        ]),
                        Grid::make(2)->schema([
                            TextInput::make('password')
                                ->label(__('naqsha.fields.password'))
                                ->password()
                                ->revealable()
                                ->dehydrateStateUsing(fn (?string $state) => filled($state) ? Hash::make($state) : null)
                                ->dehydrated(fn (?string $state) => filled($state))
                                ->required(fn (string $operation) => $operation === 'create'),
                            Select::make('locale')
                                ->label(__('naqsha.nav.language'))
                                ->options(Locale::options())
                                ->default('ar')
                                ->required(),
                        ]),
                        Grid::make(2)->schema([
                            Select::make('roles')
                                ->label(__('naqsha.admin.users.role'))
                                ->relationship('roles', 'name')
                                ->getOptionLabelFromRecordUsing(fn ($record) => Roles::label($record->name))
                                ->multiple()
                                ->preload()
                                ->required(),
                            Toggle::make('is_active')
                                ->label(__('naqsha.admin.users.active'))
                                ->default(true)
                                ->inline(false),
                        ]),
                    ]),
            ]);
    }
}
