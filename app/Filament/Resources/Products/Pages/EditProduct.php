<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Services\Inventory\InventoryService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('capture')
                ->label(__('naqsha.capture.open'))
                ->icon('heroicon-o-camera')
                ->url(fn () => ProductResource::getUrl('capture', ['record' => $this->getRecord()])),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $state = $this->form->getRawState();
        $item = app(InventoryService::class)->for($this->getRecord());
        $dirty = false;

        if (isset($state['stock_quantity']) && is_numeric($state['stock_quantity'])) {
            $newQty = max(0, (int) $state['stock_quantity']);
            if ($item->current_stock !== $newQty) {
                $item->current_stock = $newQty;
                $dirty = true;
            }
        }

        $newCost = max(0, round((float) ($this->getRecord()->cost_price ?? 0), 2));
        if (round((float) $item->unit_cost, 2) !== $newCost) {
            $item->unit_cost = $newCost;
            $dirty = true;
        }

        if ($dirty) {
            $item->save();
        }
    }
}
