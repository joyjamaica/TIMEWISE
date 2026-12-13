<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_upload_a_profile_photo(): void
    {
        Storage::fake('public');
        config()->set('filesystems.profile_photos_disk', 'public');
        $user = User::factory()->create();
        Storage::disk('public')->put('profile-photos/old-photo.png', 'old photo');
        $user->forceFill(['profile_photo_path' => 'profile-photos/old-photo.png'])->save();
        $image = UploadedFile::fake()->createWithContent(
            'profile.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l9sAAAAASUVORK5CYII=')
        );

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'profile_photo' => $image,
            ]);

        $response->assertSessionHasNoErrors()->assertRedirect('/profile');

        $path = $user->refresh()->profile_photo_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        Storage::disk('public')->assertMissing('profile-photos/old-photo.png');
    }

    public function test_profile_photo_upload_uses_the_configured_disk(): void
    {
        Http::fake(fn () => Http::response([], 200));
        config()->set('filesystems.profile_photos_disk', 'supabase');
        config()->set('filesystems.supabase.url', 'https://project.supabase.co');
        config()->set('filesystems.supabase.service_role_key', 'server-test-key');
        config()->set('filesystems.supabase.bucket', 'avatars');

        $user = User::factory()->create();
        $user->forceFill(['profile_photo_path' => 'profile-photos/old-photo.png'])->save();
        $image = UploadedFile::fake()->createWithContent(
            'profile.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l9sAAAAASUVORK5CYII=')
        );

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'profile_photo' => $image,
        ])->assertSessionHasNoErrors()->assertRedirect('/profile');

        $path = $user->refresh()->profile_photo_path;
        $this->assertNotNull($path);
        $this->assertSame(
            'https://project.supabase.co/storage/v1/object/public/avatars/'.$path,
            $user->profile_photo_url
        );
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_starts_with($request->url(), 'https://project.supabase.co/storage/v1/object/avatars/profile-photos/'));
        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && $request->url() === 'https://project.supabase.co/storage/v1/object/avatars'
            && $request->data() === ['prefixes' => ['profile-photos/old-photo.png']]);
    }

    public function test_user_cannot_upload_a_non_image_as_a_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'profile_photo' => UploadedFile::fake()->createWithContent('profile.png', 'not an image'),
            ]);

        $response->assertSessionHasErrors('profile_photo')->assertRedirect('/profile');
        $this->assertNull($user->fresh()->profile_photo_path);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_account_deletion_revokes_api_tokens_and_keeps_user_data_until_recovery_period_expires(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-device');
        $originalPasswordHash = $user->getAuthPassword();
        $now = now();

        $taskId = DB::table('tasks')->insertGetId([
            'user_id' => $user->id,
            'title' => 'Study task',
            'priority' => 'High',
            'difficulty' => 'Moderate',
            'is_completed' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $scheduleId = DB::table('semester_class_schedules')->insertGetId([
            'user_id' => $user->id,
            'semester_start' => $now->toDateString(),
            'semester_end' => $now->copy()->addMonths(4)->toDateString(),
            'classes' => json_encode([]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $completionId = DB::table('task_completion_logs')->insertGetId([
            'user_id' => $user->id,
            'task_title' => 'Completed study task',
            'completed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->actingAs($user)->delete('/profile', [
            'password' => 'password',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertNotSame($originalPasswordHash, $user->fresh()->getAuthPassword());
        $this->assertDatabaseHas('tasks', ['id' => $taskId, 'user_id' => $user->id]);
        $this->assertDatabaseHas('semester_class_schedules', ['id' => $scheduleId, 'user_id' => $user->id]);
        $this->assertDatabaseHas('task_completion_logs', ['id' => $completionId, 'user_id' => $user->id]);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
