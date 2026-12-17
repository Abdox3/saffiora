<?php

namespace App\Filament\Resources\Products\Tables;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('gallery')
                    ->label('')
                    ->collection('gallery')
                    ->conversion('thumb')
                    ->limit(1)
                    ->circular(),
                TextColumn::make('name_ar')
                    ->label(__('naqsha.admin.products.label'))
                    ->description(fn (Product $record) => $record->name_en)
                    ->searchable(['name_ar', 'name_en', 'sku'])
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('naqsha.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn (ProductType $state) => $state->label())
                    ->color(fn (ProductType $state) => $state === ProductType::Can ? 'warning' : 'info'),
                TextColumn::make('canSpec.max_hospitality_items')
                    ->label(__('naqsha.catalog.capacity', ['count' => '']))
                    ->placeholder('—')
                    ->alignCenter(),
                TextColumn::make('price')
                    ->label(__('naqsha.fields.price'))
                    ->money(config('naqsha.currency.code'))
                    ->sortable(),
                TextColumn::make('cost_price')
                    ->label(__('naqsha.fields.cost_price'))
                    ->money(config('naqsha.currency.code'))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('unit_profit')
                    ->label(__('naqsha.admin.products.unit_profit'))
                    ->state(fn (Product $record): float => round((float) $record->price - $record->baseCost(), 2))
                    ->money(config('naqsha.currency.code'))
                    ->badge()
                    ->color(fn (float $state): string => match (true) {
                        $state > 0 => 'success',
                        $state < 0 => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(),
                TextColumn::make('min_order_qty')
                    ->label(__('naqsha.fields.min_order_qty'))
                    ->placeholder('—')
                    ->alignCenter(),
                TextColumn::make('inventory.current_stock')
                    ->label(__('naqsha.admin.inventory.current'))
                    ->badge()
                    ->color(fn (Product $record) => match (true) {
                        $record->inventory === null => 'gray',
                        $record->inventory->current_stock <= $record->inventory->reorder_threshold => 'danger',
                        default => 'success',
                    })
                    ->placeholder('0')
                    ->alignCenter(),
                TextColumn::make('inventory.reserved_stock')
                    ->label(__('naqsha.admin.inventory.reserved'))
                    ->placeholder('0')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('categories.name_ar')
                    ->label(__('naqsha.admin.categories.plural'))
                    ->badge()
                    ->color('info')
                    ->limitList(2)
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label(__('naqsha.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('naqsha.fields.type'))
                    ->options(ProductType::options()),
                SelectFilter::make('categories')
                    ->relationship('categories', 'name_ar')
                    ->label(__('naqsha.admin.categories.plural'))
                    ->preload()
                    ->multiple(),
                TernaryFilter::make('is_active')
                    ->label(__('naqsha.fields.is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('capture')
                    ->label(__('naqsha.capture.open'))
                    ->icon('heroicon-o-camera')
                    ->color('gray')
                    ->url(fn (Product $record) => ProductResource::getUrl('capture', ['record' => $record])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
