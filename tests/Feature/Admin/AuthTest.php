<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/products')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_log_in_and_out(): void
    {
        $admin = Admin::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'secret123']);

        $this->get(route('admin.login'))->assertOk()->assertSee('Admin panel');

        $this->post(route('admin.login.store'), ['email' => 'a@test.com', 'password' => 'secret123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Recent orders');
        $this->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_wrong_password_fails_and_is_rate_limited(): void
    {
        Admin::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'secret123']);

        foreach (range(1, 5) as $i) {
            $this->post(route('admin.login.store'), ['email' => 'a@test.com', 'password' => 'wrong'])
                ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        }

        $this->post(route('admin.login.store'), ['email' => 'a@test.com', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_login_lasts_seven_days(): void
    {
        $this->assertSame(10080, (int) config('session.lifetime'));

        Admin::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'secret123']);
        $response = $this->post(route('admin.login.store'), ['email' => 'a@test.com', 'password' => 'secret123', 'remember' => '1']);

        $cookie = collect($response->headers->getCookies())->first(fn ($c) => str_starts_with($c->getName(), 'remember_admin_'));
        $this->assertNotNull($cookie);
        $days = ($cookie->getExpiresTime() - time()) / 86400;
        $this->assertEqualsWithDelta(7, $days, 0.01);
    }
}
