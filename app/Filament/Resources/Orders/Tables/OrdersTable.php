<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Orders\OrderWorkflowService;
use App\Support\Locale;
use App\Support\Roles;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['items', 'deliveryDriver']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label(__('naqsha.admin.orders.number'))
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('customer_name')
                    ->label(__('naqsha.admin.orders.customer'))
                    ->description(fn (Order $record) => $record->customer_phone)
                    ->searchable(['customer_name', 'customer_phone']),
                TextColumn::make('fulfillment_type')
                    ->label(__('naqsha.fulfillment.type'))
                    ->badge()
                    ->formatStateUsing(fn (FulfillmentType $state) => $state->label())
                    ->color(fn (FulfillmentType $state) => $state === FulfillmentType::Pickup ? 'warning' : 'info'),
                TextColumn::make('deliveryZone.area_name_ar')
                    ->label(__('naqsha.checkout.zone'))
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label(__('naqsha.admin.orders.state'))
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                    ->color(fn (OrderStatus $state) => $state->color()),
                TextColumn::make('deliveryDriver.name')
                    ->label(__('naqsha.delivery.driver'))
                    ->description(function (Order $record): ?string {
                        if ($record->hasDeliveryIssue()) {
                            return '⚠️ '.$record->delivery_outcome->label();
                        }
                        if ($record->isDeliveryClaimedPendingApproval()) {
                            return __('naqsha.delivery.awaiting_handover');
                        }
                        if ($record->delivery_approved_at !== null) {
                            return __('naqsha.delivery.with_driver');
                        }

                        return null;
                    })
                    ->badge(fn (Order $record): bool => $record->isDeliveryClaimedPendingApproval() || $record->hasDeliveryIssue())
                    ->color(fn (Order $record): string => match (true) {
                        $record->hasDeliveryIssue() => 'danger',
                        $record->isDeliveryClaimedPendingApproval() => 'warning',
                        default => 'gray',
                    })
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('payment_method')
                    ->label(__('naqsha.checkout.payment'))
                    ->formatStateUsing(fn (PaymentMethod $state) => $state->label()),
                TextColumn::make('payment_status')
                    ->label(__('naqsha.admin.orders.payment_state'))
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state) => $state->label())
                    ->color(fn (PaymentStatus $state) => $state->color()),
                TextColumn::make('total')
                    ->label(__('naqsha.common.total'))
                    ->money(config('naqsha.currency.code'))
                    ->sortable(),
                TextColumn::make('profit')
                    ->label(__('naqsha.admin.analytics.profit'))
                    ->state(fn (Order $record): float => $record->profitTotal())
                    ->money(config('naqsha.currency.code'))
                    ->badge()
                    ->color(fn (float $state): string => match (true) {
                        $state > 0 => 'success',
                        $state < 0 => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(),
                TextColumn::make('reservation_expires_at')
                    ->label(__('naqsha.admin.orders.payment'))
                    ->since()
                    ->placeholder('—')
                    ->color('warning')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(__('naqsha.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('naqsha.admin.orders.state'))
                    ->options(OrderStatus::options()),
                SelectFilter::make('fulfillment_type')->options(FulfillmentType::options())->label(__('naqsha.fulfillment.type')),
                SelectFilter::make('payment_status')
                    ->label(__('naqsha.admin.orders.payment_state'))
                    ->options(PaymentStatus::options()),
                SelectFilter::make('payment_method')
                    ->label(__('naqsha.checkout.payment'))
                    ->options(PaymentMethod::options()),
                SelectFilter::make('delivery_zone_id')
                    ->label(__('naqsha.checkout.zone'))
                    ->relationship('deliveryZone', 'area_name_ar'),
                Filter::make('awaiting_payment')
                    ->label(__('naqsha.order_status.pending_payment'))
                    ->query(fn (Builder $query) => $query
                        ->where('payment_status', PaymentStatus::Pending)
                        ->where('payment_method', PaymentMethod::ShamCash)),
                Filter::make('awaiting_handover')
                    ->label(__('naqsha.delivery.filter_awaiting_handover'))
                    ->query(fn (Builder $query) => $query
                        ->whereNotNull('delivery_driver_id')
                        ->whereNull('delivery_approved_at')
                        ->where('status', OrderStatus::Preparing)),
                Filter::make('delivery_issues')
                    ->label(__('naqsha.delivery.filter_delivery_issues'))
                    ->query(fn (Builder $query) => $query->whereNotNull('delivery_issue_reported_at')),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    self::approvePaymentAction(),
                    self::rejectPaymentAction(),
                    self::approveDeliveryHandoverAction(),
                    self::releaseDeliveryClaimAction(),
                    self::markDeliveringAction(),
                    self::markCompletedAction(),
                    self::changeStatusAction(),
                    self::cancelAction(),
                ]),
            ])
            ->toolbarActions([]);
    }

    public static function approvePaymentAction(): Action
    {
        return Action::make('approvePayment')
            ->label(__('naqsha.admin.orders.approve_payment'))
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn (Order $record) => $record->payment_status === PaymentStatus::Pending
                && $record->payment_method->isPaidUpfront()
                && $record->status !== OrderStatus::Cancelled
                && (auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false))
            ->modalHeading(__('naqsha.admin.orders.confirm_approve_payment'))
            ->modalDescription(__('naqsha.admin.orders.confirm_approve_payment_desc'))
            ->schema([
                TextInput::make('payment_reference')
                    ->label(__('naqsha.checkout.payment_reference'))
                    ->default(fn (Order $record) => $record->payment_reference),
            ])
            ->requiresConfirmation()
            ->action(function (Order $record, array $data) {
                app(OrderWorkflowService::class)->approvePayment($record, auth()->user(), $data['payment_reference'] ?? null);

                Notification::make()
                    ->title(__('naqsha.admin.orders.payment_approved_success'))
                    ->success()
                    ->send();
            });
    }

    public static function verifyPaymentAction(): Action
    {
        return self::approvePaymentAction();
    }

    public static function rejectPaymentAction(): Action
    {
        return Action::make('rejectPayment')
            ->label(__('naqsha.admin.orders.reject_payment'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Order $record) => $record->payment_status === PaymentStatus::Pending
                && $record->payment_method->isPaidUpfront()
                && $record->status !== OrderStatus::Cancelled
                && (auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false))
            ->modalHeading(__('naqsha.admin.orders.confirm_reject_payment'))
            ->schema([
                Textarea::make('reason')
                    ->label(__('naqsha.admin.orders.reject_reason'))
                    ->helperText(__('naqsha.admin.orders.reject_reason_help'))
                    ->required()
                    ->rows(3),
            ])
            ->requiresConfirmation()
            ->action(function (Order $record, array $data) {
                app(OrderWorkflowService::class)->rejectPayment($record, $data['reason'], auth()->user());

                Notification::make()
                    ->title(__('naqsha.admin.orders.reject_payment_success'))
                    ->success()
                    ->send();
            });
    }

    public static function approveDeliveryHandoverAction(): Action
    {
        return Action::make('approveDeliveryHandover')
            ->label(__('naqsha.delivery.approve_handover'))
            ->icon('heroicon-o-hand-thumb-up')
            ->color('success')
            ->visible(fn (Order $record) => $record->isDeliveryClaimedPendingApproval()
                && (auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false))
            ->modalHeading(__('naqsha.delivery.confirm_approve_handover'))
            ->modalDescription(fn (Order $record) => __('naqsha.delivery.confirm_approve_handover_desc', [
                'driver' => $record->deliveryDriver?->name ?? '—',
            ]))
            ->requiresConfirmation()
            ->action(function (Order $record) {
                app(OrderWorkflowService::class)->approveDeliveryHandover($record, auth()->user());

                Notification::make()
                    ->title(__('naqsha.delivery.handover_approved_success'))
                    ->success()
                    ->send();
            });
    }

    public static function releaseDeliveryClaimAction(): Action
    {
        return Action::make('releaseDeliveryClaim')
            ->label(__('naqsha.delivery.release_claim'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->visible(fn (Order $record) => $record->isDeliveryClaimedPendingApproval()
                && (auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false))
            ->modalHeading(__('naqsha.delivery.confirm_release_claim'))
            ->requiresConfirmation()
            ->action(function (Order $record) {
                app(OrderWorkflowService::class)->releaseDeliveryClaim($record);

                Notification::make()
                    ->title(__('naqsha.delivery.release_claim_success'))
                    ->success()
                    ->send();
            });
    }

    public static function markDeliveringAction(): Action
    {
        return Action::make('markDelivering')
            ->label(__('naqsha.admin.orders.mark_delivering'))
            ->icon('heroicon-o-truck')
            ->color('primary')
            ->visible(fn (Order $record) => $record->isClearedToShip()
                && $record->isDelivery()
                && $record->status === OrderStatus::Preparing
                && (auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false))
            ->modalHeading(__('naqsha.admin.orders.confirm_mark_delivering'))
            ->modalDescription(__('naqsha.admin.orders.confirm_mark_delivering_desc'))
            ->requiresConfirmation()
            ->action(function (Order $record) {
                app(OrderWorkflowService::class)->markDelivering($record);

                Notification::make()
                    ->title(__('naqsha.admin.orders.marked_delivering_success'))
                    ->success()
                    ->send();
            });
    }

    public static function markCompletedAction(): Action
    {
        return Action::make('markCompleted')
            ->label(fn (Order $record) => $record->isCashOnDelivery() && ! $record->isPaid()
                ? __('naqsha.admin.orders.mark_completed_cash')
                : __('naqsha.admin.orders.mark_completed'))
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Order $record) => $record->isClearedToShip()
                && ($record->status === OrderStatus::Delivering || ($record->isPickup() && $record->status === OrderStatus::Preparing))
                && (auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false))
            ->modalHeading(__('naqsha.admin.orders.confirm_mark_completed'))
            ->modalDescription(fn (Order $record) => $record->isCashOnDelivery() && ! $record->isPaid()
                ? __('naqsha.admin.orders.confirm_mark_completed_cash_desc', [
                    'amount' => number_format((float) $record->total).' '.Locale::currencySymbol(),
                ])
                : __('naqsha.admin.orders.confirm_mark_completed_desc'))
            ->requiresConfirmation()
            ->action(function (Order $record) {
                app(OrderWorkflowService::class)->markCompleted($record, auth()->user());

                Notification::make()
                    ->title(__('naqsha.admin.orders.marked_completed_success'))
                    ->success()
                    ->send();
            });
    }

    public static function changeStatusAction(): Action
    {
        return Action::make('changeStatus')
            ->label(__('naqsha.admin.orders.advance_status'))
            ->icon('heroicon-o-arrow-path')
            ->schema([
                Select::make('status')
                    ->label(__('naqsha.admin.orders.advance_status'))
                    ->options(OrderStatus::options())
                    ->default(fn (Order $record) => $record->status->value)
                    ->required(),
            ])
            ->action(function (Order $record, array $data) {
                app(OrderWorkflowService::class)->changeStatus($record, OrderStatus::from($data['status']), auth()->user());

                Notification::make()->title(__('naqsha.common.save'))->success()->send();
            });
    }

    public static function cancelAction(): Action
    {
        return Action::make('cancelOrder')
            ->label(__('naqsha.admin.orders.cancel_order'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Order $record) => $record->status !== OrderStatus::Cancelled
                && (auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false))
            ->schema([
                Textarea::make('reason')
                    ->label(__('naqsha.admin.orders.cancel_reason'))
                    ->rows(2),
            ])
            ->requiresConfirmation()
            ->action(function (Order $record, array $data) {
                app(OrderWorkflowService::class)->cancel($record, $data['reason'] ?? null);

                Notification::make()
                    ->title(__('naqsha.admin.orders.cancelled_success'))
                    ->success()
                    ->send();
            });
    }
}
