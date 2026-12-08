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

    public function test_local_owner_signup_is_unavailable_and_single_owner_cannot_add_staff(): void
    {
        $this->app->instance('env', 'local');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get('/owner/setup')->assertNotFound();
        $this->post('/owner/setup')->assertMethodNotAllowed();
        $this->get(route('owner.login'))->assertOk()->assertDontSee('Create the first owner account');
        $this->get('/register')->assertOk();

        $owner = User::factory()->create();
        $owner->roles()->attach(Role::where('name', 'Super Administrator')->firstOrFail());
        $customer = User::factory()->create();
        $this->actingAs($owner)->get(route('owner.dashboard'))->assertOk()->assertDontSee('Users &amp; roles', false);
        $this->get(route('owner.users'))->assertForbidden();
        $token = str_repeat('t', 40);
        $this->withSession(['_token' => $token])->patch(route('owner.users.update', $customer), [
            '_token' => $token, 'roles' => [Role::where('name', 'Administrator')->value('id')],
        ])
            ->assertForbidden();
        $this->assertFalse($customer->roles()->exists());
    }

    public function test_public_contact_lists_the_hosted_and_existing_email_addresses(): void
    {
        foreach (['/contact', '/'] as $address) {
            $this->get($address)->assertOk()
                ->assertSee('mailto:info@imtechrepair.com')
                ->assertSee('mailto:i.mtechrepair@outlook.com');
        }
    }

    public function test_owner_can_sign_in_without_enrolling_an_authenticator(): void
    {
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::where('name', 'Super Administrator')->firstOrFail());

        $this->post(route('owner.login.store'), ['email' => $owner->email, 'password' => 'Test-only passphrase 123'])
            ->assertRedirect(route('owner.dashboard'));

        $this->assertAuthenticatedAs($owner);
        $this->get(route('owner.dashboard'))->assertOk()->assertSee('Add product');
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
