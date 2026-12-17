<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Models\Review;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('naqsha.admin.groups.catalog');
    }

    public static function getModelLabel(): string
    {
        return __('naqsha.reviews.title');
    }

    public static function getPluralModelLabel(): string
    {
        return __('naqsha.reviews.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('naqsha.reviews.title'))
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('customer_name')
                            ->label(__('naqsha.admin.orders.customer'))
                            ->disabled(),
                        TextInput::make('rating')
                            ->label(__('naqsha.reviews.rating'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(5)
                            ->required(),
                        Toggle::make('is_approved')
                            ->label(__('naqsha.fields.is_approved'))
                            ->default(true),
                        Textarea::make('comment')
                            ->label(__('naqsha.reviews.comment'))
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product.name_ar')
                    ->label(__('naqsha.catalog.products_title'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('order.order_number')
                    ->label(__('naqsha.admin.orders.number'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label(__('naqsha.admin.orders.customer'))
                    ->searchable(),
                TextColumn::make('rating')
                    ->label(__('naqsha.reviews.stars'))
                    ->formatStateUsing(fn (int $state) => str_repeat('★', $state).str_repeat('☆', 5 - $state)." ({$state})")
                    ->color('warning')
                    ->sortable(),
                TextColumn::make('comment')
                    ->label(__('naqsha.reviews.comment'))
                    ->limit(50)
                    ->placeholder('—'),
                IconColumn::make('is_approved')
                    ->label(__('naqsha.fields.is_approved'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('naqsha.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReviews::route('/'),
        ];
    }
}
