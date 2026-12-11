<?php

namespace Tests\Feature;

use App\Enums\RoleType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Concerns\InteractsWithCirculation;
use Tests\TestCase;

/**
 * TC-02 — RBAC route guards and portal access (ST-02, ST-03).
 */
#[Group('TC-02')]
class Tc02RoleAccessControlTest extends TestCase
{
    use InteractsWithCirculation;
    use RefreshDatabase;

    private const MEMBER_ROUTES = ['member.dashboard', 'member.profile'];

    private const LIBRARIAN_ROUTES = [
        'librarian.dashboard',
        'librarian.inventory.books',
        'librarian.inventory.authors',
        'librarian.inventory.categories',
    ];

    private const ADMIN_ROUTES = ['admin.dashboard', 'admin.users'];

    #[TestDox('TC-02.1c PostgreSQL serves substring search from trigram indexes (no dead full-text index)')]
    public function test_tc_02_pgsql_search_uses_trigram_indexes(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Trigram indexes are PostgreSQL-only; run with phpunit.pgsql.xml.');
        }

        $indexes = collect(DB::select("SELECT indexname FROM pg_indexes WHERE tablename IN ('books', 'authors')"))->pluck('indexname');
        $this->assertNotContains('books_search_idx', $indexes);
        foreach (['books_title_trgm', 'books_isbn_trgm', 'books_publisher_trgm', 'authors_name_trgm'] as $index) {
            $this->assertContains($index, $indexes);
        }

        // Tiny test tables favour a sequential scan; disable it to see which index the planner can use.
        DB::statement('SET LOCAL enable_seqscan = off');
        $plan = collect(DB::select('EXPLAIN SELECT * FROM books WHERE title ILIKE ?', ['%muqad%']))
            ->map(fn ($row) => array_values((array) $row)[0])
            ->implode("\n");

        $this->assertStringContainsString('books_title_trgm', $plan);
    }

    #[TestDox('TC-02.2 Guests are redirected to login from every protected portal')]
    public function test_tc_02_guests_are_redirected_from_portals(): void
    {
        foreach ([...self::MEMBER_ROUTES, ...self::LIBRARIAN_ROUTES, ...self::ADMIN_ROUTES] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    #[TestDox('TC-02.3 role:member admits members only')]
    public function test_tc_02_member_scope(): void
    {
        $member = $this->member();

        $this->assertRoutes($member, self::MEMBER_ROUTES, 200);
        $this->assertRoutes($member, [...self::LIBRARIAN_ROUTES, ...self::ADMIN_ROUTES], 403);
    }

    #[TestDox('TC-02.4 role:librarian admits librarians to staff routes but not admin routes')]
    public function test_tc_02_librarian_scope(): void
    {
        $librarian = $this->librarian();

        $this->assertRoutes($librarian, self::LIBRARIAN_ROUTES, 200);
        $this->assertRoutes($librarian, [...self::MEMBER_ROUTES, ...self::ADMIN_ROUTES], 403);
    }

    #[TestDox('TC-02.5 role:admin admits administrators to admin and staff routes')]
    public function test_tc_02_admin_scope(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertRoutes($admin, [...self::ADMIN_ROUTES, ...self::LIBRARIAN_ROUTES], 200);
        $this->assertRoutes($admin, self::MEMBER_ROUTES, 403);
    }

    #[TestDox('TC-02.6 Visitors are denied all portals and admin mutations')]
    public function test_tc_02_visitor_is_denied(): void
    {
        $visitor = User::factory()->create();

        $this->assertRoutes($visitor, [...self::MEMBER_ROUTES, ...self::LIBRARIAN_ROUTES, ...self::ADMIN_ROUTES], 403);
        $this->actingAs($visitor)
            ->post(route('admin.users.store'), ['name' => 'x'])
            ->assertForbidden();
    }

    #[TestDox('TC-02.7 Sessions of deactivated users are terminated by the role guard')]
    public function test_tc_02_deactivated_session_is_terminated(): void
    {
        $member = User::factory()->member()->inactive()->create();

        $this->actingAs($member)->get(route('member.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    #[TestDox('TC-02.9 Legacy URLs redirect permanently to the real portal pages')]
    public function test_tc_02_legacy_urls_redirect(): void
    {
        $this->get('/admin/dashboard')->assertStatus(301)->assertRedirect('/admin');
        $this->get('/librarian/desk')->assertStatus(301)->assertRedirect('/librarian');
        $this->get('/librarian/inventory')->assertStatus(301)->assertRedirect('/librarian/inventory/books');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->followingRedirects()->get('/librarian/inventory')->assertOk()->assertSee('Inventory');
    }

    #[TestDox('TC-02.10 Members view and update their profile; other roles cannot reach it')]
    public function test_tc_02_member_profile(): void
    {
        $member = $this->member();

        $this->actingAs($member)->get(route('member.profile'))
            ->assertOk()
            ->assertSee($member->membership_number);

        $this->actingAs($member)->put(route('member.profile.update'), [
            'name' => 'Omar Farouk',
            'phone' => '+20 100 000 0000',
            'address' => '12 Tahrir Square, Cairo',
            'role_type' => 'admin',
            'email' => 'hijack@example.com',
        ])->assertSessionHas('success');

        $member->refresh();
        $this->assertSame('Omar Farouk', $member->name);
        $this->assertSame('12 Tahrir Square, Cairo', $member->address);
        $this->assertSame(RoleType::Member, $member->role_type);
        $this->assertNotSame('hijack@example.com', $member->email);

        $this->actingAs($this->librarian())->get(route('member.profile'))->assertForbidden();
    }

    #[TestDox('TC-02.11 Password change on the profile requires the current password')]
    public function test_tc_02_profile_password_change(): void
    {
        $member = User::factory()->member()->create(['password' => Hash::make('oldpass123')]);
        $payload = ['name' => $member->name, 'password' => 'newpass456', 'password_confirmation' => 'newpass456'];

        $this->actingAs($member)->put(route('member.profile.update'), $payload)
            ->assertSessionHasErrors('current_password');
        $this->actingAs($member)->put(route('member.profile.update'), [...$payload, 'current_password' => 'wrong-pass1'])
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('oldpass123', $member->fresh()->password));

        $this->actingAs($member)->put(route('member.profile.update'), [...$payload, 'current_password' => 'oldpass123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpass456', $member->fresh()->password));
    }

    #[TestDox('TC-02.12 Language switcher stores the locale in the session and renders Arabic RTL')]
    public function test_tc_02_locale_switch(): void
    {
        $this->get(route('home'))->assertSee('dir="ltr"', false)->assertSee('Welcome to AL-MAKTABA');

        $this->from(route('login'))->get(route('locale.switch', 'ar'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('locale', 'ar');

        $this->get(route('home'))
            ->assertSee('dir="rtl"', false)
            ->assertSee('bootstrap.rtl.min.css', false)
            ->assertSee('مرحبًا بك في المكتبة');

        $this->post(route('login.attempt'), ['email' => 'nobody@example.com', 'password' => 'x'])
            ->assertSessionHasErrors(['email' => __('auth.failed', [], 'ar')]);

        $this->get(route('locale.switch', 'fr'))->assertNotFound();
        $this->get(route('locale.switch', 'en'))->assertSessionHas('locale', 'en');
    }

    #[TestDox('TC-02.13 Every interface string has an Arabic translation')]
    public function test_tc_02_arabic_translation_coverage(): void
    {
        $keys = [];
        foreach (File::allFiles([app_path(), resource_path('views')]) as $file) {
            preg_match_all("/(?:__|trans_choice)\(\s*'((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $matches);
            array_push($keys, ...array_map('stripslashes', $matches[1]));
        }

        foreach ([RoleType::class] as $enum) {
            foreach ($enum::cases() as $case) {
                $keys[] = ucfirst($case->value);
            }
        }
        array_push($keys, ...array_keys((require database_path('data/catalog.php'))['categories']));

        // Checks lang/ar.json and lang/ar/*.php (e.g. validation.email), without falling back to English.
        $missing = array_values(array_filter(array_unique($keys), fn (string $key) => ! Lang::hasForLocale($key, 'ar')));

        $this->assertSame([], $missing, 'Missing Arabic translations');
    }

    /**
     * @param array<int, string> $routes
     */
    private function assertRoutes(User $user, array $routes, int $status): void
    {
        foreach ($routes as $route) {
            $this->actingAs($user)->get(route($route))->assertStatus($status);
        }
    }
}
