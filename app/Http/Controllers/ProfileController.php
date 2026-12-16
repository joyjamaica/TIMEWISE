<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Services\BrevoService;
use App\Services\SupabaseProfilePhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
<<<<<<< HEAD
=======
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
>>>>>>> 79ea519 (implemented the delete function for the system)
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, SupabaseProfilePhotoStorage $supabaseStorage): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $photo = $request->file('profile_photo');
        unset($validated['profile_photo']);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $oldPhotoPath = $user->profile_photo_path;
        $profilePhotoDisk = config('filesystems.profile_photos_disk', 'public');
        if ($photo) {
            $photoPath = $profilePhotoDisk === 'supabase'
                ? $supabaseStorage->store($photo)
                : $photo->store('profile-photos', $profilePhotoDisk);
            if (!$photoPath) {
                throw new RuntimeException('The profile photo could not be saved. Please try again.');
            }
            $user->profile_photo_path = $photoPath;
        }

        $user->save();

        if ($photo && $oldPhotoPath) {
            $this->deleteProfilePhoto($profilePhotoDisk, $oldPhotoPath, $supabaseStorage);
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Send an email verification code before account deletion.
     */
    public function sendDeletionCode(Request $request, BrevoService $brevo): RedirectResponse
    {
        $user = $request->user();
        $sendKey = 'account-deletion-code-send:'.$user->getKey();
        $hourlyKey = 'account-deletion-code-hourly:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($sendKey, 1) || RateLimiter::tooManyAttempts($hourlyKey, 5)) {
            $seconds = max(
                RateLimiter::availableIn($sendKey),
                RateLimiter::availableIn($hourlyKey)
            );

            return Redirect::route('profile.edit')->withErrors([
                'verification_code' => 'Please wait '.$seconds.' seconds before requesting another code.',
            ], 'userDeletion')->with('deletion-code-mode', true);
        }

        RateLimiter::hit($sendKey, 60);
        RateLimiter::hit($hourlyKey, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        if (! $brevo->sendAccountDeletionCode($user, $code)) {
            return Redirect::route('profile.edit')->withErrors([
                'verification_code' => 'We could not send a verification code. Please try again later.',
            ], 'userDeletion')->with('deletion-code-mode', true);
        }

        Cache::put(
            $this->deletionCodeCacheKey($user),
            Hash::make($code),
            now()->addMinutes(10)
        );
        RateLimiter::clear('account-deletion-code-attempts:'.$user->getKey());

        return Redirect::route('profile.edit')->with('deletion-code-sent', true);
    }

    /**
     * Delete the user's account.
     */
<<<<<<< HEAD
    public function destroy(Request $request, SupabaseProfilePhotoStorage $supabaseStorage): RedirectResponse
=======
    public function destroy(Request $request): RedirectResponse
>>>>>>> 79ea519 (implemented the delete function for the system)
    {
        if (! $request->has('verification_method')) {
            $request->merge([
                'verification_method' => $request->filled('verification_code') ? 'code' : 'password',
            ]);
        }

        $validated = $request->validateWithBag('userDeletion', [
            'verification_method' => ['required', Rule::in(['password', 'code'])],
            'password' => ['required_if:verification_method,password', 'current_password'],
            'verification_code' => ['required_if:verification_method,code', 'digits:6'],
        ]);

        $user = $request->user();
        $profilePhotoPath = $user->profile_photo_path;
        $profilePhotoDisk = config('filesystems.profile_photos_disk', 'public');

<<<<<<< HEAD
=======
        if ($validated['verification_method'] === 'password') {
            Auth::guard('web')->logoutOtherDevices($validated['password']);
        } else {
            $this->verifyDeletionCode($user, $validated['verification_code']);
        }

>>>>>>> 79ea519 (implemented the delete function for the system)
        Auth::logout();

        $user->delete();
        if ($profilePhotoPath) {
            $this->deleteProfilePhoto($profilePhotoDisk, $profilePhotoPath, $supabaseStorage);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

<<<<<<< HEAD
=======
    private function verifyDeletionCode(User $user, string $code): void
    {
        $attemptKey = 'account-deletion-code-attempts:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            throw ValidationException::withMessages([
                'verification_code' => 'Too many incorrect codes. Request a new code and try again.',
            ])->errorBag('userDeletion');
        }

        $storedHash = Cache::get($this->deletionCodeCacheKey($user));

        if (! is_string($storedHash) || ! Hash::check($code, $storedHash)) {
            RateLimiter::hit($attemptKey, 600);

            throw ValidationException::withMessages([
                'verification_code' => 'The verification code is invalid or has expired.',
            ])->errorBag('userDeletion');
        }

        Cache::forget($this->deletionCodeCacheKey($user));
        RateLimiter::clear($attemptKey);
    }

    private function deletionCodeCacheKey(User $user): string
    {
        return 'account-deletion-code:'.$user->getKey();
    }

    /**
     * Delete the user's profile photo.
     */
>>>>>>> 79ea519 (implemented the delete function for the system)
    private function deleteProfilePhoto(
        string $disk,
        string $path,
        SupabaseProfilePhotoStorage $supabaseStorage
    ): void {
        if ($disk === 'supabase') {
            $supabaseStorage->delete($path);

            return;
        }

        Storage::disk($disk)->delete($path);
    }
}
