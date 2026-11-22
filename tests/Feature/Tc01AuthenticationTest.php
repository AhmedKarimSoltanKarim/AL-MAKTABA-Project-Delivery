<?php

namespace Tests\Feature;

use App\Enums\RoleType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * TC-01 — Authentication & registration (ST-01).
 */
#[Group('TC-01')]
class Tc01AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('TC-01.1 Registration creates a member with a Bcrypt-hashed password and ignores injected role_type')]
    public function test_tc_01_registration_creates_member_with_hashed_password(): void
    {
        $this->post(route('register.store'), [
            'name' => 'New Reader',
            'email' => 'Reader@Example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role_type' => 'admin',
        ])->assertRedirect(route('member.dashboard'));

        $user = User::where('email', 'reader@example.com')->firstOrFail();

        $this->assertSame(RoleType::Member, $user->role_type);
        $this->assertNotNull($user->membership_number);
        $this->assertNotSame('secret123', $user->password);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertSame('bcrypt', Hash::info($user->password)['algoName']);
        $this->assertAuthenticatedAs($user);
    }

    #[TestDox('TC-01.2 Login redirects each role to its own portal')]
    public function test_tc_01_login_redirects_by_role(): void
    {
        $cases = [
            'admin' => 'admin.dashboard',
            'librarian' => 'librarian.dashboard',
            'member' => 'member.dashboard',
        ];

        foreach ($cases as $state => $route) {
            $user = User::factory()->{$state}()->create(['password' => Hash::make('password1')]);

            $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'password1'])
                ->assertRedirect(route($route));
            $this->post(route('logout'))->assertRedirect(route('home'));
            $this->assertGuest();
        }
    }

    #[TestDox('TC-01.3 Invalid credentials and deactivated accounts are rejected')]
    public function test_tc_01_invalid_and_inactive_logins_are_rejected(): void
    {
        $member = User::factory()->member()->create(['password' => Hash::make('password1')]);
        $this->post(route('login.attempt'), ['email' => $member->email, 'password' => 'wrong-pass'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $inactive = User::factory()->member()->inactive()->create(['password' => Hash::make('password1')]);
        $this->post(route('login.attempt'), ['email' => $inactive->email, 'password' => 'password1'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    #[TestDox('TC-01.4 Repeated failed logins are throttled')]
    public function test_tc_01_login_is_throttled(): void
    {
        $member = User::factory()->member()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), ['email' => $member->email, 'password' => 'bad-pass-' . $i]);
        }

        $this->post(route('login.attempt'), ['email' => $member->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    #[TestDox('TC-01.5 Authenticated users are redirected away from guest pages')]
    public function test_tc_01_authenticated_users_skip_guest_pages(): void
    {
        $member = User::factory()->member()->create();

        $this->actingAs($member)->get(route('login'))->assertRedirect(route('member.dashboard'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function headerInjectionPayloads(): array
    {
        return [
            'CRLF Bcc header' => ["victim@example.com\r\nBcc: attacker@evil.test"],
            'LF only' => ["victim@example.com\nX-Injected: 1"],
            'CR only' => ["victim@example.com\rX-Injected: 1"],
            'embedded NUL byte' => ["victim\0@example.com"],
            'embedded tab' => ["victim\t@example.com"],
        ];
    }

    #[DataProvider('headerInjectionPayloads')]
    #[TestDox('TC-01.6 Email fields reject CRLF/control characters (GHSA-5vg9-5847-vvmq mitigation)')]
    public function test_tc_01_email_header_injection_is_rejected(string $payload): void
    {
        $this->post(route('register.store'), [
            'name' => 'Injected',
            'email' => $payload,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('email');

        $this->post(route('login.attempt'), ['email' => $payload, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.users.store'), [
                'name' => 'Injected',
                'email' => $payload,
                'role_type' => 'member',
                'password' => 'secret123',
            ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['name' => 'Injected']);
    }
}
