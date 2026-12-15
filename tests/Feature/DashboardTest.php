<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_every_role_can_visit_the_dashboard()
    {
        foreach (['supervisor', 'staff', 'controller'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())->get('/dashboard')->assertOk();
        }
    }

    public function test_each_role_gets_its_own_dashboard()
    {
        $expected = ['staff' => 'Dashboard/Staff', 'controller' => 'Dashboard/Controller', 'supervisor' => 'Dashboard/Supervisor'];

        foreach ($expected as $role => $component) {
            $this->actingAs(User::factory()->{$role}()->create())->get('/dashboard')
                ->assertInertia(fn ($page) => $page->component($component)->has('stats'));
        }
    }
}
