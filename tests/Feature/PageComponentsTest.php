<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_resolves_to_an_existing_vue_component()
    {
        $pages = [
            'supervisor' => ['/dashboard' => 'Dashboard/Supervisor', '/inventory-requests' => 'Requests/Index', '/reports' => 'Reports/Index'],
            'staff' => [
                '/dashboard' => 'Dashboard/Staff',
                '/encoding' => 'Requests/Encoding',
                '/deliveries' => 'Deliveries/Index',
                '/stock-in' => 'Stock/In',
                '/stock-out' => 'Stock/Out',
            ],
            'controller' => [
                '/dashboard' => 'Dashboard/Controller',
                '/approval' => 'Approval/Index',
                '/inventory-records' => 'InventoryRecords/Index',
                '/categories' => 'Categories/Index',
                '/suppliers' => 'Suppliers/Index',
                '/reports' => 'Reports/Index',
            ],
        ];

        foreach ($pages as $role => $routes) {
            $user = User::factory()->{$role}()->create();
            foreach ($routes as $url => $component) {
                $this->actingAs($user)->get($url)->assertOk()->assertInertia(fn ($page) => $page->component($component, true));
            }
        }
    }

    public function test_login_page_component_exists()
    {
        $this->get('/login')->assertOk()->assertInertia(fn ($page) => $page->component('Auth/Login', true));
    }
}
