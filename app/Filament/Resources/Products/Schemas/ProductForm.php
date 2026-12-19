<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\FragranceConcentration;
use App\Enums\FragranceGender;
use App\Enums\ProductType;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('naqsha.admin.products.basic'))
                    ->columnSpanFull()
                    ->schema([
                        Tabs::make('content')
                            ->columnSpanFull()
                            ->tabs([
                                Tab::make('العربية')
                                    ->schema([
                                        TextInput::make('name_ar')
                                            ->label(__('naqsha.fields.name_ar'))
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(fn ($state, $set, $get) => filled($get('slug'))
                                                ? null
                                                : $set('slug', self::slugify($get('name_en') ?: $state))),
                                        Textarea::make('description_ar')
                                            ->label(__('naqsha.fields.description_ar'))
                                            ->rows(3),
                                    ]),
                                Tab::make('English')
                                    ->schema([
                                        TextInput::make('name_en')
                                            ->label(__('naqsha.fields.name_en'))
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(fn ($state, $set, $get) => filled($get('slug'))
                                                ? null
                                                : $set('slug', self::slugify($state ?: $get('name_ar')))),
                                        Textarea::make('description_en')
                                            ->label(__('naqsha.fields.description_en'))
                                            ->rows(3),
                                    ]),
                            ]),
                        Grid::make(3)->schema([
                            Select::make('type')
                                ->label(__('naqsha.fields.type'))
                                ->options(ProductType::options())
                                ->default(fn () => AppSetting::isCansEnabled() ? ProductType::Can->value : ProductType::Regular->value)
                                ->required()
                                ->live()
                                ->disabledOn('edit'),
                            TextInput::make('slug')
                                ->label(__('naqsha.fields.slug'))
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255),
                            TextInput::make('sku')
                                ->label(__('naqsha.fields.sku'))
                                ->unique(ignoreRecord: true)
                                ->maxLength(255),
                        ]),
                        Select::make('categories')
                            ->label(__('naqsha.admin.categories.plural'))
                            ->helperText(__('naqsha.admin.categories.select_help'))
                            ->relationship('categories', 'name_ar')
                            ->getOptionLabelFromRecordUsing(fn (Category $record) => $record->hierarchicalName('ar'))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                        Select::make('tags')
                            ->label(__('naqsha.admin.products.tags'))
                            ->helperText(__('naqsha.admin.products.tags_help'))
                            ->relationship('tags', 'name_ar')
                            ->multiple()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name_ar')->label(__('naqsha.admin.products.tag_name_ar'))->required(),
                                TextInput::make('name_en')->label(__('naqsha.admin.products.tag_name_en')),
                                Select::make('color')->label(__('naqsha.admin.products.tag_color'))->options([
                                    'amber' => 'عنبري (Amber / Orange)',
                                    'emerald' => 'زمردي (Emerald / Green)',
                                    'blue' => 'أزرق (Blue)',
                                    'purple' => 'بنفسجي (Purple)',
                                    'rose' => 'وردي (Rose / Red)',
                                    'slate' => 'رمادي (Slate / Gray)',
                                ])->default('amber')->required(),
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make(__('naqsha.admin.products.long_description_section'))
                    ->description(__('naqsha.admin.products.long_description_help'))
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        Tabs::make('long_description_tabs')
                            ->columnSpanFull()
                            ->tabs([
                                Tab::make('العربية')
                                    ->schema([
                                        Textarea::make('long_description_ar')
                                            ->label(__('naqsha.admin.products.long_description_ar'))
                                            ->rows(12)
                                            ->extraInputAttributes(['class' => 'font-mono text-xs', 'dir' => 'ltr'])
                                            ->placeholder("<style>\n  .saffiora-story { padding: 1.5rem; border-radius: 1rem; }\n</style>\n<div class=\"saffiora-story\">\n  <h3>قصة العطر</h3>\n  <p>اكتب الوصف التفصيلي هنا مع صور أو فيديوهات...</p>\n</div>"),
                                    ]),
                                Tab::make('English')
                                    ->schema([
                                        Textarea::make('long_description_en')
                                            ->label(__('naqsha.admin.products.long_description_en'))
                                            ->rows(12)
                                            ->extraInputAttributes(['class' => 'font-mono text-xs', 'dir' => 'ltr'])
                                            ->placeholder("<style>\n  .saffiora-story { padding: 1.5rem; border-radius: 1rem; }\n</style>\n<div class=\"saffiora-story\">\n  <h3>The Scent Story</h3>\n  <p>Write rich product details here with images or videos...</p>\n</div>"),
                                    ]),
                            ]),
                        SpatieMediaLibraryFileUpload::make('description_media')
                            ->label(__('naqsha.admin.products.description_media'))
                            ->helperText(__('naqsha.admin.products.description_media_help'))
                            ->collection('description_media')
                            ->disk(config('filesystems.media_disk', 'public'))
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                                'video/mp4',
                                'video/webm',
                                'video/quicktime',
                            ])
                            ->rules([
                                'mimes:jpg,jpeg,png,webp,mp4,webm,mov',
                                'mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime',
                                'extensions:jpg,jpeg,png,webp,mp4,webm,mov',
                            ])
                            ->maxSize(51200)
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->openable()
                            ->downloadable()
                            ->columnSpanFull(),
                    ]),

                Section::make(__('naqsha.fragrance.admin.section'))
                    ->description(__('naqsha.fragrance.admin.section_help'))
                    ->columnSpanFull()
                    ->visible(fn ($get) => $get('type') === ProductType::Regular->value)
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('brand')
                                ->label(__('naqsha.fragrance.brand'))
                                ->maxLength(120)
                                ->datalist(fn () => Product::query()->whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand')->all()),
                            Select::make('gender')
                                ->label(__('naqsha.fragrance.gender_label'))
                                ->options(FragranceGender::options()),
                            Select::make('concentration')
                                ->label(__('naqsha.fragrance.concentration_label'))
                                ->options(FragranceConcentration::options()),
                        ]),
                        Grid::make(2)->schema(collect(['top', 'heart', 'base'])->flatMap(fn (string $layer) => [
                            TextInput::make("notes.{$layer}.ar")
                                ->label(__("naqsha.fragrance.notes.{$layer}").' (العربية)')
                                ->placeholder(__('naqsha.fragrance.admin.notes_placeholder_ar'))
                                ->maxLength(255),
                            TextInput::make("notes.{$layer}.en")
                                ->label(__("naqsha.fragrance.notes.{$layer}").' (English)')
                                ->placeholder('Bergamot, Rose, Amber')
                                ->maxLength(255),
                        ])->all()),
                    ]),

                Section::make(__('naqsha.admin.products.media'))
                    ->columnSpanFull()
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('primary_image')
                            ->label(__('naqsha.admin.products.primary_image'))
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
                            ->conversion('medium')
                            ->columnSpanFull(),
                        SpatieMediaLibraryFileUpload::make('gallery')
                            ->label(__('naqsha.admin.products.gallery'))
                            ->collection('gallery')
                            ->disk(config('filesystems.media_disk', 'public'))
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->rules([
                                'mimes:jpg,jpeg,png,webp',
                                'mimetypes:image/jpeg,image/png,image/webp',
                                'extensions:jpg,jpeg,png,webp',
                            ])
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->openable()
                            ->downloadable()
                            ->conversion('medium')
                            ->columnSpanFull(),
                        SpatieMediaLibraryFileUpload::make('frames_360')
                            ->label(__('naqsha.admin.products.frames_360'))
                            ->helperText(__('naqsha.admin.products.frames_360_help'))
                            ->collection('frames_360')
                            ->disk(config('filesystems.media_disk', 'public'))
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->rules([
                                'mimes:jpg,jpeg,png,webp',
                                'mimetypes:image/jpeg,image/png,image/webp',
                                'extensions:jpg,jpeg,png,webp',
                            ])
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->openable()
                            ->conversion('thumb')
                            ->columnSpanFull(),
                    ]),

                Section::make(__('naqsha.admin.products.pricing'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(5)->schema([
                            TextInput::make('price')
                                ->label(__('naqsha.fields.price'))
                                ->numeric()
                                ->minValue(0)
                                ->required()
                                ->suffix(config('naqsha.currency.code')),
                            TextInput::make('cost_price')
                                ->label(__('naqsha.fields.cost_price'))
                                ->helperText(__('naqsha.admin.products.cost_price_help'))
                                ->numeric()
                                ->minValue(0)
                                ->default(0)
                                ->suffix(config('naqsha.currency.code')),
                            TextInput::make('stock_quantity')
                                ->label(__('naqsha.admin.products.stock_quantity'))
                                ->helperText(fn ($get) => $get('is_unlimited_stock') ? __('naqsha.admin.products.unlimited_stock_help') : null)
                                ->numeric()
                                ->minValue(0)
                                ->default(0)
                                ->disabled(fn ($get) => (bool) $get('is_unlimited_stock'))
                                ->dehydrated(false)
                                ->afterStateHydrated(function (TextInput $component, ?Product $record) {
                                    if ($record) {
                                        $component->state($record->inventory?->current_stock ?? 0);
                                    }
                                }),
                            TextInput::make('min_order_qty')
                                ->label(__('naqsha.fields.min_order_qty'))
                                ->numeric()
                                ->minValue(1)
                                ->placeholder('1'),
                            TextInput::make('sort_order')
                                ->label(__('naqsha.fields.sort_order'))
                                ->numeric()
                                ->default(0),
                        ]),
                        Grid::make(4)->schema([
                            Toggle::make('is_active')
                                ->label(__('naqsha.fields.is_active'))
                                ->default(true)
                                ->inline(false),
                            Toggle::make('is_unlimited_stock')
                                ->label(__('naqsha.admin.products.is_unlimited_stock'))
                                ->helperText(__('naqsha.admin.products.unlimited_stock_help'))
                                ->default(false)
                                ->live()
                                ->inline(false),
                            Toggle::make('show_stock_left')
                                ->label(__('naqsha.admin.products.show_stock_left'))
                                ->helperText(__('naqsha.admin.products.show_stock_left_help'))
                                ->default(true)
                                ->live()
                                ->inline(false),
                            TextInput::make('low_stock_threshold')
                                ->label(__('naqsha.admin.products.low_stock_threshold'))
                                ->helperText(__('naqsha.admin.products.low_stock_threshold_help', [
                                    'default' => AppSetting::lowStockFireThreshold(),
                                ]))
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->placeholder((string) AppSetting::lowStockFireThreshold())
                                ->visible(fn ($get): bool => (bool) $get('show_stock_left') && ! (bool) $get('is_unlimited_stock')),
                        ]),
                    ]),

                Section::make(__('naqsha.admin.products.specifications'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(4)->schema([
                            TextInput::make('length')
                                ->label(__('naqsha.admin.products.length'))
                                ->numeric()
                                ->minValue(0),
                            TextInput::make('width')
                                ->label(__('naqsha.admin.products.width'))
                                ->numeric()
                                ->minValue(0),
                            TextInput::make('height')
                                ->label(__('naqsha.admin.products.height'))
                                ->numeric()
                                ->minValue(0),
                            TextInput::make('weight')
                                ->label(__('naqsha.admin.products.weight'))
                                ->numeric()
                                ->minValue(0),
                        ]),
                    ]),

                Section::make(__('naqsha.admin.products.options_and_variants'))
                    ->columnSpanFull()
                    ->description(__('naqsha.admin.products.options_help'))
                    ->schema([
                        Repeater::make('options')
                            ->columnSpanFull()
                            ->label(__('naqsha.admin.products.options_and_variants'))
                            ->schema([
                                Grid::make(2)->schema([
                                    TextInput::make('name_ar')
                                        ->label(__('naqsha.admin.products.option_name_ar'))
                                        ->required()
                                        ->placeholder('اللون / المقاس'),
                                    TextInput::make('name_en')
                                        ->label(__('naqsha.admin.products.option_name_en'))
                                        ->placeholder('Color / Size'),
                                ]),
                                Repeater::make('values')
                                    ->label(__('naqsha.admin.products.option_values'))
                                    ->schema([
                                        Grid::make(4)->schema([
                                            TextInput::make('value_ar')
                                                ->label(__('naqsha.admin.products.value_ar'))
                                                ->required()
                                                ->placeholder('50 مل / 100 مل'),
                                            TextInput::make('value_en')
                                                ->label(__('naqsha.admin.products.value_en'))
                                                ->placeholder('50ml / 100ml'),
                                            TextInput::make('price_delta')
                                                ->label(__('naqsha.admin.products.price_delta'))
                                                ->numeric()
                                                ->default(0)
                                                ->suffix(config('naqsha.currency.code')),
                                            TextInput::make('cost_delta')
                                                ->label(__('naqsha.admin.products.cost_delta'))
                                                ->numeric()
                                                ->default(0)
                                                ->suffix(config('naqsha.currency.code')),
                                        ]),
                                    ])
                                    ->defaultItems(1)
                                    ->collapsible()
                                    ->itemLabel(function (array $state): ?string {
                                        $label = $state['value_ar'] ?? $state['value_en'] ?? null;
                                        if (! $label) {
                                            return null;
                                        }

                                        $parts = [$label];
                                        if ((float) ($state['price_delta'] ?? 0) != 0) {
                                            $parts[] = '+'.number_format((float) $state['price_delta'], 0).' '.__('naqsha.fields.price');
                                        }
                                        if ((float) ($state['cost_delta'] ?? 0) != 0) {
                                            $parts[] = '+'.number_format((float) $state['cost_delta'], 0).' '.__('naqsha.fields.cost_price');
                                        }

                                        return implode(' · ', $parts);
                                    })
                                    ->columnSpanFull(),
                            ])
                            ->defaultItems(0)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['name_ar'] ?? null),
                    ]),

                Section::make(__('naqsha.admin.products.can_spec'))
                    ->columnSpanFull()
                    ->relationship('canSpec')
                    ->visible(fn ($get) => $get('type') === ProductType::Can->value)
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('max_hospitality_items')
                                ->label(__('naqsha.fields.max_hospitality_items'))
                                ->numeric()
                                ->minValue(1)
                                ->default(4)
                                ->required(),
                            TextInput::make('material_ar')
                                ->label(__('naqsha.fields.material_ar'))
                                ->maxLength(255),
                            TextInput::make('material_en')
                                ->label(__('naqsha.fields.material_en'))
                                ->maxLength(255),
                        ]),
                        Grid::make(2)->schema([
                            TextInput::make('dimensions')
                                ->label(__('naqsha.fields.dimensions'))
                                ->maxLength(255),
                            Textarea::make('notes')
                                ->label(__('naqsha.fields.notes'))
                                ->rows(2),
                        ]),
                    ]),

                Section::make(__('naqsha.admin.products.custom_fields'))
                    ->columnSpanFull()
                    ->description(__('naqsha.admin.products.custom_fields_help'))
                    ->schema([
                        Repeater::make('custom_fields')
                            ->columnSpanFull()
                            ->label(__('naqsha.admin.products.custom_fields'))
                            ->schema([
                                Select::make('preset_field')
                                    ->label(__('naqsha.admin.products.select_preset'))
                                    ->placeholder(__('naqsha.admin.products.select_preset_placeholder'))
                                    ->options(function () {
                                        $templates = ProductForm::getAvailableCustomFieldTemplates();

                                        return collect($templates)->mapWithKeys(fn ($t, $k) => [
                                            $k => ($t['label_ar'] ?: $k).' ('.$k.')',
                                        ])->all();
                                    })
                                    ->live()
                                    ->afterStateUpdated(function ($state, $set) {
                                        if (! $state) {
                                            return;
                                        }
                                        $templates = ProductForm::getAvailableCustomFieldTemplates();
                                        if (isset($templates[$state])) {
                                            $t = $templates[$state];
                                            $set('key', $t['key']);
                                            $set('label_ar', $t['label_ar']);
                                            $set('label_en', $t['label_en'] ?? '');
                                            $set('type', $t['type'] ?? 'text');
                                            $set('placeholder_ar', $t['placeholder_ar'] ?? '');
                                            $set('placeholder_en', $t['placeholder_en'] ?? '');
                                            $set('required', (bool) ($t['required'] ?? false));
                                        }
                                    })
                                    ->columnSpanFull(),
                                Grid::make(3)->schema([
                                    TextInput::make('key')
                                        ->label(__('naqsha.admin.products.field_key'))
                                        ->required()
                                        ->placeholder('custom_name'),
                                    TextInput::make('label_ar')
                                        ->label(__('naqsha.admin.products.field_label_ar'))
                                        ->required()
                                        ->placeholder('الاسم المخصص'),
                                    TextInput::make('label_en')
                                        ->label(__('naqsha.admin.products.field_label_en'))
                                        ->placeholder('Custom Name'),
                                ]),
                                Grid::make(3)->schema([
                                    Select::make('type')
                                        ->label(__('naqsha.admin.products.field_type'))
                                        ->options([
                                            'text' => 'نص قصير (Text)',
                                            'textarea' => 'نص طويل (Textarea)',
                                            'number' => 'رقم (Number)',
                                        ])
                                        ->default('text')
                                        ->required(),
                                    TextInput::make('placeholder_ar')
                                        ->label(__('naqsha.admin.products.field_placeholder_ar')),
                                    Toggle::make('required')
                                        ->label(__('naqsha.admin.products.field_required'))
                                        ->default(true)
                                        ->inline(false),
                                ]),
                            ])
                            ->defaultItems(0)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['label_ar'] ?? $state['key'] ?? null),
                    ]),
            ]);
    }

    /**
     * Get all unique custom fields defined across all products in the store.
     *
     * @return array<string, array{key: string, label_ar: string, label_en: string, type: string, placeholder_ar: string, placeholder_en: string, required: bool}>
     */
    public static function getAvailableCustomFieldTemplates(): array
    {
        $fields = [];
        $allProductFields = Product::query()
            ->whereNotNull('custom_fields')
            ->pluck('custom_fields');

        foreach ($allProductFields as $productCustomFields) {
            if (! is_array($productCustomFields)) {
                continue;
            }
            foreach ($productCustomFields as $field) {
                if (! empty($field['key']) && ! isset($fields[$field['key']])) {
                    $fields[$field['key']] = [
                        'key' => (string) $field['key'],
                        'label_ar' => (string) ($field['label_ar'] ?? $field['key']),
                        'label_en' => (string) ($field['label_en'] ?? ''),
                        'type' => (string) ($field['type'] ?? 'text'),
                        'placeholder_ar' => (string) ($field['placeholder_ar'] ?? ''),
                        'placeholder_en' => (string) ($field['placeholder_en'] ?? ''),
                        'required' => (bool) ($field['required'] ?? false),
                    ];
                }
            }
        }

        return $fields;
    }

    protected static function slugify(?string $value): string
    {
        $slug = Str::slug((string) $value);

        // Arabic names transliterate to an empty slug, so keep the Arabic characters instead.
        if ($slug === '') {
            $slug = Str::slug((string) $value, '-', null);
        }

        return $slug !== '' ? $slug : 'product-'.Str::lower(Str::random(6));
    }

    public static function maxItemsFor(?Product $product): int
    {
        return $product?->maxHospitalityItems() ?? 0;
    }
}
