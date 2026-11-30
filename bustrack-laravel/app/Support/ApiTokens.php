<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiTokens
{
    public static function device(Request $request): string
    {
        return $request->validate(['device_name' => 'nullable|string|max:80'])['device_name'] ?? 'BusTrack API';
    }

    public static function issue(User $user, string $device, int $status = 200): JsonResponse
    {
        $expires = now()->addDays(30);
        $token = $user->createToken($device, ['*'], $expires);

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'expires_at' => $expires->toIso8601String(),
            'user' => $user,
        ], $status)->header('Cache-Control', 'no-store');
    }
}
