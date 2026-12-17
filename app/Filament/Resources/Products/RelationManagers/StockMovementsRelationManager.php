<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Read-only audit trail: movements are written by the inventory service, never edited by hand. */
class StockMovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'stockMovements';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('naqsha.admin.inventory.movements');
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modelLabel(__('naqsha.admin.inventory.movements'))
            ->pluralModelLabel(__('naqsha.admin.inventory.movements'))
            ->emptyStateHeading(__('naqsha.admin.inventory.no_movements'))
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('naqsha.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('naqsha.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn (StockMovementType $state) => $state->label())
                    ->color(fn (StockMovementType $state) => match ($state) {
                        StockMovementType::Restock, StockMovementType::Return_ => 'success',
                        StockMovementType::Damage => 'danger',
                        StockMovementType::Sale => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('quantity')
                    ->label(__('naqsha.common.quantity'))
                    ->alignCenter()
                    ->color(fn (StockMovement $record) => $record->quantity < 0 ? 'danger' : 'success'),
                TextColumn::make('order.order_number')
                    ->label(__('naqsha.admin.orders.number'))
                    ->placeholder('—'),
                TextColumn::make('user.name')
                    ->label(__('naqsha.admin.users.label'))
                    ->placeholder('—'),
                TextColumn::make('note')
                    ->label(__('naqsha.admin.inventory.movement_note'))
                    ->placeholder('—')
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('naqsha.fields.type'))
                    ->options(StockMovementType::options()),
            ])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
