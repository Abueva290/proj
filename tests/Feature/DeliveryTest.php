<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Models\StockTransaction;
use App\Models\User;
use App\Models\UserNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
    }

    private function as(string $username): static
    {
        return $this->actingAs(User::where('username', $username)->firstOrFail());
    }

    private function request(string $code): InventoryRequest
    {
        return InventoryRequest::where('request_code', $code)->firstOrFail();
    }

    public function test_approved_requests_wait_in_deliveries_until_staff_receive_them()
    {
        $request = $this->request('IR-2026-001');
        $this->as('controller')->post("/approval/{$request->id}/approve");

        $this->as('staff')->get('/deliveries')->assertInertia(fn (AssertableInertia $p) => $p->has('deliveries.data', 2)->where('waiting', 2)->where('deliveries.data.0.request_code', 'IR-2026-005'));
        $this->as('staff')->post("/deliveries/{$request->id}/receive")->assertSessionHasNoErrors();

        $this->as('staff')->get('/deliveries')->assertInertia(fn (AssertableInertia $p) => $p->has('deliveries.data', 1)->where('waiting', 1));
        $this->as('staff')->get('/deliveries?status=received')->assertInertia(fn (AssertableInertia $p) => $p->where('deliveries.data.0.request_code', 'IR-2026-001')->where('deliveries.data.0.receiver', User::where('username', 'staff')->value('name')));

        $this->assertNotNull($request->fresh()->received_at);
        $this->assertSame(['pending', 'approved', 'received'], $request->statusLogs()->pluck('to_status')->all());
        $this->assertSame('staff', StockTransaction::latest('id')->first()->user->username);
    }

    public function test_only_staff_receive_and_only_approved_requests()
    {
        $waiting = $this->request('IR-2026-005');
        foreach (['controller', 'supervisor'] as $role) {
            $this->as($role)->get('/deliveries')->assertForbidden();
            $this->as($role)->post("/deliveries/{$waiting->id}/receive")->assertForbidden();
        }

        $count = StockTransaction::count();
        foreach (['IR-2026-001', 'IR-2026-002', 'IR-2026-004'] as $code) {
            $this->as('staff')->post("/deliveries/{$this->request($code)->id}/receive")->assertSessionHasErrors('request');
        }
        $this->assertSame($count, StockTransaction::count());
        $this->as('staff')->get("/requests/{$waiting->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('canReceive', true));
        $this->as('controller')->get("/requests/{$waiting->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('canReceive', false));
    }

    public function test_the_right_people_get_a_bell_notification()
    {
        $request = $this->request('IR-2026-001');
        $bells = fn (string $type) => UserNotification::where('type', $type)->with('user')->get()->pluck('user.username')->sort()->values()->all();

        $this->as('controller')->post("/approval/{$request->id}/approve");
        $this->assertSame(['staff'], $bells('request_for_delivery'));

        $this->as('staff')->post("/deliveries/{$request->id}/receive");
        $this->assertSame(['controller', 'supervisor'], $bells('request_received'));
    }

    public function test_items_on_the_way_cannot_be_archived()
    {
        $item = InventoryItem::where('name', 'Pork')->firstOrFail();
        InventoryRequest::pending()->update(['status' => InventoryRequest::REJECTED]);
        $this->as('controller')->post("/inventory-records/{$item->id}/archive")->assertSessionHasErrors('archive');

        $this->as('staff')->post("/deliveries/{$this->request('IR-2026-005')->id}/receive");
        $this->as('controller')->post("/inventory-records/{$item->id}/archive")->assertSessionHasNoErrors();
    }

    public function test_requests_approved_before_deliveries_are_not_received_twice()
    {
        $migration = require database_path('migrations/2026_12_17_000001_add_delivery_to_inventory_requests.php');
        $migration->down();
        $this->assertSame(0, InventoryRequest::where('status', 'received')->count());
        $migration->up();

        $old = $this->request('IR-2026-005');
        $this->assertSame('received', $old->status);
        $this->as('staff')->post("/deliveries/{$old->id}/receive")->assertSessionHasErrors('request');
    }
}
