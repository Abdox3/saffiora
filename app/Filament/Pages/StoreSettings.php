<?php

namespace App\Filament\Pages;

use App\Models\AppSetting;
use App\Support\Roles;
use App\Support\ShamCash;
use App\Support\StoreDetails;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class StoreSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.pages.store-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 10;

    public ?array $data = [];

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('naqsha.admin.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('naqsha.admin.settings.title');
    }

    public function getTitle(): string
    {
        return __('naqsha.admin.settings.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Roles::ADMIN) ?? false;
    }

    public function mount(): void
    {
        $address = StoreDetails::stored(StoreDetails::ADDRESS_KEY);
        $hours = StoreDetails::stored(StoreDetails::HOURS_KEY);

        $this->form->fill([
            'sham_cash_enabled' => AppSetting::isShamCashEnabled(),
            'sham_cash_account' => AppSetting::get(ShamCash::ACCOUNT_KEY),
            'sham_cash_account_name' => AppSetting::get(ShamCash::ACCOUNT_NAME_KEY),
            'sham_cash_qr' => AppSetting::get(ShamCash::QR_KEY),
            'store_address_ar' => $address['ar'],
            'store_address_en' => $address['en'],
            'store_hours_ar' => $hours['ar'],
            'store_hours_en' => $hours['en'],
            'show_stock_left' => AppSetting::isStockLeftVisible(),
            'low_stock_fire_threshold' => AppSetting::lowStockFireThreshold(),
            'cans_enabled' => AppSetting::isCansEnabled(),
            'can_items_enabled' => AppSetting::isCanItemsEnabled(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('naqsha.admin.settings.sham_cash'))
                    ->description(__('naqsha.admin.settings.sham_cash_help'))
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('sham_cash_enabled')
                            ->label(__('naqsha.admin.settings.sham_cash_enabled'))
                            ->helperText(__('naqsha.admin.settings.sham_cash_enabled_help'))
                            ->default(false)
                            ->live(),
                        Grid::make(2)->schema([
                            TextInput::make('sham_cash_account')
                                ->label(__('naqsha.admin.settings.sham_cash_account'))
                                ->helperText(__('naqsha.admin.settings.sham_cash_account_help'))
                                ->required(fn ($get): bool => (bool) $get('sham_cash_enabled')
                                    && blank($get('sham_cash_qr'))
                                    && blank(config('naqsha.checkout.sham_cash_account')))
                                ->maxLength(120)
                                ->extraInputAttributes(['dir' => 'ltr']),
                            TextInput::make('sham_cash_account_name')
                                ->label(__('naqsha.admin.settings.sham_cash_account_name'))
                                ->maxLength(120),
                        ]),
                        FileUpload::make('sham_cash_qr')
                            ->label(__('naqsha.admin.settings.sham_cash_qr'))
                            ->helperText(__('naqsha.admin.settings.sham_cash_qr_help'))
                            ->image()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->rules([
                                'mimes:png,jpg,jpeg,webp',
                                'mimetypes:image/png,image/jpeg,image/webp',
                                'extensions:png,jpg,jpeg,webp',
                            ])
                            ->maxSize(2048)
                            ->disk(config('filesystems.media_disk', 'public'))
                            ->directory('payments')
                            ->visibility('public')
                            ->imagePreviewHeight('200'),
                    ]),
                Section::make(__('naqsha.admin.settings.store_details'))
                    ->description(__('naqsha.admin.settings.store_details_help'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('store_address_ar')
                                ->label(__('naqsha.admin.settings.store_address_ar'))
                                ->required()
                                ->maxLength(255),
                            TextInput::make('store_address_en')
                                ->label(__('naqsha.admin.settings.store_address_en'))
                                ->required()
                                ->maxLength(255),
                            TextInput::make('store_hours_ar')
                                ->label(__('naqsha.admin.settings.store_hours_ar'))
                                ->required()
                                ->maxLength(255),
                            TextInput::make('store_hours_en')
                                ->label(__('naqsha.admin.settings.store_hours_en'))
                                ->required()
                                ->maxLength(255),
                        ]),
                    ]),
                Section::make(__('naqsha.admin.settings.stock_display'))
                    ->description(__('naqsha.admin.settings.stock_display_help'))
                    ->columnSpanFull()
                    ->schema([
                        Grid::make(2)->schema([
                            Toggle::make('show_stock_left')
                                ->label(__('naqsha.admin.settings.show_stock_left'))
                                ->helperText(__('naqsha.admin.settings.show_stock_left_help'))
                                ->default(true)
                                ->live()
                                ->inline(false),
                            TextInput::make('low_stock_fire_threshold')
                                ->label(__('naqsha.admin.settings.low_stock_fire_threshold'))
                                ->helperText(__('naqsha.admin.settings.low_stock_fire_threshold_help'))
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->default(100)
                                ->required()
                                ->visible(fn ($get): bool => (bool) $get('show_stock_left')),
                        ]),
                    ]),
                Section::make(__('naqsha.admin.settings.cans_section'))
                    ->columnSpanFull()
                    ->collapsed()
                    ->schema([
                        Toggle::make('cans_enabled')
                            ->label(__('naqsha.admin.settings.cans_enabled'))
                            ->helperText(__('naqsha.admin.settings.cans_enabled_help'))
                            ->default(false)
                            ->live(),
                        Toggle::make('can_items_enabled')
                            ->label(__('naqsha.admin.settings.can_items_enabled'))
                            ->helperText(__('naqsha.admin.settings.can_items_enabled_help'))
                            ->default(true)
                            ->visible(fn ($get) => (bool) $get('cans_enabled')),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        AppSetting::set(ShamCash::ENABLED_KEY, (bool) ($state['sham_cash_enabled'] ?? false));
        AppSetting::set(ShamCash::ACCOUNT_KEY, trim((string) ($state['sham_cash_account'] ?? '')) ?: null);
        AppSetting::set(ShamCash::ACCOUNT_NAME_KEY, trim((string) ($state['sham_cash_account_name'] ?? '')) ?: null);
        AppSetting::set(ShamCash::QR_KEY, $state['sham_cash_qr'] ?: null);
        AppSetting::set(StoreDetails::ADDRESS_KEY, ['ar' => $state['store_address_ar'], 'en' => $state['store_address_en']]);
        AppSetting::set(StoreDetails::HOURS_KEY, ['ar' => $state['store_hours_ar'], 'en' => $state['store_hours_en']]);
        AppSetting::set('show_stock_left', (bool) ($state['show_stock_left'] ?? true));
        AppSetting::set('low_stock_fire_threshold', max(1, (int) ($state['low_stock_fire_threshold'] ?? 100)));
        AppSetting::set('cans_enabled', (bool) ($state['cans_enabled'] ?? false));
        AppSetting::set('can_items_enabled', (bool) ($state['can_items_enabled'] ?? true));

        Notification::make()
            ->title(__('naqsha.admin.settings.save_success'))
            ->success()
            ->send();
    }
}
