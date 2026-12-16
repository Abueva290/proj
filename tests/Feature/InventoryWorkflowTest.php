<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Models\StockTransaction;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $username): static
    {
        return $this->actingAs(User::where('username', $username)->firstOrFail());
    }

    public function test_seed_data_matches_the_spec()
    {
        $this->assertSame(InventoryItem::LOW_STOCK, InventoryItem::where('name', 'Chicken Breast')->first()->status);
        $this->assertSame(InventoryItem::OUT_OF_STOCK, InventoryItem::where('name', 'Fresh Lemongrass')->first()->status);
        $this->assertSame(InventoryItem::IN_STOCK, InventoryItem::where('name', 'Jasmine Rice')->first()->status);
        $this->assertSame(5, InventoryRequest::count());
    }

    public function test_role_access_matrix()
    {
        $matrix = [
            'supervisor' => ['/inventory-requests' => 200, '/encoding' => 403, '/approval' => 403, '/inventory-records' => 403, '/stock-in' => 403, '/stock-out' => 403],
            'staff' => ['/inventory-requests' => 403, '/encoding' => 200, '/approval' => 403, '/inventory-records' => 403, '/stock-in' => 200, '/stock-out' => 200],
            'controller' => ['/inventory-requests' => 403, '/encoding' => 403, '/approval' => 200, '/inventory-records' => 200, '/stock-in' => 403, '/stock-out' => 403],
        ];

        foreach ($matrix as $username => $paths) {
            foreach ($paths as $path => $status) {
                $this->as($username)->get($path)->assertStatus($status);
            }
        }
    }

    public function test_supervisor_submits_request_with_next_code()
    {
        $rice = InventoryItem::where('name', 'Jasmine Rice')->first();
        $oil = InventoryItem::where('name', 'Cooking Oil')->first();

        $this->as('supervisor')->post('/inventory-requests', [
            'items' => [
                ['inventory_item_id' => $rice->id, 'quantity' => 10],
                ['inventory_item_id' => $oil->id, 'quantity' => 5],
            ],
        ])->assertSessionHasNoErrors();

        $request = InventoryRequest::where('request_code', 'IR-2026-006')->firstOrFail();
        $this->assertSame('pending', $request->status);
        $this->assertSame(2, $request->total_items_count);
        $this->assertEquals(15, $request->total_qty);
    }

    public function test_request_requires_items_and_positive_quantity()
    {
        $rice = InventoryItem::first();

        $this->as('staff')->post('/encoding', ['items' => []])->assertSessionHasErrors('items');
        $this->as('staff')->post('/encoding', ['items' => [['inventory_item_id' => $rice->id, 'quantity' => 0]]])
            ->assertSessionHasErrors('items.0.quantity');
    }

    public function test_stock_increases_once_when_the_delivery_is_received()
    {
        $request = InventoryRequest::where('request_code', 'IR-2026-001')->first();
        $chicken = InventoryItem::where('name', 'Chicken Breast')->first();
        $logged = StockTransaction::where('type', 'request_approval')->count();

        $this->as('controller')->post("/approval/{$request->id}/approve")->assertSessionHasNoErrors();

        // Approval only sends the request for delivery.
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertEquals(6, $chicken->fresh()->qty_on_hand);
        $this->assertSame($logged, StockTransaction::where('type', 'request_approval')->count());

        $this->as('staff')->post("/deliveries/{$request->id}/receive")->assertSessionHasNoErrors();

        $this->assertSame('received', $request->fresh()->status);
        $this->assertEquals(16, $chicken->fresh()->qty_on_hand);
        $this->assertSame($logged + 3, StockTransaction::where('type', 'request_approval')->count());

        $this->as('staff')->post("/deliveries/{$request->id}/receive")->assertSessionHasErrors('request');
        $this->as('controller')->post("/approval/{$request->id}/approve")->assertSessionHasErrors('request');
        $this->assertEquals(16, $chicken->fresh()->qty_on_hand);
    }

    public function test_reject_requires_reason_and_leaves_stock_alone()
    {
        $request = InventoryRequest::where('request_code', 'IR-2026-003')->first();
        $lettuce = InventoryItem::where('name', 'Lettuce')->first();

        $this->as('controller')->post("/approval/{$request->id}/reject", [])->assertSessionHasErrors('reason');
        $this->as('controller')->post("/approval/{$request->id}/reject", ['reason' => 'Duplicate'])->assertSessionHasNoErrors();

        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertEquals(2, $lettuce->fresh()->qty_on_hand);
    }

    public function test_only_controller_can_approve()
    {
        $request = InventoryRequest::where('request_code', 'IR-2026-001')->first();

        $this->as('supervisor')->post("/approval/{$request->id}/approve")->assertForbidden();
        $this->as('staff')->post("/approval/{$request->id}/approve")->assertForbidden();
        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_stock_in_and_out_adjust_quantity_and_block_negative_stock()
    {
        $rice = InventoryItem::where('name', 'Jasmine Rice')->first();
        $logged = StockTransaction::count();

        $this->as('staff')->post('/stock-in', ['inventory_item_id' => $rice->id, 'quantity' => 10, 'unit_price' => 55])->assertSessionHasNoErrors();
        $this->assertEquals(50, $rice->fresh()->qty_on_hand);

        $this->as('staff')->post('/stock-out', ['inventory_item_id' => $rice->id, 'quantity' => 20])->assertSessionHasNoErrors();
        $this->assertEquals(30, $rice->fresh()->qty_on_hand);

        $this->as('staff')->post('/stock-out', ['inventory_item_id' => $rice->id, 'quantity' => 31])->assertSessionHasErrors('quantity');
        $this->assertEquals(30, $rice->fresh()->qty_on_hand);
        $this->assertSame($logged + 2, StockTransaction::count());
    }

    public function test_controller_manages_inventory_records()
    {
        $categoryId = InventoryItem::first()->category_id;

        $this->as('controller')->post('/inventory-records', [
            'name' => 'Sea Salt', 'category_id' => $categoryId, 'branch_id' => \App\Models\Branch::value('id'), 'location' => 'Dry Storage - Shelf A', 'unit_price' => 30, 'qty_on_hand' => 12, 'unit' => 'kg', 'reorder_level' => 4,
        ])->assertSessionHasNoErrors();

        $item = InventoryItem::where('name', 'Sea Salt')->firstOrFail();

        $this->as('controller')->put("/inventory-records/{$item->id}", [
            'name' => 'Sea Salt', 'category_id' => $categoryId, 'branch_id' => \App\Models\Branch::value('id'), 'location' => 'Dry Storage - Shelf A', 'unit_price' => 30, 'qty_on_hand' => 12, 'unit' => 'kg', 'reorder_level' => 20,
        ])->assertSessionHasNoErrors();

        $this->assertSame(InventoryItem::LOW_STOCK, $item->fresh()->status);
    }

    public function test_supervisor_only_sees_their_own_requests()
    {
        $other = User::factory()->supervisor()->create();

        $this->actingAs($other)->get('/inventory-requests')
            ->assertInertia(fn ($page) => $page->has('requests.data', 0));
    }

    public function test_controller_dashboard_queue_lists_pending_requests_oldest_first()
    {
        $this->as('controller')->get('/dashboard')->assertInertia(fn ($page) => $page
            ->component('Dashboard/Controller')
            ->where('stats.pending', 2)
            ->has('queue', 2)
            ->where('queue.0.request_code', 'IR-2026-001'));
    }

    public function test_bulk_approve_sends_for_delivery_and_skips_reviewed_requests()
    {
        $pending = InventoryRequest::where('status', 'pending')->pluck('id')->all();
        $already = InventoryRequest::where('request_code', 'IR-2026-002')->value('id');
        $rice = InventoryItem::where('name', 'Jasmine Rice')->first();
        $logged = StockTransaction::where('type', 'request_approval')->count();

        $this->as('controller')->post('/approval/bulk/approve', ['ids' => [...$pending, $already]])
            ->assertSessionHas('success', '2 requests approved. 1 skipped (already reviewed).');

        $this->assertSame(0, InventoryRequest::where('status', 'pending')->count());
        $this->assertEquals(40, $rice->fresh()->qty_on_hand);
        $this->assertSame($logged, StockTransaction::where('type', 'request_approval')->count());
    }

    public function test_bulk_reject_requires_reason_and_only_controllers_may_use_it()
    {
        $ids = InventoryRequest::where('status', 'pending')->pluck('id')->all();

        $this->as('controller')->post('/approval/bulk/reject', ['ids' => $ids])->assertSessionHasErrors('reason');
        $this->as('supervisor')->post('/approval/bulk/approve', ['ids' => $ids])->assertForbidden();
        $this->as('controller')->post('/approval/bulk/reject', ['ids' => $ids, 'reason' => 'Duplicate'])->assertSessionHasNoErrors();

        $this->assertSame(2, InventoryRequest::where('status', 'rejected')->where('rejection_reason', 'Duplicate')->count());
    }
}
