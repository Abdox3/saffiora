<?php

namespace App\Filament\Resources\InventoryItems\Schemas;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InventoryItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('naqsha.admin.inventory.label'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)->schema([
                            Placeholder::make('product_name')
                                ->label(__('naqsha.admin.products.label'))
                                ->content(fn ($record) => $record?->product?->name_ar),
                            Placeholder::make('current_stock_display')
                                ->label(__('naqsha.admin.inventory.current'))
                                ->content(fn ($record) => $record?->current_stock ?? 0),
                        ]),
                        Grid::make(3)->schema([
                            TextInput::make('reorder_threshold')
                                ->label(__('naqsha.admin.inventory.threshold'))
                                ->numeric()
                                ->minValue(0)
                                ->required(),
                            TextInput::make('reorder_qty')
                                ->label(__('naqsha.admin.inventory.reorder_qty'))
                                ->numeric()
                                ->minValue(0)
                                ->required(),
                            TextInput::make('unit_cost')
                                ->label(__('naqsha.admin.inventory.unit_cost'))
                                ->numeric()
                                ->minValue(0),
                        ]),
                    ]),
            ]);
    }
}
