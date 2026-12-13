<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Console\Command;

class DeleteExpiredAccounts extends Command
{
    protected $signature = 'accounts:delete-expired';

    protected $description = 'Permanently delete accounts whose 30-day recovery period has expired';

    public function handle(AccountDeletionService $accountDeletionService): int
    {
        $deletedCount = 0;

        User::onlyTrashed()
            ->where('deleted_at', '<=', now()->subDays(User::ACCOUNT_RECOVERY_DAYS))
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($accountDeletionService, &$deletedCount): void {
                foreach ($users as $user) {
                    if ($accountDeletionService->permanentlyDeleteIfExpired($user)) {
                        $deletedCount++;
                    }
                }
            });

        $this->info("Permanently deleted {$deletedCount} expired account(s).");

        return self::SUCCESS;
    }
}
