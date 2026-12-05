<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->call(function () {
            User::onlyTrashed()
                ->where('deleted_at', '<=', now()->subDays(User::ACCOUNT_RECOVERY_DAYS))
                ->cursor()
                ->each(function (User $user) {
                    $profilePhotoPath = $user->profile_photo_path;
                    $user->forceDelete();
                    if ($profilePhotoPath) {
                        Storage::disk('public')->delete($profilePhotoPath);
                    }
                });
        })->dailyAt('00:00');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
