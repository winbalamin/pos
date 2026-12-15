<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AuthenticatedSessionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_login_screen_renders_for_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in to BatchPOS');
    }

    public function test_guests_are_redirected_to_login_from_protected_pages(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('products.index'))->assertRedirect(route('login'));
        $this->get(route('batches.index'))->assertRedirect(route('login'));
        $this->get(route('pos.index'))->assertRedirect(route('login'));
        $this->get(route('reports.inventory'))->assertRedirect(route('login'));
        $this->get(route('reports.movements'))->assertRedirect(route('login'));
    }

    public function test_owner_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $response = $this->post(route('login.store'), [
            'email' => 'owner@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_is_rejected_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'owner@example.com']);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'owner@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'The provided credentials do not match our records.']);
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
