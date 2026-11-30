<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Support\ApiTokens;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:190', 'password' => 'required|string|max:4096']);
        $device = ApiTokens::device($request);
        $user = User::where('email', Str::lower($data['email']))->first();
        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->enabled) {
            throw ValidationException::withMessages(['email' => __('These credentials do not match our records.')]);
        }

        return ApiTokens::issue($user, $device);
    }

    public function me(Request $request)
    {
        return response()->json(['data' => $request->user()])->header('Cache-Control', 'private, no-store');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function tokens(Request $request)
    {
        return $request->user()->tokens()->latest('id')
            ->paginate(10, ['id', 'name', 'created_at', 'last_used_at', 'expires_at'])->withQueryString();
    }

    public function revoke(Request $request, int $id)
    {
        abort_unless($request->user()->tokens()->whereKey($id)->delete(), 404);

        return response()->noContent();
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|current_password:sanctum', 'password' => 'required|confirmed|min:10|max:72']);
        $user = $request->user();
        DB::transaction(function () use ($user, $data) {
            $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }, 3);

        return response()->noContent();
    }
}
