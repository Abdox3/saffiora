<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class DeliveryAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'fcm_token' => ['nullable', 'string', 'max:500'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! $user->is_active || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if (! $user->hasAnyRole([Roles::DELIVERY_DRIVER, Roles::ADMIN])) {
            return response()->json([
                'message' => __('naqsha.delivery.errors.unauthorized_role'),
            ], 403);
        }

        $token = bin2hex(random_bytes(32));
        $user->remember_token = hash('sha256', $token);
        if (! empty($validated['fcm_token'])) {
            $user->fcm_token = $validated['fcm_token'];
        }
        $user->save();

        return response()->json([
            'token' => $token,
            'driver' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'locale' => $user->locale ?: 'ar',
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $driver = self::resolveDriver($request);
        if (! $driver) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        return response()->json([
            'driver' => [
                'id' => $driver->id,
                'name' => $driver->name,
                'email' => $driver->email,
                'locale' => $driver->locale ?: 'ar',
            ],
        ]);
    }

    public function updateDeviceToken(Request $request): JsonResponse
    {
        $driver = self::resolveDriver($request);
        if (! $driver) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'fcm_token' => ['nullable', 'string', 'max:500'],
        ]);

        $driver->forceFill(['fcm_token' => $validated['fcm_token'] ?? null])->save();

        return response()->json(['ok' => true]);
    }

    public function logout(Request $request): JsonResponse
    {
        $driver = self::resolveDriver($request);
        if ($driver) {
            $driver->forceFill(['remember_token' => null])->save();
        }

        return response()->json(['ok' => true]);
    }

    public static function resolveDriver(Request $request): ?User
    {
        $bearer = $request->bearerToken();
        if (! $bearer) {
            return null;
        }

        $user = User::where('remember_token', hash('sha256', $bearer))->first();

        if (! $user || ! $user->is_active || ! $user->hasAnyRole([Roles::DELIVERY_DRIVER, Roles::ADMIN])) {
            return null;
        }

        return $user;
    }
}
