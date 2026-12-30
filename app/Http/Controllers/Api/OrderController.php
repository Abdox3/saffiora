<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\PlaceOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\Orders\LineAssembler;
use App\Services\Orders\OrderPlacementService;
use App\Services\Orders\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /** List the authenticated customer's own orders, newest first. */
    public function index(Request $request): JsonResponse
    {
        $bearer = $request->bearerToken();
        $user = $bearer
            ? User::where('remember_token', hash('sha256', $bearer))->first()
            : null;

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $orders = Order::query()
            ->where('user_id', $user->id)
            ->with(['canItems.hospitalityItems', 'deliveryZone'])
            ->latest()
            ->get();

        return OrderResource::collection($orders)->response();
    }

    public function store(
        PlaceOrderRequest $request,
        LineAssembler $assembler,
        OrderPlacementService $placement,
    ): JsonResponse {
        // Lines are rebuilt from the catalogue, so the client cannot dictate prices or capacity.
        $lines = $assembler->assembleMany($request->validated('lines'));

        $bearer = $request->bearerToken();
        $user = null;
        if ($bearer) {
            $hashed = hash('sha256', $bearer);
            $user = User::where('remember_token', $hashed)->first();
        }

        try {
            $order = $placement->place($lines, array_merge(
                $request->safe()->except('lines'),
                [
                    'channel' => 'app',
                    'session_id' => $request->header('X-Naqsha-Session'),
                    'user_id' => $user?->id,
                ],
            ));
        } catch (InsufficientStockException) {
            return response()->json([
                'message' => __('naqsha.checkout.stock_conflict'),
            ], 409);
        }

        return (new OrderResource($order->load(['canItems.hospitalityItems', 'deliveryZone'])))
            ->response()
            ->setStatusCode(201);
    }

    /** Order lookup is gated on the phone number that placed it. */
    public function show(Request $request, string $orderNumber): JsonResponse
    {
        $request->validate(['phone' => ['required', 'string']]);

        $order = $this->findForPhone($orderNumber, $request->string('phone'));

        if (! $order) {
            return response()->json(['message' => __('naqsha.common.empty')], 404);
        }

        return (new OrderResource($order->load(['canItems.hospitalityItems', 'deliveryZone'])))->response();
    }

    /** Send Sham Cash transfer details. Gated on the order's phone number, like lookup. */
    public function pay(Request $request, string $orderNumber, OrderWorkflowService $workflow): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string'],
            'payment_reference' => ['required', 'string', 'max:120'],
            'receipt' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'mimetypes:image/jpeg,image/png,image/webp,application/pdf',
                'extensions:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
        ]);

        $order = $this->findForPhone($orderNumber, $request->string('phone'));

        if (! $order) {
            return response()->json(['message' => __('naqsha.common.empty')], 404);
        }

        if (! $order->canSubmitPayment()) {
            return response()->json(['message' => __('naqsha.checkout.payment_submit_closed')], 422);
        }

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store('receipts', config('filesystems.media_disk', 'public'));
        }

        $order = $workflow->submitPayment($order, $request->input('payment_reference'), $receiptPath);

        return (new OrderResource($order->load(['canItems.hospitalityItems', 'deliveryZone'])))->response();
    }

    public function review(Request $request, string $orderNumber): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $order = $this->findForPhone($orderNumber, $data['phone']);

        if (! $order) {
            return response()->json(['message' => __('naqsha.common.empty')], 404);
        }

        if (! $order->isCompleted()) {
            return response()->json([
                'message' => __('naqsha.reviews.only_completed_purchasers'),
            ], 422);
        }

        // Verify that this product was in the order
        if (! $order->items()->where('product_id', $data['product_id'])->exists()) {
            return response()->json([
                'message' => __('naqsha.reviews.only_completed_purchasers'),
            ], 422);
        }

        // Check if already reviewed
        $exists = Review::where('order_id', $order->id)
            ->where('product_id', $data['product_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => __('naqsha.reviews.already_reviewed'),
            ], 422);
        }

        $review = Review::create([
            'order_id' => $order->id,
            'product_id' => $data['product_id'],
            'user_id' => $order->user_id,
            'customer_name' => $order->customer_name,
            'customer_email' => $order->customerEmail(),
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
            'is_approved' => true,
        ]);

        return response()->json([
            'message' => __('naqsha.reviews.success'),
            'review' => $review,
        ], 201);
    }

    /** The order, but only for someone who knows the phone number it was placed with. */
    protected function findForPhone(string $orderNumber, ?string $phone): ?Order
    {
        $order = Order::where('order_number', $orderNumber)->first();

        return $order?->phoneMatches($phone) ? $order : null;
    }
}
