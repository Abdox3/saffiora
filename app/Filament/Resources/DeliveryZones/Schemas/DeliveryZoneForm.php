<?php

namespace App\Filament\Resources\DeliveryZones\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeliveryZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('naqsha.checkout.zone'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('city_ar')->label('المدينة')->required()->default('حلب'),
                            TextInput::make('city_en')->label('City')->required()->default('Aleppo'),
                            TextInput::make('area_name_ar')->label('المنطقة')->required(),
                            TextInput::make('area_name_en')->label('Area'),
                        ]),
                        Grid::make(3)->schema([
                            TextInput::make('base_fee')
                                ->label(__('naqsha.common.delivery_fee'))
                                ->numeric()
                                ->minValue(0)
                                ->required()
                                ->default(0)
                                ->suffix(config('naqsha.currency.code')),
                            TextInput::make('sort_order')
                                ->label(__('naqsha.fields.sort_order'))
                                ->numeric()
                                ->default(0),
                            Toggle::make('is_active')
                                ->label(__('naqsha.fields.is_active'))
                                ->default(true)
                                ->inline(false),
                        ]),
                    ]),
            ]);
    }
}
