<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $this->get('/login')->assertOk();
    }

    public function test_users_can_authenticate_with_username()
    {
        $user = User::factory()->create(['username' => 'staff']);

        $this->post('/login', ['username' => 'staff', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_password_is_rejected()
    {
        User::factory()->create(['username' => 'staff']);

        $this->post('/login', ['username' => 'staff', 'password' => 'wrong'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_users_can_logout_and_land_on_login()
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }
}
