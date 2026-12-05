<?php

namespace App\Filament\Resources\DeliveryZones\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeliveryZonesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('city_ar')->label('المدينة')->searchable(),
                TextColumn::make('area_name_ar')
                    ->label('المنطقة')
                    ->description(fn ($record) => $record->area_name_en)
                    ->searchable(),
                TextColumn::make('base_fee')
                    ->label(__('naqsha.common.delivery_fee'))
                    ->money(config('naqsha.currency.code'))
                    ->sortable(),
                TextColumn::make('orders_count')
                    ->label(__('naqsha.admin.analytics.orders_count'))
                    ->counts('orders')
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->label(__('naqsha.fields.is_active'))
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
