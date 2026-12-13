
<?php

namespace App\Models;

use App\Services\SupabaseProfilePhotoStorage;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    public const ACCOUNT_RECOVERY_DAYS = 30;
    public const PENDING_DELETION_SESSION_KEY = 'pending_deletion_user_id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'profile_photo_path',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Check if the account is within the recovery period.
     */
    public function isWithinAccountRecoveryPeriod(): bool
    {
        $scheduledDeletionAt = $this->scheduledDeletionAt();

        return $scheduledDeletionAt !== null && $scheduledDeletionAt->isFuture();
    }

    /**
     * Get the scheduled permanent deletion date.
     */
    public function scheduledDeletionAt(): ?Carbon
    {
        return $this->deleted_at?->copy()->addDays(self::ACCOUNT_RECOVERY_DAYS);
    }

    /**
     * Get the user's profile photo URL.
     */
    public function getProfilePhotoUrlAttribute(): ?string
    {
        if (!$this->profile_photo_path) {
            return null;
        }

        $disk = config('filesystems.profile_photos_disk', 'public');

        return $disk === 'supabase'
            ? app(SupabaseProfilePhotoStorage::class)->url($this->profile_photo_path)
            : Storage::disk($disk)->url($this->profile_photo_path);
    }
}
