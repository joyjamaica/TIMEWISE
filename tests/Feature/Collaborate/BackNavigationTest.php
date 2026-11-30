<?php

namespace Tests\Feature\Collaborate;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_collaborate_pages_have_contextual_back_links(): void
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

        $this->actingAs($user)->get(route('collaborate.index'))
            ->assertOk()
            ->assertSee('Back to dashboard');

        $this->get(route('collaborate.teams.show', $team))
            ->assertOk()
            ->assertSee('Back to Collaborate')
            ->assertSee(route('collaborate.index'));
    }
}
