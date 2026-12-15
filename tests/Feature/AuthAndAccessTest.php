<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_displays_courts_from_database(): void
    {
        foreach (['Lapangan Merah', 'Lapangan Hijau', 'Lapangan Biru'] as $name) {
            Court::query()->create([
                'name' => $name,
                'price_per_hour' => 55000,
                'description' => 'Karpet vinyl standar BWF',
                'is_active' => true,
            ]);
        }
        Court::query()->create([
            'name' => 'Lapangan Tidak Aktif',
            'price_per_hour' => 55000,
            'is_active' => false,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Lapangan Merah');
        $response->assertSee('Lapangan Hijau');
        $response->assertSee('Lapangan Biru');
        $response->assertSee('Rp 55.000');

        $response->assertDontSee('Lapangan Tidak Aktif');
        $response->assertDontSee('Tarif seragam');
    }

    public function test_login_and_register_pages_are_not_cached_and_redirect_authenticated_users(): void
    {
        foreach (['/login', '/register'] as $path) {
            $response = $this->get($path)->assertOk();

            if ($path === '/login') {
                $response->assertSee('pattern="[A-Za-z0-9._%+-]+@[Gg][Mm][Aa][Ii][Ll]\\.com"', false);
            }

            if ($path === '/register') {
                $response->assertSee('pattern=', false)
                    ->assertSee('Gunakan alamat email @gmail.com untuk mendaftar.');
            }

            $cacheControlDirectives = array_map(
                'trim',
                explode(',', $response->headers->get('Cache-Control')),
            );

            foreach (['no-store', 'no-cache', 'must-revalidate', 'max-age=0'] as $directive) {
                $this->assertContains($directive, $cacheControlDirectives);
            }
        }

        $user = User::factory()->create(['role' => UserRole::Customer]);

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect(route('customer.dashboard'));

        $this->actingAs($user)
            ->get('/register')
            ->assertRedirect(route('customer.dashboard'));

        $this->actingAs($user)
            ->post('/login')
            ->assertRedirect(route('customer.dashboard'));

        $this->actingAs($user)
            ->post('/register')
            ->assertRedirect(route('customer.dashboard'));
    }

    public function test_landing_and_login_pages_do_not_expose_demo_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('Daftar Sekarang')
            ->assertDontSee('Masuk Akun Demo');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke Akun')
            ->assertSee('Daftar Sekarang')
            ->assertDontSee('Akun Demo')
            ->assertDontSee('fillDemo')
            ->assertDontSee('@lebahbadminton.id');

        $this->get('/demo-login')->assertNotFound();
    }

    public function test_admin_cannot_create_or_rename_a_court_to_an_existing_name(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $existingCourt = Court::query()->create([
            'name' => 'Lapangan Merah',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);
        $otherCourt = Court::query()->create([
            'name' => 'Lapangan Hijau',
            'price_per_hour' => 55000,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->putJson(route('admin.courts.update', $existingCourt), [
                'name' => 'Lapangan Merah',
                'price_per_hour' => 55000,
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->postJson(route('admin.courts.store'), [
                'name' => ' Lapangan Merah ',
                'price_per_hour' => 55000,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->actingAs($admin)
            ->putJson(route('admin.courts.update', $otherCourt), [
                'name' => 'Lapangan Merah',
                'price_per_hour' => 55000,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('courts', 2);
        $this->assertDatabaseHas('courts', ['id' => $existingCourt->id, 'name' => 'Lapangan Merah']);
    }

    public function test_registration_rejects_non_gmail_email_domains(): void
    {
        foreach (['rina@yahoo.com', 'rina@example.com'] as $email) {
            $this->from('/register')
                ->post('/register', [
                    'name' => 'Rina Kartika',
                    'email' => $email,
                    'phone' => '081234567890',
                    'password' => 'rahasia123',
                    'password_confirmation' => 'rahasia123',
                ])
                ->assertRedirect('/register')
                ->assertSessionHasErrors([
                    'email' => 'Pendaftaran akun wajib menggunakan alamat email @gmail.com.',
                ]);
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_only_customer_and_admin_roles_are_defined(): void
    {
        $this->assertSame(
            ['customer', 'admin'],
            array_map(fn (UserRole $role): string => $role->value, UserRole::cases()),
        );
    }

    public function test_user_can_register_and_login_with_hashed_password(): void
    {
        $registerResponse = $this->post('/register', [
            'name' => 'Rina Kartika',
            'email' => 'Rina@GMAIL.COM',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $registerResponse->assertRedirect(route('login'));

        $user = User::query()->where('email', 'rina@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        $loginResponse = $this->post('/login', [
            'email' => 'rina@gmail.com',
            'password' => 'rahasia123',
        ]);

        $loginResponse->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_role_redirects_to_admin_dashboard_on_login(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Test',
            'email' => 'admin.test@gmail.com',
            'phone' => '081200000001',
            'password' => Hash::make('admin123'),
            'role' => UserRole::Admin,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin.test@gmail.com',
            'password' => 'admin123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_routes_are_protected_from_guests_and_customers(): void
    {
        $adminRoutes = collect(app('router')->getRoutes())
            ->filter(fn (RoutingRoute $route): bool => str_starts_with($route->getName() ?? '', 'admin.'));

        $this->assertNotEmpty($adminRoutes);

        foreach ($adminRoutes as $route) {
            $this->assertContains('role:admin', $route->middleware(), $route->getName());
        }

        $this->get('/admin')->assertRedirect(route('login'));
        $this->postJson('/admin/backup/export')->assertUnauthorized();

        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'phone' => '081200000002',
        ]);

        $this->actingAs($customer)
            ->get('/admin')
            ->assertForbidden();

        $this->actingAs($customer)
            ->postJson('/admin/courts', [
                'name' => 'Illegal Court',
                'price_per_hour' => 55000,
            ])
            ->assertForbidden();

        $this->actingAs($customer)
            ->get('/admin/backup')
            ->assertForbidden();

        $this->actingAs($customer)
            ->postJson('/admin/backup/export')
            ->assertForbidden();
    }

    public function test_login_rejects_accounts_outside_the_gmail_domain(): void
    {
        User::factory()->create([
            'email' => 'rina@yahoo.com',
            'password' => Hash::make('password123'),
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'rina@yahoo.com',
                'password' => 'password123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'Login wajib menggunakan alamat email @gmail.com.',
            ]);

        $this->assertGuest();
    }

    public function test_authenticated_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Customer,
            'phone' => '081111111111',
            'password' => Hash::make('oldpass123'),
        ]);

        $this->actingAs($user)
            ->putJson('/profile', [
                'name' => 'Nama Baru',
                'phone' => '089999999999',
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Nama Baru');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'phone' => '089999999999',
        ]);

        $this->actingAs($user)
            ->putJson('/profile/password', [
                'current_password' => 'oldpass123',
                'password' => 'short77',
                'password_confirmation' => 'short77',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->actingAs($user)
            ->putJson('/profile/password', [
                'current_password' => 'wrongpass',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertUnprocessable();

        $this->actingAs($user)
            ->putJson('/profile/password', [
                'current_password' => 'oldpass123',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }
}
