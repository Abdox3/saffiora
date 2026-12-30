<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'locale' => $request->header('X-Naqsha-Locale', 'ar'),
            'is_active' => true,
        ]);

        $token = bin2hex(random_bytes(32));
        $user->remember_token = hash('sha256', $token);
        $user->save();

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $token = bin2hex(random_bytes(32));
        $user->remember_token = hash('sha256', $token);
        $user->save();

        $cart = $user->cart?->items_payload ?? [];

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'saved_cart' => $cart,
        ]);
    }

    public function getCart(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        return response()->json([
            'cart' => $user->cart?->items_payload ?? [],
        ]);
    }

    public function saveCart(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'lines' => ['array'],
        ]);

        $payload = $request->input('lines', []);

        $user->cart()->updateOrCreate([], [
            'items_payload' => $payload,
            'last_active_at' => now(),
        ]);

        return response()->json([
            'message' => 'Cart saved successfully',
            'cart' => $payload,
        ]);
    }

    /**
     * Permanently delete the customer's account, saved cart and reviews.
     *
     * Orders stay as business records; the foreign key detaches them from the account.
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => [__('auth.password')],
            ]);
        }

        // Staff accounts are managed from the admin panel, never from the customer app.
        if ($user->roles()->exists()) {
            return response()->json(['message' => __('naqsha.auth.staff_account_not_deletable')], 403);
        }

        DB::transaction(function () use ($user): void {
            Review::where('user_id', $user->id)->delete();
            $user->cart()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });

        return response()->json(['message' => __('naqsha.auth.account_deleted')]);
    }

    protected function resolveUser(Request $request): ?User
    {
        $bearer = $request->bearerToken();
        if (! $bearer) {
            return null;
        }

        $hashed = hash('sha256', $bearer);

        return User::where('remember_token', $hashed)->first();
    }
}
