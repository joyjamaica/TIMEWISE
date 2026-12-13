<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamResource;
use App\Models\TeamTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountDeletionCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleanup_command_does_not_delete_an_account_before_thirty_days(): void
    {
        $user = User::factory()->create();
        $user->delete();
        $user->forceFill(['deleted_at' => now()->subDays(29)])->saveQuietly();

        Artisan::call('accounts:delete-expired');

        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_expired_account_is_deleted_and_shared_team_records_are_preserved(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $owner = User::factory()->create([
            'profile_photo_path' => 'profile-photos/owner.png',
        ]);
        $member = User::factory()->create();
        Storage::disk('public')->put('profile-photos/owner.png', 'profile');
        $now = now();
        $personalTaskId = DB::table('tasks')->insertGetId([
            'user_id' => $owner->id,
            'title' => 'Personal task',
            'priority' => 'High',
            'difficulty' => 'Hard',
            'is_completed' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $scheduleId = DB::table('semester_class_schedules')->insertGetId([
            'user_id' => $owner->id,
            'semester_start' => $now->toDateString(),
            'semester_end' => $now->copy()->addMonths(4)->toDateString(),
            'classes' => json_encode([]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $completionId = DB::table('task_completion_logs')->insertGetId([
            'user_id' => $owner->id,
            'task_title' => 'Completed personal task',
            'completed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $focusSessionId = DB::table('focus_sessions')->insertGetId([
            'user_id' => $owner->id,
            'label' => 'Study focus',
            'started_at' => $now,
            'ended_at' => $now->copy()->addMinutes(25),
            'duration_seconds' => 1500,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $token = $owner->createToken('test-device');

        $team = Team::create([
            'name' => 'Shared team',
            'description' => 'Shared academic work',
            'visibility' => 'private',
            'owner_id' => $owner->id,
            'invite_code' => Team::generateInviteCode(),
        ]);
        TeamMember::create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
        TeamMember::create(['team_id' => $team->id, 'user_id' => $member->id, 'role' => 'member']);

        $task = TeamTask::create([
            'team_id' => $team->id,
            'title' => 'Shared task',
            'status' => TeamTask::TODO,
            'created_by' => $owner->id,
            'assignee_id' => $member->id,
        ]);
        Storage::disk('local')->put("team-resources/{$team->id}/notes.pdf", 'shared file');
        $resource = TeamResource::create([
            'team_id' => $team->id,
            'uploaded_by' => $owner->id,
            'title' => 'Shared notes',
            'path' => "team-resources/{$team->id}/notes.pdf",
            'extension' => 'pdf',
            'size' => 11,
        ]);

        $owner->delete();
        $owner->forceFill(['deleted_at' => now()->subDays(31)])->saveQuietly();

        Artisan::call('accounts:delete-expired');

        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
        $this->assertDatabaseMissing('tasks', ['id' => $personalTaskId]);
        $this->assertDatabaseMissing('semester_class_schedules', ['id' => $scheduleId]);
        $this->assertDatabaseMissing('task_completion_logs', ['id' => $completionId]);
        $this->assertDatabaseMissing('focus_sessions', ['id' => $focusSessionId]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertDatabaseMissing('team_members', ['team_id' => $team->id, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'owner_id' => $member->id]);
        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $member->id,
            'role' => 'owner',
        ]);
        $this->assertDatabaseHas('team_tasks', [
            'id' => $task->id,
            'team_id' => $team->id,
            'created_by' => null,
            'assignee_id' => $member->id,
        ]);
        $this->assertDatabaseHas('team_resources', [
            'id' => $resource->id,
            'uploaded_by' => null,
        ]);
        Storage::disk('public')->assertMissing('profile-photos/owner.png');
        Storage::disk('local')->assertExists("team-resources/{$team->id}/notes.pdf");
    }

    public function test_expired_account_owned_private_team_and_its_files_are_deleted(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $team = Team::create([
            'name' => 'Private team',
            'description' => null,
            'visibility' => 'private',
            'owner_id' => $owner->id,
            'invite_code' => Team::generateInviteCode(),
        ]);
        TeamMember::create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
        Storage::disk('local')->put("team-resources/{$team->id}/private.pdf", 'private file');
        TeamResource::create([
            'team_id' => $team->id,
            'uploaded_by' => $owner->id,
            'title' => 'Private file',
            'path' => "team-resources/{$team->id}/private.pdf",
            'extension' => 'pdf',
            'size' => 12,
        ]);

        $owner->delete();
        $owner->forceFill(['deleted_at' => now()->subDays(31)])->saveQuietly();

        Artisan::call('accounts:delete-expired');

        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
        $this->assertDatabaseMissing('teams', ['id' => $team->id]);
        Storage::disk('local')->assertMissing("team-resources/{$team->id}/private.pdf");
    }
}
