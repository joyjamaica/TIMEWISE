<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TaskPriorityDueDateOrderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_matrix_orders_tasks_by_priority_then_nearest_due_date(): void
    {
        $user = User::factory()->create();
        $this->createTask($user, 'Due later', 'High', '2026-12-03 10:00:00');
        $this->createTask($user, 'No due date', 'High', null);
        $this->createTask($user, 'Due first', 'High', '2026-12-01 10:00:00');

        $this->actingAs($user)->get(route('matrix.index'))
            ->assertOk()
            ->assertSeeInOrder(['Due first', 'Due later', 'No due date']);
    }

    public function test_calendar_orders_each_day_by_priority_then_nearest_due_time(): void
    {
        $user = User::factory()->create();
        $this->createTask($user, 'Low priority earliest', 'Low', '2026-11-30 08:00:00');
        $this->createTask($user, 'High priority later', 'High', '2026-11-30 12:00:00');
        $this->createTask($user, 'High priority earliest', 'High', '2026-11-30 09:00:00');
        $this->createTask($user, 'Medium priority', 'Medium', '2026-11-30 10:00:00');

        $this->actingAs($user)->get(route('calendar.month.index', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSeeInOrder([
                'High priority earliest',
                'High priority later',
                'Medium priority',
                'Low priority earliest',
            ]);
    }

    private function createTask(User $user, string $title, string $priority, ?string $dueDate): void
    {
        DB::table('tasks')->insert([
            'user_id' => $user->id,
            'title' => $title,
            'priority' => $priority,
            'difficulty' => 'Easy',
            'is_completed' => false,
            'due_date' => $dueDate,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
