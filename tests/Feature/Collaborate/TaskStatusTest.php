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

    public function test_unassigned_task_card_cannot_be_dragged(): void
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
        $team->tasks()->create([
            'title' => 'Unassigned task',
            'status' => TeamTask::TODO,
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('collaborate.teams.show', $team))
            ->assertOk()
            ->assertSee('Unassigned task')
            ->assertSee('draggable="false"', false)
            ->assertSee('data-can-drag="false"', false)
            ->assertDontSee('clb-task__drag-handle', false);
    }

    public function test_assigned_task_card_remains_draggable(): void
    {
        $owner = User::factory()->create();
        $assignee = User::factory()->create();
        $team = Team::create([
            'name' => 'Study Team',
            'visibility' => 'private',
            'owner_id' => $owner->id,
            'invite_code' => 'STUDY123',
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $assignee->id,
            'role' => 'member',
        ]);
        $team->tasks()->create([
            'title' => 'Assigned task',
            'status' => TeamTask::TODO,
            'assignee_id' => $assignee->id,
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('collaborate.teams.show', $team))
            ->assertOk()
            ->assertSee('Assigned task')
            ->assertSee('draggable="true"', false)
            ->assertSee('data-can-drag="true"', false)
            ->assertSee('<span class="clb-task__drag-handle" draggable="true"', false);
    }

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
