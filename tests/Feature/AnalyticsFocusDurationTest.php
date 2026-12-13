<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnalyticsFocusDurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_total_focus_time_displays_hours_and_minutes(): void
    {
        $user = User::factory()->create();
        DB::table('focus_sessions')->insert([
            'user_id' => $user->id,
            'label' => 'Study session',
            'started_at' => now()->subMinutes(90),
            'ended_at' => now(),
            'duration_seconds' => 5400,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('Total focus time')
            ->assertSee('1h 30m');
    }

    public function test_stopping_a_focus_session_returns_the_updated_total(): void
    {
        $user = User::factory()->create();
        DB::table('focus_sessions')->insert([
            'user_id' => $user->id,
            'label' => 'Previous session',
            'started_at' => now()->subMinutes(90),
            'ended_at' => now(),
            'duration_seconds' => 5400,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('focus_sessions')->insert([
            'user_id' => $user->id,
            'label' => 'Current session',
            'started_at' => now()->subMinutes(2),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('analytics.focus.stop'))
            ->assertOk();

        $totalFocusSeconds = 5400 + (int) DB::table('focus_sessions')
            ->where('user_id', $user->id)
            ->whereNotNull('ended_at')
            ->where('label', 'Current session')
            ->value('duration_seconds');

        $response->assertJsonPath('total_focus_seconds', $totalFocusSeconds);

        $totalMinutes = intdiv($totalFocusSeconds, 60);
        $displayedTotal = intdiv($totalMinutes, 60) . 'h ' . ($totalMinutes % 60) . 'm';

        $this->get(route('analytics.index'))
            ->assertOk()
            ->assertSee($displayedTotal);
    }
}
