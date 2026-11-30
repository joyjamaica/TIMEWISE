<?php

namespace Tests\Feature\Collaborate;

use App\Mail\TaskAssignedMail;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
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
    }

    public function test_task_assignment_sends_a_brevo_email(): void
    {
        Mail::fake();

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

        Mail::assertSent(TaskAssignedMail::class, function (TaskAssignedMail $mail) {
            return $mail->hasTo($this->assignee->email)
                && $mail->subject === 'You have been assigned a task: Review notes'
                && $mail->task->team->name === $this->team->name;
        });
    }

    public function test_email_is_sent_when_assignee_changes_but_not_for_other_edits(): void
    {
        Mail::fake();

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

        Mail::assertSent(TaskAssignedMail::class, 1);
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

    public function test_assignment_is_saved_and_failure_is_reported_when_mailer_fails(): void
    {
        Mail::shouldReceive('send')
            ->once()
            ->with(\Mockery::type(TaskAssignedMail::class))
            ->andThrow(new TransportException('SMTP authentication failed.'));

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
