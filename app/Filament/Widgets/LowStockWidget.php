<?php

namespace App\Filament\Widgets;

use App\Models\InventoryItem;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Wooden cans especially have long lead times, so a low-stock signal on the dashboard is
 * what keeps a stock-out from becoming a production delay.
 */
class LowStockWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function getTableHeading(): string
    {
        return __('naqsha.admin.inventory.low_stock_alert', [
            'count' => InventoryItem::low()->count(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => InventoryItem::query()->with('product')->low()->orderBy('current_stock'))
            ->modelLabel(__('naqsha.admin.inventory.label'))
            ->pluralModelLabel(__('naqsha.admin.inventory.plural'))
            ->emptyStateHeading(__('naqsha.admin.inventory.no_low_stock'))
            ->paginated([5, 10, 25])
            ->columns([
                TextColumn::make('product.name_ar')->label(__('naqsha.admin.products.label')),
                TextColumn::make('current_stock')->label(__('naqsha.admin.inventory.current'))->alignCenter()->color('danger'),
                TextColumn::make('reserved_stock')->label(__('naqsha.admin.inventory.reserved'))->alignCenter(),
                TextColumn::make('reorder_threshold')->label(__('naqsha.admin.inventory.threshold'))->alignCenter(),
                TextColumn::make('reorder_qty')->label(__('naqsha.admin.inventory.reorder_qty'))->alignCenter(),
                TextColumn::make('last_restocked_at')
                    ->label(__('naqsha.admin.inventory.last_restocked_at'))
                    ->since()
                    ->placeholder('—'),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
