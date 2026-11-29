<?php

namespace Tests\Feature\Collaborate;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskDueDateTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->team = Team::create([
            'name' => 'Study Team',
            'visibility' => 'private',
            'owner_id' => $this->user->id,
            'invite_code' => 'STUDY123',
        ]);
        TeamMember::create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'role' => 'owner',
        ]);
    }

    public function test_task_cannot_be_created_without_a_due_date(): void
    {
        $this->actingAs($this->user)
            ->post(route('collaborate.tasks.store', $this->team), [
                'title' => 'Review notes',
                'status' => TeamTask::TODO,
            ])
            ->assertSessionHasErrors('due_date');

        $this->assertDatabaseMissing('team_tasks', [
            'team_id' => $this->team->id,
            'title' => 'Review notes',
        ]);
    }

    public function test_task_cannot_be_updated_without_a_due_date(): void
    {
        $task = $this->team->tasks()->create([
            'title' => 'Review notes',
            'status' => TeamTask::TODO,
            'due_date' => '2026-12-01',
            'created_by' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->put(route('collaborate.tasks.update', [$this->team, $task]), [
                'title' => 'Review notes',
                'status' => TeamTask::TODO,
            ])
            ->assertSessionHasErrors('due_date');

        $this->assertDatabaseHas('team_tasks', [
            'id' => $task->id,
            'due_date' => '2026-12-01',
        ]);
    }
}
