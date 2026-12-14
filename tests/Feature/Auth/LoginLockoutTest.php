<?php

// SPDX-FileCopyrightText: 2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

namespace Tests\Feature\Auth;

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class LoginLockoutTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct-horse-battery';

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        config(['auth.lockout' => ['max_attempts' => 5, 'ip_max_attempts' => 20, 'decay_minutes' => 15]]);
        User::factory()->admin()->create(['email' => 'admin@example.com', 'password' => self::PASSWORD]);
        User::factory()->admin()->create(['email' => 'editor@example.com', 'password' => self::PASSWORD]);
    }

    private function adminLogin(string $email, string $password): Testable
    {
        return Livewire::test(Login::class)
            ->set('data.email', $email)
            ->set('data.password', $password)
            ->call('authenticate');
    }

    private function failAdminLogins(string $email, int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->assertSame(
                __('filament-panels::auth/pages/login.messages.failed'),
                $this->adminLogin($email, 'wrong-password')->errors()->first('data.email'),
            );
            // Step past the admin login's own per-minute throttle.
            $this->travel(61)->seconds();
        }
    }

    public function test_admin_login_is_locked_after_five_failed_attempts_even_with_the_right_password(): void
    {
        $this->failAdminLogins('admin@example.com', 5);

        $component = $this->adminLogin('admin@example.com', self::PASSWORD);

        $this->assertGuest();
        $this->assertStringContainsString('Login is locked for', $component->errors()->first('data.email'));
    }

    public function test_four_failed_attempts_do_not_lock_the_admin_login(): void
    {
        $this->failAdminLogins('admin@example.com', 4);

        $this->adminLogin('admin@example.com', self::PASSWORD)->assertHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_admin_login_works_again_once_the_lock_has_expired(): void
    {
        $this->failAdminLogins('admin@example.com', 5);
        $this->travel(15 * 60 + 1)->seconds();

        $this->adminLogin('admin@example.com', self::PASSWORD)->assertHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_a_locked_account_does_not_lock_other_accounts_from_the_same_address(): void
    {
        $this->failAdminLogins('admin@example.com', 5);

        $this->adminLogin('editor@example.com', self::PASSWORD)->assertHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_unknown_addresses_are_locked_the_same_way(): void
    {
        $this->failAdminLogins('nobody@example.com', 5);

        $component = $this->adminLogin('nobody@example.com', 'wrong-password');

        $this->assertStringContainsString('Login is locked for', $component->errors()->first('data.email'));
    }

    public function test_successful_login_resets_the_account_counter(): void
    {
        $this->failAdminLogins('admin@example.com', 4);
        $this->adminLogin('admin@example.com', self::PASSWORD)->assertHasNoErrors();
        auth()->logout();
        $this->failAdminLogins('admin@example.com', 4);

        $this->adminLogin('admin@example.com', self::PASSWORD)->assertHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_many_failures_from_one_address_lock_every_account_from_it(): void
    {
        config(['auth.lockout.ip_max_attempts' => 3]);

        foreach (['a@example.com', 'b@example.com', 'c@example.com'] as $email) {
            $this->failAdminLogins($email, 1);
        }

        $component = $this->adminLogin('editor@example.com', self::PASSWORD);

        $this->assertGuest();
        $this->assertStringContainsString('Login is locked for', $component->errors()->first('data.email'));
    }

    public function test_lock_settings_are_configurable(): void
    {
        config(['auth.lockout.max_attempts' => 2, 'auth.lockout.decay_minutes' => 1]);
        // Within the one-minute window and below the admin login's own throttle.
        $this->adminLogin('admin@example.com', 'wrong-password')->assertHasErrors('data.email');
        $this->adminLogin('admin@example.com', 'wrong-password')->assertHasErrors('data.email');

        $this->assertStringContainsString(
            'Login is locked for one minute',
            $this->adminLogin('admin@example.com', self::PASSWORD)->errors()->first('data.email'),
        );
    }

    public function test_api_login_is_locked_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'admin@example.com', 'password' => 'wrong-password'])
                ->assertUnprocessable();
        }
        // Past the per-minute throttle, so the response comes from the lock itself.
        $this->travel(2)->minutes();

        $this->postJson('/api/login', ['email' => 'admin@example.com', 'password' => self::PASSWORD])
            ->assertStatus(429)
            // The API answers in the default content locale.
            ->assertJsonPath('errors.email.0', fn (string $message) => str_contains($message, 'Die Anmeldung ist für') && str_contains($message, 'Minuten gesperrt'));

        $this->assertGuest();
    }

    public function test_failed_admin_attempts_also_lock_the_api_login(): void
    {
        $this->failAdminLogins('admin@example.com', 5);

        $this->postJson('/api/login', ['email' => 'admin@example.com', 'password' => self::PASSWORD])
            ->assertStatus(429);

        $this->assertGuest();
    }

    public function test_case_variants_count_toward_the_same_lock(): void
    {
        $this->failAdminLogins('admin@example.com', 3);
        $this->failAdminLogins('ADMIN@Example.COM', 2);

        $this->adminLogin('admin@example.com', self::PASSWORD);

        $this->assertGuest();
    }

    public function test_successful_login_does_not_reset_the_address_counter(): void
    {
        config(['auth.lockout.ip_max_attempts' => 3]);
        $this->failAdminLogins('a@example.com', 1);
        $this->failAdminLogins('b@example.com', 1);
        $this->adminLogin('admin@example.com', self::PASSWORD)->assertHasNoErrors();
        auth()->logout();
        $this->failAdminLogins('c@example.com', 1);

        $this->adminLogin('editor@example.com', self::PASSWORD);

        $this->assertGuest();
    }

    public function test_a_new_password_lifts_the_lock(): void
    {
        $this->failAdminLogins('admin@example.com', 5);

        User::where('email', 'admin@example.com')->firstOrFail()->update(['password' => 'another-horse-battery']);

        $this->adminLogin('admin@example.com', 'another-horse-battery')->assertHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_the_second_factor_step_is_not_blocked_by_a_lock_from_elsewhere(): void
    {
        $user = User::where('email', 'admin@example.com')->firstOrFail();
        $app2fa = Filament::getMultiFactorAuthenticationProviders()['app'];
        $this->assertInstanceOf(AppAuthentication::class, $app2fa);
        $user->saveAppAuthenticationSecret($app2fa->generateSecret());

        $component = $this->adminLogin('admin@example.com', self::PASSWORD)
            ->assertSet('userUndertakingMultiFactorAuthentication', fn ($value) => filled($value));

        // Someone else now locks the account while its owner is at the code step.
        $this->travel(61)->seconds();
        $this->failAdminLogins('admin@example.com', 5);

        $component->set('data.multiFactor.app.code', $app2fa->getCurrentCode($user))
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }
}
