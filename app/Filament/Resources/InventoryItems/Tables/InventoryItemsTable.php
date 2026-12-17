<?php

namespace App\Filament\Resources\InventoryItems\Tables;

use App\Enums\ProductType;
use App\Models\InventoryItem;
use App\Services\Inventory\InventoryService;
use App\Support\Roles;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InventoryItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name_ar')
                    ->label(__('naqsha.admin.products.label'))
                    ->description(fn (InventoryItem $record) => $record->product?->sku)
                    ->searchable(['name_ar', 'name_en'], isIndividual: false)
                    ->sortable(),
                TextColumn::make('product.type')
                    ->label(__('naqsha.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn (ProductType $state) => $state->label()),
                TextColumn::make('current_stock')
                    ->label(__('naqsha.admin.inventory.current'))
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('reserved_stock')
                    ->label(__('naqsha.admin.inventory.reserved'))
                    ->alignCenter()
                    ->color('warning'),
                TextColumn::make('available_stock')
                    ->label(__('naqsha.admin.inventory.available'))
                    ->state(fn (InventoryItem $record) => $record->available_stock)
                    ->badge()
                    ->alignCenter()
                    ->color(fn (InventoryItem $record) => $record->is_low ? 'danger' : 'success'),
                TextColumn::make('reorder_threshold')
                    ->label(__('naqsha.admin.inventory.threshold'))
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('reorder_qty')
                    ->label(__('naqsha.admin.inventory.reorder_qty'))
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('unit_cost')
                    ->label(__('naqsha.admin.inventory.unit_cost'))
                    ->money(config('naqsha.currency.code'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_restocked_at')
                    ->label(__('naqsha.admin.inventory.last_restocked_at'))
                    ->since()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('naqsha.admin.products.label'))
                    ->options(ProductType::options())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('product', fn (Builder $q) => $q->where('type', $data['value']))
                        : $query),
                Filter::make('low_stock')
                    ->label(__('naqsha.catalog.low_stock'))
                    ->query(fn (Builder $query) => $query->low()),
            ])
            ->recordActions([
                ActionGroup::make([
                    self::restockAction(),
                    self::damageAction(),
                    self::adjustAction(),
                    EditAction::make(),
                ]),
            ])
            ->toolbarActions([]);
    }

    protected static function canManage(): bool
    {
        return auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false;
    }

    public static function restockAction(): Action
    {
        return Action::make('restock')
            ->label(__('naqsha.admin.inventory.restock'))
            ->icon('heroicon-o-arrow-down-tray')
            ->color('success')
            ->visible(fn () => self::canManage())
            ->schema([
                TextInput::make('quantity')
                    ->label(__('naqsha.common.quantity'))
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->default(fn (InventoryItem $record) => $record->reorder_qty ?: null),
                TextInput::make('unit_cost')
                    ->label(__('naqsha.admin.inventory.unit_cost'))
                    ->numeric()
                    ->default(fn (InventoryItem $record) => $record->unit_cost),
                Textarea::make('note')->label(__('naqsha.admin.inventory.movement_note'))->rows(2),
            ])
            ->action(function (InventoryItem $record, array $data) {
                app(InventoryService::class)->restock(
                    $record->product_id,
                    (int) $data['quantity'],
                    isset($data['unit_cost']) ? (float) $data['unit_cost'] : null,
                    $data['note'] ?? null,
                );

                Notification::make()->title(__('naqsha.admin.inventory.restock'))->success()->send();
            });
    }

    public static function damageAction(): Action
    {
        return Action::make('damage')
            ->label(__('naqsha.admin.inventory.record_damage'))
            ->icon('heroicon-o-exclamation-triangle')
            ->color('danger')
            ->visible(fn () => self::canManage())
            ->schema([
                TextInput::make('quantity')
                    ->label(__('naqsha.common.quantity'))
                    ->numeric()
                    ->minValue(1)
                    ->required(),
                Textarea::make('note')->label(__('naqsha.admin.inventory.movement_note'))->rows(2)->required(),
            ])
            ->action(function (InventoryItem $record, array $data) {
                app(InventoryService::class)->recordDamage($record->product_id, (int) $data['quantity'], $data['note']);

                Notification::make()->title(__('naqsha.admin.inventory.record_damage'))->success()->send();
            });
    }

    public static function adjustAction(): Action
    {
        return Action::make('adjust')
            ->label(__('naqsha.admin.inventory.adjust'))
            ->icon('heroicon-o-adjustments-horizontal')
            ->visible(fn () => self::canManage())
            ->schema([
                TextInput::make('delta')
                    ->label(__('naqsha.common.quantity'))
                    ->numeric()
                    ->required()
                    ->helperText('+/−'),
                Textarea::make('note')->label(__('naqsha.admin.inventory.movement_note'))->rows(2)->required(),
            ])
            ->action(function (InventoryItem $record, array $data) {
                app(InventoryService::class)->adjust($record->product_id, (int) $data['delta'], $data['note']);

                Notification::make()->title(__('naqsha.admin.inventory.adjust'))->success()->send();
            });
    }
}
