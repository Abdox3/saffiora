<?php

namespace App\Filament\Resources\StoreLocations;

use App\Filament\Resources\StoreLocations\Pages\CreateStoreLocation;
use App\Filament\Resources\StoreLocations\Pages\EditStoreLocation;
use App\Filament\Resources\StoreLocations\Pages\ListStoreLocations;
use App\Models\StoreLocation;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class StoreLocationResource extends Resource
{
    protected static ?string $model = StoreLocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('naqsha.admin.groups.settings');
    }

    public static function getModelLabel(): string
    {
        return __('naqsha.admin.store_locations.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('naqsha.admin.store_locations.plural');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('naqsha.admin.store_locations.label'))
                    ->description(__('naqsha.admin.store_locations.help'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name_ar')
                                ->label(__('naqsha.fields.name_ar'))
                                ->required()
                                ->maxLength(255)
                                ->placeholder('متجر سافيورا — حلب'),
                            TextInput::make('name_en')
                                ->label(__('naqsha.fields.name_en'))
                                ->maxLength(255)
                                ->placeholder('Saffiora Store — Aleppo'),
                        ]),
                        Grid::make(2)->schema([
                            TextInput::make('city_ar')
                                ->label(__('naqsha.admin.store_locations.city_ar'))
                                ->required()
                                ->maxLength(120)
                                ->placeholder('حلب'),
                            TextInput::make('city_en')
                                ->label(__('naqsha.admin.store_locations.city_en'))
                                ->maxLength(120)
                                ->placeholder('Aleppo'),
                        ]),
                        Grid::make(2)->schema([
                            TextInput::make('address_ar')
                                ->label(__('naqsha.admin.store_locations.address_ar'))
                                ->required()
                                ->maxLength(255),
                            TextInput::make('address_en')
                                ->label(__('naqsha.admin.store_locations.address_en'))
                                ->maxLength(255),
                        ]),
                        Grid::make(3)->schema([
                            TextInput::make('latitude')
                                ->label(__('naqsha.admin.store_locations.latitude'))
                                ->numeric()
                                ->required()
                                ->minValue(-90)
                                ->maxValue(90),
                            TextInput::make('longitude')
                                ->label(__('naqsha.admin.store_locations.longitude'))
                                ->numeric()
                                ->required()
                                ->minValue(-180)
                                ->maxValue(180),
                            TextInput::make('phone')
                                ->label(__('naqsha.checkout.phone'))
                                ->maxLength(40),
                        ]),
                        Grid::make(2)->schema([
                            Toggle::make('is_default')
                                ->label(__('naqsha.admin.store_locations.is_default'))
                                ->inline(false),
                            Toggle::make('is_active')
                                ->label(__('naqsha.fields.is_active'))
                                ->default(true)
                                ->inline(false),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_ar')
                    ->label(__('naqsha.fields.name'))
                    ->description(fn (StoreLocation $record) => $record->name_en)
                    ->searchable(['name_ar', 'name_en', 'city_ar', 'city_en']),
                TextColumn::make('city_ar')
                    ->label(__('naqsha.admin.store_locations.city_ar'))
                    ->badge()
                    ->color('info'),
                TextColumn::make('address_ar')
                    ->label(__('naqsha.admin.store_locations.address_ar'))
                    ->limit(40),
                TextColumn::make('coordinates')
                    ->label(__('naqsha.admin.store_locations.coordinates'))
                    ->state(fn (StoreLocation $record) => number_format((float) $record->latitude, 5).', '.number_format((float) $record->longitude, 5)),
                IconColumn::make('is_default')
                    ->label(__('naqsha.admin.store_locations.is_default'))
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label(__('naqsha.fields.is_active'))
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStoreLocations::route('/'),
            'create' => CreateStoreLocation::route('/create'),
            'edit' => EditStoreLocation::route('/{record}/edit'),
        ];
    }
}
