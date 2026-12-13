<?php

namespace App\Services;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamResource;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AccountDeletionService
{
    public function permanentlyDeleteIfExpired(User $candidate): bool
    {
        $filesToDelete = [];

        $deleted = DB::transaction(function () use ($candidate, &$filesToDelete): bool {
            $user = User::onlyTrashed()
                ->whereKey($candidate->getKey())
                ->lockForUpdate()
                ->first();

            if (! $user || $user->isWithinAccountRecoveryPeriod()) {
                return false;
            }

            if ($user->profile_photo_path) {
                $filesToDelete[] = ['public', $user->profile_photo_path];
            }

            $this->preserveOwnedTeams($user, $filesToDelete);
            $this->deleteStoredFiles($filesToDelete);
            $this->deleteUserOwnedRecords($user);

            DB::table('password_resets')->where('email', $user->email)->delete();
            $user->tokens()->delete();

            if (! $user->forceDelete()) {
                throw new RuntimeException('The expired account could not be permanently deleted.');
            }

            return true;
        });

        return $deleted;
    }

    private function deleteStoredFiles(array $filesToDelete): void
    {
        foreach ($filesToDelete as [$disk, $path]) {
            $storage = Storage::disk($disk);

            if ($storage->exists($path) && ! $storage->delete($path)) {
                throw new RuntimeException("The account file could not be deleted: {$path}");
            }
        }
    }

    private function preserveOwnedTeams(User $user, array &$filesToDelete): void
    {
        Team::where('owner_id', $user->getKey())->get()->each(function (Team $team) use ($user, &$filesToDelete): void {
            $otherUserIds = DB::table('team_members')
                ->where('team_id', $team->getKey())
                ->where('user_id', '!=', $user->getKey())
                ->pluck('user_id')
                ->merge(DB::table('team_tasks')
                    ->where('team_id', $team->getKey())
                    ->where(function ($query) use ($user) {
                        $query->where('created_by', '!=', $user->getKey())
                            ->orWhere('assignee_id', '!=', $user->getKey());
                    })
                    ->where(function ($query) {
                        $query->whereNotNull('created_by')->orWhereNotNull('assignee_id');
                    })
                    ->get(['created_by', 'assignee_id'])
                    ->flatMap(fn ($task) => [$task->created_by, $task->assignee_id]))
                ->merge(DB::table('team_resources')
                    ->where('team_id', $team->getKey())
                    ->whereNotNull('uploaded_by')
                    ->where('uploaded_by', '!=', $user->getKey())
                    ->pluck('uploaded_by'))
                ->filter()
                ->filter(fn ($userId) => (int) $userId !== (int) $user->getKey())
                ->unique()
                ->values();

            if ($otherUserIds->isNotEmpty()) {
                $successorId = $otherUserIds->first();
                $team->owner_id = $successorId;
                $team->save();

                $successorMembership = TeamMember::firstOrNew([
                    'team_id' => $team->getKey(),
                    'user_id' => $successorId,
                ]);
                $successorMembership->role = 'owner';
                $successorMembership->save();

                return;
            }

            foreach (TeamResource::where('team_id', $team->getKey())->pluck('path') as $path) {
                $filesToDelete[] = ['local', $path];
            }

            DB::table('team_members')->where('team_id', $team->getKey())->delete();
            DB::table('team_tasks')->where('team_id', $team->getKey())->delete();
            TeamResource::where('team_id', $team->getKey())->delete();
            $team->delete();
        });
    }

    private function deleteUserOwnedRecords(User $user): void
    {
        DB::table('team_members')->where('user_id', $user->getKey())->delete();
        DB::table('team_tasks')->where('created_by', $user->getKey())->update(['created_by' => null]);
        DB::table('team_tasks')->where('assignee_id', $user->getKey())->update(['assignee_id' => null]);
        DB::table('team_resources')->where('uploaded_by', $user->getKey())->update(['uploaded_by' => null]);

        DB::table('tasks')->where('user_id', $user->getKey())->delete();
        DB::table('semester_class_schedules')->where('user_id', $user->getKey())->delete();
        DB::table('task_completion_logs')->where('user_id', $user->getKey())->delete();
        DB::table('focus_sessions')->where('user_id', $user->getKey())->delete();
    }
}
