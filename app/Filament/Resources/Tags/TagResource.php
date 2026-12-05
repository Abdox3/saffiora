<?php

namespace App\Filament\Resources\Tags;

use App\Filament\Resources\Tags\Pages\CreateTag;
use App\Filament\Resources\Tags\Pages\EditTag;
use App\Filament\Resources\Tags\Pages\ListTags;
use App\Models\Tag;
use App\Support\Roles;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TagResource extends Resource
{
    protected static ?string $model = Tag::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('naqsha.admin.groups.catalog');
    }

    public static function getModelLabel(): string
    {
        return __('naqsha.admin.products.tags');
    }

    public static function getPluralModelLabel(): string
    {
        return __('naqsha.admin.products.tags');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('naqsha.admin.products.tags'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('name_ar')
                                ->label(__('naqsha.admin.products.tag_name_ar'))
                                ->required()
                                ->placeholder('تجهيز ٧-٨ أيام'),
                            TextInput::make('name_en')
                                ->label(__('naqsha.admin.products.tag_name_en'))
                                ->placeholder('7-8 days preparation'),
                            Select::make('color')
                                ->label(__('naqsha.admin.products.tag_color'))
                                ->options([
                                    'amber' => 'عنبري (Amber / Orange)',
                                    'emerald' => 'زمردي (Emerald / Green)',
                                    'blue' => 'أزرق (Blue)',
                                    'purple' => 'بنفسجي (Purple)',
                                    'rose' => 'وردي (Rose / Red)',
                                    'slate' => 'رمادي (Slate / Gray)',
                                ])
                                ->default('amber')
                                ->required(),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_ar')
                    ->label(__('naqsha.admin.products.tag_name_ar'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name_en')
                    ->label(__('naqsha.admin.products.tag_name_en'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('color')
                    ->label(__('naqsha.admin.products.tag_color'))
                    ->badge(),
                TextColumn::make('products_count')
                    ->label(__('naqsha.admin.products.plural'))
                    ->counts('products'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTags::route('/'),
            'create' => CreateTag::route('/create'),
            'edit' => EditTag::route('/{record}/edit'),
        ];
    }
}
