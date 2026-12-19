<?php

namespace App\Http\Controllers\Api;

use App\Enums\DeliveryOutcome;
use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\DeliveryOrderResource;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderWorkflowService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeliveryOrderController extends Controller
{
    /**
     * New delivery orders waiting to be claimed by any delivery driver.
     * Client phone numbers are always hidden here.
     */
    public function available(Request $request): JsonResponse
    {
        $driver = DeliveryAuthController::resolveDriver($request);
        if (! $driver) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $orders = $this->availableQuery()
            ->with(['storeLocation', 'deliveryZone', 'items'])
            ->latest()
            ->get();

        return response()->json([
            'data' => $orders->map(fn (Order $order) => (new DeliveryOrderResource($order, $driver))->resolve($request))->values(),
        ]);
    }

    /**
     * Orders claimed by this driver (pending admin handover, currently out for delivery, and recent history).
     */
    public function mine(Request $request): JsonResponse
    {
        $driver = DeliveryAuthController::resolveDriver($request);
        if (! $driver) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $scope = $request->string('scope', 'active')->toString();

        $query = Order::query()
            ->where('delivery_driver_id', $driver->id)
            ->with(['storeLocation', 'deliveryZone', 'items']);

        if ($scope === 'history') {
            $query->where(function (Builder $q) {
                $q->whereIn('status', [OrderStatus::Completed, OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::Returned])
                    ->orWhereNotNull('delivery_issue_reported_at');
            })->latest('updated_at')->limit(50);
        } else {
            $query->whereIn('status', [OrderStatus::Preparing, OrderStatus::Delivering])
                ->whereNull('delivery_issue_reported_at')
                ->orderByRaw('CASE WHEN delivery_approved_at IS NOT NULL THEN 0 ELSE 1 END')
                ->latest('delivery_claimed_at');
        }

        $orders = $query->get();

        return response()->json([
            'data' => $orders->map(fn (Order $order) => (new DeliveryOrderResource($order, $driver))->resolve($request))->values(),
        ]);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $driver = DeliveryAuthController::resolveDriver($request);
        if (! $driver) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $canView = $order->isAvailableForDeliveryClaim()
            || (int) $order->delivery_driver_id === (int) $driver->id;

        if (! $canView) {
            return response()->json(['message' => __('naqsha.delivery.errors.not_available')], 404);
        }

        $order->load(['storeLocation', 'deliveryZone', 'items']);

        return response()->json([
            'data' => (new DeliveryOrderResource($order, $driver))->resolve($request),
        ]);
    }

    /**
     * Driver submits that they are coming to pick up this order.
     * Once claimed, no other driver can claim the same order.
     */
    public function claim(Request $request, Order $order, OrderWorkflowService $workflow): JsonResponse
    {
        $driver = DeliveryAuthController::resolveDriver($request);
        if (! $driver) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        try {
            $claimed = $workflow->claimForDelivery($order, $driver);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        $claimed->load(['storeLocation', 'deliveryZone', 'items']);

        return response()->json([
            'message' => __('naqsha.delivery.messages.claimed'),
            'data' => (new DeliveryOrderResource($claimed, $driver))->resolve($request),
        ]);
    }

    /**
     * Driver releases their unapproved claim if they can no longer pick it up.
     */
    public function unclaim(Request $request, Order $order, OrderWorkflowService $workflow): JsonResponse
    {
        $driver = DeliveryAuthController::resolveDriver($request);
        if (! $driver) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        if ((int) $order->delivery_driver_id !== (int) $driver->id) {
            return response()->json(['message' => __('naqsha.delivery.errors.not_available')], 403);
        }

        try {
            $workflow->releaseDeliveryClaim($order);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => __('naqsha.delivery.messages.unclaimed'),
        ]);
    }

    /**
     * Driver reports the delivery result:
     * - delivered (تم التوصيل واستلام المبلغ / تم التوصيل)
     * - customer_did_not_receive (لم يقم العميل بالاستلام)
     * - other (أخرى — requires note)
     */
    public function outcome(Request $request, Order $order, OrderWorkflowService $workflow): JsonResponse
    {
        $driver = DeliveryAuthController::resolveDriver($request);
        if (! $driver) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'outcome' => ['required', Rule::enum(DeliveryOutcome::class)],
            'note' => [
                Rule::requiredIf(fn () => $request->input('outcome') === DeliveryOutcome::Other->value),
                'nullable',
                'string',
                'min:3',
                'max:1000',
            ],
        ]);

        try {
            $updated = $workflow->recordDeliveryOutcome(
                $order,
                $driver,
                DeliveryOutcome::from($validated['outcome']),
                $validated['note'] ?? null,
            );
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $updated->load(['storeLocation', 'deliveryZone', 'items']);

        return response()->json([
            'message' => __('naqsha.delivery.messages.outcome_recorded'),
            'data' => (new DeliveryOrderResource($updated, $driver))->resolve($request),
        ]);
    }

    /**
     * Lightweight polling feed for mobile notifications:
     * returns new available orders & newly admin-approved orders since `since`.
     */
    public function notifications(Request $request): JsonResponse
    {
        $driver = DeliveryAuthController::resolveDriver($request);
        if (! $driver) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $since = $request->filled('since')
            ? Carbon::parse($request->string('since')->toString())
            : now()->subMinutes(15);

        $newAvailable = $this->availableQuery()
            ->where('updated_at', '>', $since)
            ->with(['storeLocation', 'deliveryZone'])
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (Order $order) => [
                'type' => 'new_order',
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'zone' => $order->deliveryZone?->area_name,
                'delivery_fee' => (float) $order->delivery_fee,
                'expected_distance_km' => $order->expectedDeliveryDistanceKm(),
                'timestamp' => $order->updated_at?->toIso8601String(),
            ]);

        $newlyApproved = Order::query()
            ->where('delivery_driver_id', $driver->id)
            ->whereNotNull('delivery_approved_at')
            ->where('delivery_approved_at', '>', $since)
            ->with(['deliveryZone'])
            ->latest('delivery_approved_at')
            ->limit(20)
            ->get()
            ->map(fn (Order $order) => [
                'type' => 'handover_approved',
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'zone' => $order->deliveryZone?->area_name,
                'timestamp' => $order->delivery_approved_at?->toIso8601String(),
            ]);

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'available_count' => $this->availableQuery()->count(),
            'events' => $newAvailable->concat($newlyApproved)->values(),
        ]);
    }

    protected function availableQuery(): Builder
    {
        return Order::query()
            ->where('fulfillment_type', FulfillmentType::Delivery)
            ->where('status', OrderStatus::Preparing)
            ->whereNull('delivery_driver_id')
            ->where(function (Builder $q) {
                $q->where('payment_status', PaymentStatus::Verified)
                    ->orWhere('payment_method', PaymentMethod::CashOnDelivery);
            });
    }
}
