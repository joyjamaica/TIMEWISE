<?php

namespace Tests\Feature\Collaborate;

use App\Mail\TaskAssignedMail;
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

        config([
            'services.brevo.api_key' => 'test-brevo-api-key',
            'services.brevo.sender_email' => 'sender@example.com',
            'services.brevo.sender_name' => 'TIMEWISE',
        ]);
    }

    public function test_task_assignment_sends_a_brevo_email(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => 'test-message'], 201),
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
                && $request->method() === 'POST'
                && $request->hasHeader('api-key', 'test-brevo-api-key')
                && $request['sender']['email'] === 'sender@example.com'
                && $request['to'][0]['email'] === $this->assignee->email
                && $request['subject'] === 'You have been assigned a task: Review notes'
                && str_contains($request['htmlContent'], 'Team task assignment');
        });
    }

    public function test_email_is_sent_when_assignee_changes_but_not_for_other_edits(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => 'test-message'], 201),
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

        $this->assertCount(1, Http::recorded());
    }

    public function test_assignment_email_renders_the_branded_task_details_safely(): void
    {
        $task = $this->team->tasks()->create($this->taskData([
            'title' => '<script>alert(1)</script>',
            'description' => "Review the chapter notes.\nBring questions.",
            'created_by' => $this->owner->id,
        ]));

        $html = (new TaskAssignedMail($task, $this->assignee))->render();

        $this->assertStringContainsString('TIMEWISE', $html);
        $this->assertStringContainsString('Team task assignment', $html);
        $this->assertStringContainsString('Study Team', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('December 10, 2026', $html);
        $this->assertStringContainsString('Open TIMEWISE', $html);
        $this->assertStringContainsString('Bring questions.', $html);
    }

    public function test_assignment_is_saved_and_failure_is_reported_when_brevo_api_fails(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response([
                'code' => 'unauthorized',
                'message' => 'Invalid API key',
            ], 401),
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
