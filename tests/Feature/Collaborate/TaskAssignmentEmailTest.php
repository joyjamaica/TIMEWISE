<?php

namespace Tests\Feature\Collaborate;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TaskAssignmentEmailTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $assignee;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.brevo.api_key' => 'test-api-key',
            'services.brevo.sender_email' => 'notifications@example.test',
            'services.brevo.sender_name' => 'TIMEWISE',
        ]);

        $this->owner = User::factory()->create();
        $this->assignee = User::factory()->create();
        $this->team = Team::create([
            'name' => 'Study Team',
            'visibility' => 'private',
            'owner_id' => $this->owner->id,
            'invite_code' => 'STUDY123',
        ]);

        TeamMember::create([
            'team_id' => $this->team->id,
            'user_id' => $this->owner->id,
            'role' => 'owner',
        ]);
        TeamMember::create([
            'team_id' => $this->team->id,
            'user_id' => $this->assignee->id,
            'role' => 'member',
        ]);
    }

    public function test_task_assignment_sends_a_brevo_email(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => 'email-123'], 201),
        ]);

        $response = $this->actingAs($this->owner)->post(
            route('collaborate.tasks.store', $this->team),
            $this->taskData(['assignee_id' => $this->assignee->id])
        );

        $response->assertRedirect()
            ->assertSessionHas('status', 'Task added.');
        $this->assertDatabaseHas('team_tasks', [
            'team_id' => $this->team->id,
            'title' => 'Review notes',
            'assignee_id' => $this->assignee->id,
        ]);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'test-api-key')
                && $request['to'][0]['email'] === $this->assignee->email
                && $request['subject'] === 'You have been assigned a task: Review notes';
        });
    }

    public function test_email_is_sent_when_assignee_changes_but_not_for_other_edits(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => 'email-123'], 201),
        ]);

        $task = $this->team->tasks()->create($this->taskData([
            'created_by' => $this->owner->id,
        ]));

        $this->actingAs($this->owner)->put(
            route('collaborate.tasks.update', [$this->team, $task]),
            $this->taskData(['assignee_id' => $this->assignee->id])
        )->assertRedirect();

        $this->actingAs($this->owner)->put(
            route('collaborate.tasks.update', [$this->team, $task]),
            $this->taskData([
                'title' => 'Review updated notes',
                'assignee_id' => $this->assignee->id,
            ])
        )->assertRedirect();

        Http::assertSentCount(1);
    }

    public function test_assignment_is_saved_and_failure_is_reported_when_brevo_rejects_email(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['message' => 'Rejected'], 400),
        ]);

        $this->actingAs($this->owner)->post(
            route('collaborate.tasks.store', $this->team),
            $this->taskData(['assignee_id' => $this->assignee->id])
        )->assertRedirect()
            ->assertSessionHas('status', 'Task added. Assignment email could not be sent; check the application logs.');

        $this->assertDatabaseHas('team_tasks', [
            'team_id' => $this->team->id,
            'title' => 'Review notes',
            'assignee_id' => $this->assignee->id,
        ]);
    }

    private function taskData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Review notes',
            'description' => 'Review the chapter notes.',
            'status' => TeamTask::TODO,
            'due_date' => '2026-12-10',
        ], $overrides);
    }
}
