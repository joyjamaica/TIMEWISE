<?php

namespace Tests\Feature\Collaborate;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_team_members_see_profile_photos_from_the_configured_disk(): void
    {
        Storage::fake('s3');
        config()->set('filesystems.profile_photos_disk', 's3');

        $owner = User::factory()->create();
        $member = User::factory()->create();
        $photoPath = 'profile-photos/member.png';
        Storage::disk('s3')->put($photoPath, 'profile photo');
        $member->forceFill(['profile_photo_path' => $photoPath])->save();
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
            'user_id' => $member->id,
            'role' => 'member',
        ]);

        $this->actingAs($owner)
            ->get(route('collaborate.teams.show', $team))
            ->assertOk()
            ->assertSee($member->profile_photo_url);
    }
}
