<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ApiTokens;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountController
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $data['email'] = Str::lower($data['email']);
        if (! Auth::attempt($data + ['enabled' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('These credentials do not match our records.')]);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function registerUniversity(Request $request)
    {
        $device = $request->is('api/v1/*') ? ApiTokens::device($request) : null;
        $data = $this->identity($request, ['university' => 'required|string|max:140', 'plan_id' => 'required|exists:plans,id']);
        $user = DB::transaction(function () use ($data) {
            $id = DB::table('universities')->insertGetId([
                'name' => $data['university'], 'plan_id' => $data['plan_id'], 'status' => 'trial',
                'renews_at' => now()->addDays(14), 'created_at' => now(), 'updated_at' => now(),
            ]);

            return User::create($data + ['university_id' => $id, 'role' => 'admin']);
        });

        return $device !== null ? ApiTokens::issue($user, $device, 201) : $this->signIn($request, $user);
    }

    public function accept(Request $request)
    {
        $device = $request->is('api/v1/*') ? ApiTokens::device($request) : null;
        $data = $this->identity($request, ['code' => 'required|string|size:40']);
        $user = DB::transaction(function () use ($data) {
            $invitation = DB::table('invitations')->where('token_hash', hash('sha256', $data['code']))
                ->whereNull('accepted_at')->where('expires_at', '>', now())->lockForUpdate()->first();
            if (! $invitation || $invitation->email !== $data['email']) {
                throw ValidationException::withMessages(['code' => __('Use a valid invitation and its assigned email.')]);
            }
            DB::table('invitations')->where('id', $invitation->id)->update(['accepted_at' => now()]);

            return User::create($data + ['university_id' => $invitation->university_id, 'role' => $invitation->role]);
        });

        return $device !== null ? ApiTokens::issue($user, $device, 201) : $this->signIn($request, $user);
    }

    public function forgot(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);
        Password::sendResetLink(['email' => Str::lower($data['email']), 'enabled' => true]);

        $message = __('If the account exists, a reset link has been sent.');

        return $request->is('api/v1/*') ? response()->json(['message' => $message], 202) : back()->with('status', $message);
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'token' => 'required', 'password' => 'required|confirmed|min:10']);
        $data['email'] = Str::lower($data['email']);
        $status = Password::reset($data + ['enabled' => true], function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            event(new PasswordReset($user));
        });

        if ($request->is('api/v1/*')) {
            if ($status !== Password::PASSWORD_RESET) {
                throw ValidationException::withMessages(['email' => __($status)]);
            }

            return response()->noContent();
        }

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function profile(Request $request)
    {
        $partial = $request->is('api/v1/*');
        $request->user()->update($request->validate([
            'name' => ($partial ? 'sometimes|' : '').'required|string|max:100',
            'phone' => 'nullable|string|max:30',
        ]));
        if ($partial) {
            return response()->json(['data' => $request->user()]);
        }

        return back()->with('status', __('Saved.'));
    }

    private function identity(Request $request, array $rules): array
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }

        return $request->validate($rules + ['name' => 'required|string|max:100', 'email' => 'required|email|max:190|unique:users', 'password' => 'required|confirmed|min:10']);
    }

    private function signIn(Request $request, User $user)
    {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
