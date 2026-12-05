<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalQuickLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_quick_login_authenticates_with_the_configured_password(): void
    {
        $this->app->instance('env', 'local');
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'local-quick-secret']);
        config(['auth.local_quick_login.admin' => ['email' => $admin->email, 'password' => 'outdated-password']]);
        $this->withSession(['_token' => 'test-csrf-token']);
        $form = ['quick_login' => 'admin', '_token' => 'test-csrf-token'];

        $this->get(route('login'))->assertOk()->assertSee('Đăng nhập nhanh')->assertDontSee('outdated-password');
        $this->post(route('login.submit'), $form)->assertSessionHasErrors('quick_login');
        $this->assertGuest();

        config(['auth.local_quick_login.admin.password' => 'local-quick-secret']);
        $this->post(route('login.submit'), $form)->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_quick_login_is_unavailable_outside_local_loopback(): void
    {
        config(['auth.local_quick_login.admin' => ['email' => 'admin@example.test', 'password' => 'local-quick-secret']]);
        $this->withSession(['_token' => 'test-csrf-token']);
        $form = ['quick_login' => 'admin', '_token' => 'test-csrf-token'];

        $this->app->instance('env', 'production');
        $this->get(route('login'))->assertOk()->assertDontSee('Đăng nhập nhanh');
        $this->post(route('login.submit'), $form)->assertNotFound();

        $this->app->instance('env', 'local');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10']);
        $this->get(route('login'))->assertOk()->assertDontSee('Đăng nhập nhanh');
        $this->post(route('login.submit'), $form)->assertNotFound();
        $this->assertGuest();
    }
}
