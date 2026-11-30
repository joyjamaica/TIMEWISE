<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudyStreakCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_completing_a_matrix_task_records_and_displays_today_in_the_streak(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 09:00:00', 'Asia/Manila'));

        try {
            $user = User::factory()->create();
            $taskId = DB::table('tasks')->insertGetId([
                'user_id' => $user->id,
                'title' => 'Study for exam',
                'priority' => 'High',
                'difficulty' => 'Moderate',
                'is_completed' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->actingAs($user)
                ->patch(route('tasks.complete', ['id' => $taskId]));

            $this->assertNotNull(
                DB::table('tasks')->where('id', $taskId)->value('completed_at')
            );

            $this->get(route('dashboard'))
                ->assertOk()
                ->assertSee('class="tw-dash-big">1<span> day</span>', false)
                ->assertSee('class="is-on"><i></i><span>M</span></li>', false);

            $this->patch(route('tasks.complete', ['id' => $taskId]));

            $this->assertNull(
                DB::table('tasks')->where('id', $taskId)->value('completed_at')
            );

            $this->get(route('dashboard'))
                ->assertOk()
                ->assertSee('class="tw-dash-big">0<span> days</span>', false)
                ->assertDontSee('class="is-on"');
        } finally {
            $this->travelBack();
        }
    }
}
