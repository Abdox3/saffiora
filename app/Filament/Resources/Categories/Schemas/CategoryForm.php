<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('naqsha.admin.categories.basic'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name_ar')
                                ->label(__('naqsha.admin.categories.name_ar'))
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, callable $set, $get) {
                                    if (empty($get('slug')) && ! empty($state)) {
                                        $set('slug', Str::slug($state));
                                    }
                                })
                                ->maxLength(255),
                            TextInput::make('name_en')
                                ->label(__('naqsha.admin.categories.name_en'))
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, callable $set, $get) {
                                    if (empty($get('slug')) && ! empty($state)) {
                                        $set('slug', Str::slug($state));
                                    }
                                })
                                ->maxLength(255),
                        ]),
                        Grid::make(2)->schema([
                            TextInput::make('slug')
                                ->label(__('naqsha.admin.categories.slug'))
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255),
                            Select::make('parent_id')
                                ->label(__('naqsha.admin.categories.parent'))
                                ->placeholder(__('naqsha.admin.categories.parent_placeholder'))
                                ->options(function (?Category $record) {
                                    $query = Category::query();
                                    if ($record) {
                                        $query->whereNotIn('id', $record->allDescendantIds());
                                    }

                                    return $query->orderBy('sort_order')
                                        ->get()
                                        ->mapWithKeys(fn (Category $c) => [
                                            $c->id => $c->hierarchicalName('ar'),
                                        ]);
                                })
                                ->searchable()
                                ->nullable(),
                        ]),
                        Grid::make(2)->schema([
                            Toggle::make('is_active')
                                ->label(__('naqsha.fields.is_active'))
                                ->default(true)
                                ->inline(false),
                            TextInput::make('sort_order')
                                ->label(__('naqsha.fields.sort_order'))
                                ->numeric()
                                ->default(0),
                        ]),
                        Grid::make(2)->schema([
                            Textarea::make('description_ar')
                                ->label(__('naqsha.admin.categories.description_ar'))
                                ->rows(3),
                            Textarea::make('description_en')
                                ->label(__('naqsha.admin.categories.description_en'))
                                ->rows(3),
                        ]),
                    ]),

                Section::make(__('naqsha.admin.categories.image'))
                    ->columnSpanFull()
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('primary_image')
                            ->label(__('naqsha.admin.categories.image'))
                            ->collection('primary_image')
                            ->disk(config('filesystems.media_disk', 'public'))
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->rules([
                                'mimes:jpg,jpeg,png,webp',
                                'mimetypes:image/jpeg,image/png,image/webp',
                                'extensions:jpg,jpeg,png,webp',
                            ])
                            ->openable()
                            ->downloadable()
                            ->conversion('thumb')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
