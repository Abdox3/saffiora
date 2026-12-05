<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Models\Category;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('primary_image')
                    ->label('')
                    ->collection('primary_image')
                    ->conversion('thumb')
                    ->limit(1)
                    ->circular(),
                TextColumn::make('name_ar')
                    ->label(__('naqsha.admin.categories.label'))
                    ->description(fn (Category $record) => $record->name_en)
                    ->searchable(['name_ar', 'name_en', 'slug'])
                    ->sortable(),
                TextColumn::make('slug')
                    ->label(__('naqsha.admin.categories.slug'))
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                TextColumn::make('parent.name_ar')
                    ->label(__('naqsha.admin.categories.parent'))
                    ->placeholder(__('naqsha.admin.categories.main_category'))
                    ->badge()
                    ->color(fn ($record) => $record->parent_id ? 'info' : 'gray')
                    ->sortable(),
                TextColumn::make('children_count')
                    ->label(__('naqsha.admin.categories.sub_categories'))
                    ->counts('children')
                    ->badge()
                    ->color('warning')
                    ->alignCenter(),
                TextColumn::make('products_count')
                    ->label(__('naqsha.admin.products.plural'))
                    ->counts('products')
                    ->badge()
                    ->color('success')
                    ->alignCenter(),
                IconColumn::make('is_active')
                    ->label(__('naqsha.fields.is_active'))
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label(__('naqsha.fields.sort_order'))
                    ->sortable()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('parent_id')
                    ->label(__('naqsha.admin.categories.parent'))
                    ->options(fn () => Category::whereNull('parent_id')->pluck('name_ar', 'id'))
                    ->placeholder(__('naqsha.admin.categories.all_categories')),
                TernaryFilter::make('is_active')
                    ->label(__('naqsha.fields.is_active')),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
