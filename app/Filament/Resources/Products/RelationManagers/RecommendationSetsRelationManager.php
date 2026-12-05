<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\Product;
use App\Models\RecommendationSet;
use App\Services\Catalog\SetAvailability;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Can → Recommendation sets → items. Staff name as many curated sets per can as they want,
 * reorder them, and pull one from rotation with the toggle instead of deleting it.
 */
class RecommendationSetsRelationManager extends RelationManager
{
    protected static string $relationship = 'recommendationSets';

    protected static ?string $modelLabel = null;

    public static function getModelLabel(): string
    {
        return __('naqsha.admin.recommendation_sets.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('naqsha.admin.recommendation_sets.plural');
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('naqsha.admin.recommendation_sets.plural');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Product && $ownerRecord->isCan();
    }

    public function form(Schema $schema): Schema
    {
        $capacity = $this->getOwnerRecord()->maxHospitalityItems();

        return $schema
            ->components([
                Grid::make(2)->schema([
                    TextInput::make('name_ar')
                        ->label(__('naqsha.admin.recommendation_sets.name_ar'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('name_en')
                        ->label(__('naqsha.admin.recommendation_sets.name_en'))
                        ->maxLength(255),
                ]),
                Grid::make(2)->schema([
                    Textarea::make('description_ar')
                        ->label(__('naqsha.fields.description_ar'))
                        ->rows(2),
                    Textarea::make('description_en')
                        ->label(__('naqsha.fields.description_en'))
                        ->rows(2),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('discount_percent')
                        ->label(__('naqsha.admin.recommendation_sets.discount'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(0),
                    TextInput::make('sort_order')
                        ->label(__('naqsha.fields.sort_order'))
                        ->numeric()
                        ->default(0),
                    Toggle::make('is_active')
                        ->label(__('naqsha.fields.is_active'))
                        ->default(true)
                        ->inline(false),
                ]),
                Repeater::make('items')
                    ->label(__('naqsha.admin.recommendation_sets.items'))
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->reorderable()
                    ->collapsible()
                    ->addActionLabel(__('naqsha.common.add'))
                    ->helperText(__('naqsha.admin.recommendation_sets.capacity_ok', [
                        'count' => '…',
                        'max' => $capacity,
                    ]))
                    ->schema([
                        Grid::make(4)->schema([
                            Select::make('hospitality_item_product_id')
                                ->label(__('naqsha.product_type.hospitality_item'))
                                ->options(fn () => Product::query()
                                    ->hospitalityItems()
                                    ->active()
                                    ->with('media')
                                    ->orderBy('sort_order')
                                    ->get()
                                    ->mapWithKeys(fn (Product $item) => [$item->id => self::optionLabel($item)])
                                    ->all())
                                // The label carries a thumbnail, so an item is picked by sight.
                                ->allowHtml()
                                ->searchable()
                                ->required()
                                ->distinct()
                                ->live()
                                ->columnSpan(3),
                            TextInput::make('quantity')
                                ->label(__('naqsha.common.quantity'))
                                ->numeric()
                                // A set that stocks an item below its own minimum could never
                                // be ordered, so the minimum is enforced where sets are built.
                                ->minValue(fn (Get $get) => Product::find($get('hospitality_item_product_id'))?->minOrderQty() ?? 1)
                                ->default(fn (Get $get) => Product::find($get('hospitality_item_product_id'))?->minOrderQty() ?? 1)
                                ->helperText(fn (Get $get) => ($min = Product::find($get('hospitality_item_product_id'))?->minOrderQty() ?? 1) > 1
                                    ? __('naqsha.catalog.min_order', ['count' => $min])
                                    : null)
                                ->required(),
                        ]),
                    ])
                    // A set may leave room in the can, but it can never overflow it.
                    ->maxItems($capacity ?: 1)
                    ->columnSpanFull(),
            ]);
    }

    /** An option label with the item's picture beside its name. */
    protected static function optionLabel(Product $item): string
    {
        $media = $item->getFirstMedia('gallery');
        $url = $media?->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media?->getUrl();
        $name = e($item->name_ar);

        $thumbnail = $url
            ? '<img src="'.e($url).'" alt="" class="h-8 w-8 rounded object-cover">'
            : '<span class="grid h-8 w-8 place-items-center rounded bg-gray-100 text-xs text-gray-500">'
                .e(mb_substr($item->name_ar, 0, 1)).'</span>';

        return '<span class="flex items-center gap-2">'.$thumbnail.'<span>'.$name.'</span></span>';
    }

    public function table(Table $table): Table
    {
        $capacity = $this->getOwnerRecord()->maxHospitalityItems();

        return $table
            ->recordTitleAttribute('name_ar')
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name_ar')
                    ->label(__('naqsha.admin.recommendation_sets.label'))
                    ->description(fn (RecommendationSet $record) => $record->name_en)
                    ->searchable(),
                ViewColumn::make('items')
                    ->label(__('naqsha.admin.recommendation_sets.items'))
                    ->view('filament.tables.set-items'),
                TextColumn::make('items_count')
                    ->label(__('naqsha.admin.recommendation_sets.capacity_ok', ['count' => '', 'max' => $capacity]))
                    ->counts('items')
                    ->badge()
                    ->formatStateUsing(fn ($state) => __('naqsha.admin.recommendation_sets.capacity_ok', [
                        'count' => $state,
                        'max' => $capacity,
                    ]))
                    ->color(fn (RecommendationSet $record) => $record->items()->sum('quantity') > $capacity ? 'danger' : 'success'),
                TextColumn::make('discount_percent')
                    ->label(__('naqsha.admin.recommendation_sets.discount'))
                    ->suffix('%')
                    ->alignCenter(),
                IconColumn::make('availability')
                    ->label(__('naqsha.catalog.in_stock'))
                    ->boolean()
                    ->state(fn (RecommendationSet $record) => app(SetAvailability::class)->isAvailable($record))
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-exclamation-triangle')
                    ->tooltip(fn (RecommendationSet $record) => app(SetAvailability::class)->isAvailable($record)
                        ? null
                        : __('naqsha.builder.set_unavailable')),
                IconColumn::make('is_active')
                    ->label(__('naqsha.fields.is_active'))
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
