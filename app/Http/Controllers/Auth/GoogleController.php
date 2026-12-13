<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request, AccountDeletionService $accountDeletionService)
    {
        $googleUser = Socialite::driver('google')->user();

        $user = User::withTrashed()->where('email', $googleUser->getEmail())->first();

        if ($user && $user->trashed()) {
            if (! $user->isWithinAccountRecoveryPeriod()) {
                $accountDeletionService->permanentlyDeleteIfExpired($user);
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'This account has passed the 30-day recovery period and was permanently deleted.',
                ]);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put(User::PENDING_DELETION_SESSION_KEY, $user->getKey());

            return redirect()->route('account.recovery');
        }

        if (! $user) {
            $user = User::create([
                'name' => $googleUser->getName() ?? 'Google User',
                'email' => $googleUser->getEmail(),
                'password' => bcrypt(str()->random(32)),
                'email_verified_at' => now(),
            ]);
        }

        $request->session()->forget(User::PENDING_DELETION_SESSION_KEY);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }
}