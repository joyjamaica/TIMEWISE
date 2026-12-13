
<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\SupabaseProfilePhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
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
     * Delete the user's account.
     */
       public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current-password'],
        ]);

        $user = $request->user();

        Auth::guard('web')->logoutOtherDevices($request->input('password'));
        Auth::logout();

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::route('login')->with(
            'status',
            'Your account has been scheduled for deletion. You have 30 days to recover it by signing in.'
        );
    }

    /**
     * Delete the user's profile photo.
     */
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
