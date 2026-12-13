<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_login_screen_uses_https_urls_behind_a_tls_terminating_proxy(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-Host' => 'timewise.example',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Port' => '443',
        ])->get('/login');

        $response->assertSee('href="https://timewise.example/css/auth.css?v=3.9"', false);
        $response->assertSee('action="https://timewise.example/login"', false);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_deleted_user_is_sent_to_recovery_without_being_restored_when_logging_in_within_thirty_days(): void
    {
        $user = User::factory()->create();
        $user->delete();
        $user->forceFill([
            'deleted_at' => now()->subDays(29),
        ])->saveQuietly();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('account.recovery'));
        $response->assertSessionHas(User::PENDING_DELETION_SESSION_KEY, $user->id);
        $this->assertTrue($user->fresh()->trashed());

        $this->get(route('account.recovery'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('Restore My Account')
            ->assertSee('Continue With Deletion');
    }

    public function test_deleted_user_must_explicitly_confirm_to_restore_account(): void
    {
        $user = User::factory()->create();
        $user->delete();

        $this->withSession([User::PENDING_DELETION_SESSION_KEY => $user->id])
            ->post(route('account.recovery.restore'))
            ->assertSessionHasErrors('confirm_restore');

        $this->assertTrue($user->fresh()->trashed());

        $response = $this->withSession([User::PENDING_DELETION_SESSION_KEY => $user->id])
            ->post(route('account.recovery.restore'), ['confirm_restore' => '1'])
            ->assertRedirect(RouteServiceProvider::HOME);

        $this->assertFalse($user->fresh()->trashed());
        $this->assertAuthenticatedAs($user);
        $response->assertSessionHas(
            'account_restored',
            'Your deletion request has been cancelled. Your account is no longer pending deletion.'
        );

        $this->get(RouteServiceProvider::HOME)
            ->assertOk()
            ->assertSee('Account restored')
            ->assertSee('Your deletion request has been cancelled. Your account is no longer pending deletion.')
            ->assertSee('Dismiss message')
            ->assertSee('account-restored-countdown 5s linear forwards')
            ->assertSee('twPlanYourDayCard')
            ->assertSee('modalDimensions')
            ->assertSee('account-restored-backdrop fixed inset-0 z-50 flex items-center justify-center')
            ->assertSee('position: relative')
            ->assertSee('top: 14px')
            ->assertSee('right: 14px')
            ->assertSee('opacity-0 -translate-y-8');
    }

    public function test_continuing_with_deletion_keeps_account_pending_and_logs_out(): void
    {
        $user = User::factory()->create();
        $user->delete();

        $this->withSession([User::PENDING_DELETION_SESSION_KEY => $user->id])
            ->post(route('account.recovery.continue'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();
        $this->assertTrue($user->fresh()->trashed());
    }

    public function test_pending_deletion_user_is_redirected_away_from_protected_pages(): void
    {
        $user = User::factory()->create();
        $user->delete();

        $this->actingAs($user)
            ->get('/profile')
            ->assertRedirect(route('account.recovery'));

        $this->assertGuest();
        $this->assertSame($user->id, session(User::PENDING_DELETION_SESSION_KEY));
    }

    public function test_google_login_sends_pending_account_to_recovery_without_restoring_it(): void
    {
        $user = User::factory()->create();
        $user->delete();

        $googleUser = Mockery::mock();
        $googleUser->shouldReceive('getEmail')->once()->andReturn($user->email);
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('google.callback'))
            ->assertRedirect(route('account.recovery'))
            ->assertSessionHas(User::PENDING_DELETION_SESSION_KEY, $user->id);

        $this->assertTrue($user->fresh()->trashed());
        $this->assertGuest();
    }

    public function test_deleted_user_cannot_recover_account_after_thirty_days(): void
    {
        $user = User::factory()->create();
        $user->delete();
        $user->forceFill([
            'deleted_at' => now()->subDays(31),
        ])->saveQuietly();

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
