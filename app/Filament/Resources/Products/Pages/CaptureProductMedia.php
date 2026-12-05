<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Services\Media\SpinGenerator;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;

/**
 * The capture studio: shoot a product with the phone that is already in the room, and let
 * the server assemble the spin. Designed to be opened on a phone, not a desktop.
 */
class CaptureProductMedia extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ProductResource::class;

    protected string $view = 'filament.pages.capture-studio';

    public function mount(int|string $record): void
    {
        abort_unless(static::canAccess(), 403);

        $this->record = $this->resolveRecord($record);
    }

    /** Same staff as the catalogue itself — a packer has no reason to reshoot products. */
    public static function canAccess(array $parameters = []): bool
    {
        return ProductResource::canAccess();
    }

    public function getTitle(): string
    {
        return __('naqsha.capture.title');
    }

    public function getSubheading(): ?string
    {
        return $this->getRecord()->name;
    }

    /** @return array<int, int> */
    public function frameCountOptions(): array
    {
        return SpinGenerator::FRAME_COUNT_OPTIONS;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('regeneratePreview')
                ->label(__('naqsha.capture.regenerate'))
                ->icon('heroicon-o-arrow-path')
                ->visible(fn () => $this->getRecord()->spinFrameCount() >= 2)
                ->action(function () {
                    app(SpinGenerator::class)->generatePreview($this->getRecord());

                    Notification::make()
                        ->title(__('naqsha.capture.regenerated'))
                        ->success()
                        ->send();
                }),
            Action::make('clearSpin')
                ->label(__('naqsha.capture.clear_spin'))
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn () => $this->getRecord()->spinFrameCount() > 0)
                ->action(function () {
                    /** @var Product $product */
                    $product = $this->getRecord();
                    $product->clearMediaCollection(SpinGenerator::COLLECTION_FRAMES);
                    $product->clearMediaCollection(SpinGenerator::COLLECTION_PREVIEW);

                    Notification::make()
                        ->title(__('naqsha.capture.spin_cleared'))
                        ->success()
                        ->send();
                }),
            Action::make('backToProduct')
                ->label(__('naqsha.capture.back_to_product'))
                ->icon('heroicon-o-pencil-square')
                ->color('gray')
                ->url(fn () => ProductResource::getUrl('edit', ['record' => $this->getRecord()])),
        ];
    }
}
