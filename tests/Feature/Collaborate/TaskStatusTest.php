<?php

namespace Tests\Feature\Collaborate;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_status_can_be_updated_with_a_json_response(): void
    {
        $user = User::factory()->create();
        $team = Team::create([
            'name' => 'Study Team',
            'visibility' => 'private',
            'owner_id' => $user->id,
            'invite_code' => 'STUDY123',
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);
        $task = $team->tasks()->create([
            'title' => 'Review notes',
            'status' => TeamTask::TODO,
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->patchJson(
            route('collaborate.tasks.status', [$team, $task]),
            ['status' => TeamTask::IN_PROGRESS]
        );

        $response->assertOk()
            ->assertJsonPath('status', TeamTask::IN_PROGRESS)
            ->assertJsonPath('badge.label', 'In progress')
            ->assertJsonPath('badge.tone', 'progress');
        $this->assertDatabaseHas('team_tasks', [
            'id' => $task->id,
            'status' => TeamTask::IN_PROGRESS,
        ]);
    }
}
