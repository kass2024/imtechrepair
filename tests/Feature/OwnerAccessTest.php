<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class OwnerAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
    }

    public function test_owner_portal_has_a_separate_login_and_rejects_customer_credentials(): void
    {
        $customer = User::factory()->create();
        $password = 'Test-only passphrase 123';

        $this->get(route('owner.dashboard'))->assertRedirect(route('owner.login'));
        $this->get(route('owner.login'))->assertOk()->assertSee('Admin sign-in');
        $this->from(route('owner.login'))->post(route('owner.login.store'), ['email' => $customer->email, 'password' => $password])
            ->assertRedirect(route('owner.login'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post(route('login.store'), ['email' => $customer->email, 'password' => $password])->assertRedirect(route('account'));
        $this->get(route('owner.dashboard'))->assertForbidden();
    }

    public function test_loopback_setup_creates_the_first_owner_and_closes_after_setup(): void
    {
        $this->app->instance('env', 'local');
        $email = 'new-owner@example.test';
        $password = 'A private setup password 123';
        $token = str_repeat('t', 40);
        $this->withSession(['_token' => $token]);
        $account = ['_token' => $token, 'name' => 'Local Store Owner', 'email' => $email, 'password' => $password, 'password_confirmation' => $password];
        $setup = 'http://127.0.0.1:8045/owner/setup';
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.13'])->get($setup)->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get($setup)->assertOk()->assertSee('Create owner account');
        $this->get('http://example.test/owner/setup')->assertNotFound();
        $this->post($setup, $account)->assertRedirect(route('owner.login'));
        $owner = User::where('email', $email)->firstOrFail();
        $this->assertTrue($owner->hasPermission('products'));
        $this->assertTrue($owner->hasVerifiedEmail());
        $this->get($setup)->assertNotFound();
        $this->post($setup, array_replace($account, ['email' => 'another@example.test']))->assertNotFound();
        $this->post(route('owner.login.store'), ['_token' => $token, 'email' => $email, 'password' => $password])->assertRedirect(route('owner.dashboard'));
        $this->get(route('owner.products.create'))->assertOk()->assertSee('Upload product photos');
    }

    public function test_owner_login_completes_two_factor_and_returns_to_the_dashboard(): void
    {
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::where('name', 'Super Administrator')->firstOrFail());
        app(EnableTwoFactorAuthentication::class)($owner);
        $code = (new Google2FA)->getCurrentOtp(decrypt($owner->two_factor_secret));
        app(ConfirmTwoFactorAuthentication::class)($owner, $code);

        $this->post(route('owner.login.store'), ['email' => $owner->email, 'password' => 'Test-only passphrase 123'])
            ->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->post(route('two-factor.login.store'), ['recovery_code' => $owner->recoveryCodes()[0]])
            ->assertRedirect(route('owner.dashboard'));
        $this->get(route('owner.dashboard'))->assertOk()->assertSee('Add product');
    }

    public function test_local_owner_setup_is_unavailable_in_production(): void
    {
        $this->app->instance('env', 'production');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get('https://127.0.0.1:8045/owner/setup')->assertNotFound();
    }
}
