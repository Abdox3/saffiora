<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Services\Inventory\InventoryService;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterCreate(): void
    {
        // Every product gets an inventory row up front so stock actions have somewhere to land.
        $item = app(InventoryService::class)->for($this->record);

        $state = $this->form->getRawState();
        if (isset($state['stock_quantity']) && is_numeric($state['stock_quantity'])) {
            $item->current_stock = max(0, (int) $state['stock_quantity']);
        }

        $item->unit_cost = max(0, round((float) ($this->record->cost_price ?? 0), 2));
        $item->save();
    }
}
