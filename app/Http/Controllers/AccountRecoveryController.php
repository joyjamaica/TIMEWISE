<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\AccountDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AccountRecoveryController extends Controller
{
    public function show(Request $request, AccountDeletionService $accountDeletionService): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            $request->session()->forget(User::PENDING_DELETION_SESSION_KEY);

            return redirect()->route('login')->with('status', 'There is no account pending recovery in this session.');
        }

        if (! $user->isWithinAccountRecoveryPeriod()) {
            return $this->recoveryPeriodExpired($request, $user, $accountDeletionService);
        }

        $scheduledDeletionAt = $user->scheduledDeletionAt();
        $remainingDays = (int) ceil(max(0, now()->diffInSeconds($scheduledDeletionAt, false)) / 86400);

        return view('auth.account-recovery', compact('user', 'scheduledDeletionAt', 'remainingDays'));
    }

    public function restore(Request $request, AccountDeletionService $accountDeletionService): RedirectResponse
    {
        $request->validate([
            'confirm_restore' => ['accepted'],
        ]);

        $user = $this->pendingUser($request);

        if (! $user) {
            $request->session()->forget(User::PENDING_DELETION_SESSION_KEY);

            return redirect()->route('login')->with('status', 'There is no account pending recovery in this session.');
        }

        if (! $user->isWithinAccountRecoveryPeriod()) {
            return $this->recoveryPeriodExpired($request, $user, $accountDeletionService);
        }

        if (! $user->restore()) {
            throw new \RuntimeException('The account could not be restored.');
        }

        $request->session()->forget(User::PENDING_DELETION_SESSION_KEY);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect(RouteServiceProvider::HOME)
            ->with(
                'account_restored',
                'Your deletion request has been cancelled. Your account is no longer pending deletion.'
            );
    }

    public function continueDeletion(Request $request, AccountDeletionService $accountDeletionService): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            $request->session()->forget(User::PENDING_DELETION_SESSION_KEY);

            return redirect()->route('login')->with('status', 'There is no account pending recovery in this session.');
        }

        if (! $user->isWithinAccountRecoveryPeriod()) {
            return $this->recoveryPeriodExpired($request, $user, $accountDeletionService);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with(
            'status',
            'Your account remains scheduled for permanent deletion on '.$user->scheduledDeletionAt()->format('F j, Y \a\t g:i A').'.'
        );
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get(User::PENDING_DELETION_SESSION_KEY);

        return $userId ? User::onlyTrashed()->find($userId) : null;
    }

    private function recoveryPeriodExpired(
        Request $request,
        User $user,
        AccountDeletionService $accountDeletionService
    ): RedirectResponse {
        $deleted = $accountDeletionService->permanentlyDeleteIfExpired($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => $deleted
                ? 'The 30-day recovery period has expired and the account was permanently deleted.'
                : 'This account is no longer available for recovery.',
        ]);
    }
}
