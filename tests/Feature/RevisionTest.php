<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use App\Models\UserNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevisionTest extends TestCase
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

    private function item(string $name): InventoryItem
    {
        return InventoryItem::where('name', $name)->firstOrFail();
    }

    public function test_stock_in_requires_a_price_and_updates_the_item_price()
    {
        $rice = $this->item('Jasmine Rice');

        $this->as('staff')->post('/stock-in', ['inventory_item_id' => $rice->id, 'quantity' => 10])->assertSessionHasErrors('unit_price');
        $this->as('staff')->post('/stock-in', ['inventory_item_id' => $rice->id, 'quantity' => 10, 'unit_price' => 0])->assertSessionHasErrors('unit_price');
        $this->assertEquals(40, $rice->fresh()->qty_on_hand);

        $this->as('staff')->post('/stock-in', ['inventory_item_id' => $rice->id, 'quantity' => 10, 'unit_price' => 55.5])->assertSessionHasNoErrors();

        $this->assertEquals(55.5, $rice->fresh()->unit_price);
        $this->assertEquals(555, StockTransaction::latest('id')->first()->amount);
        $this->as('staff')->get('/stock-in')->assertInertia(fn ($p) => $p->where('transactions.0.amount', 555)->has('items.0.location'));
    }

    public function test_stock_out_does_not_need_a_price_and_uses_the_current_one()
    {
        $rice = $this->item('Jasmine Rice');
        $this->as('staff')->post('/stock-out', ['inventory_item_id' => $rice->id, 'quantity' => 2, 'unit_price' => 999])->assertSessionHasNoErrors();

        $this->assertEquals(104, StockTransaction::latest('id')->first()->amount);
        $this->assertEquals(52, $rice->fresh()->unit_price);
    }

    public function test_controller_can_adjust_quantities_when_approving()
    {
        $request = InventoryRequest::with('items.item')->where('request_code', 'IR-2026-001')->first();
        $lines = $request->items->keyBy(fn ($l) => $l->item->name);
        $logged = StockTransaction::count();

        $this->as('controller')->post("/approval/{$request->id}/approve", ['remarks' => 'Freezer is almost full', 'items' => [
            ['id' => $lines['Chicken Breast']->id, 'quantity' => 5],
            ['id' => $lines['Pork']->id, 'quantity' => 0],
            ['id' => $lines['Fresh Tomatoes']->id, 'quantity' => 6],
        ]])->assertSessionHasNoErrors();
        $this->as('staff')->post("/deliveries/{$request->id}/receive")->assertSessionHasNoErrors();

        $this->assertEquals(11, $this->item('Chicken Breast')->qty_on_hand);
        $this->assertEquals(3, $this->item('Pork')->qty_on_hand);
        $this->assertEquals(10, $this->item('Fresh Tomatoes')->qty_on_hand);
        $this->assertSame($logged + 2, StockTransaction::count());
        $this->assertEquals(5, $lines['Chicken Breast']->fresh()->quantity_approved);
        $this->assertEquals(10, $lines['Chicken Breast']->fresh()->quantity_requested);

        $note = $request->statusLogs()->where('to_status', 'approved')->value('remarks');
        $this->assertStringContainsString('Chicken Breast 10 to 5 kg', $note);
        $this->assertStringContainsString('Freezer is almost full', $note);
        $this->assertStringContainsString('adjusted quantities', UserNotification::where('type', 'request_approved')->first()->message);

        $mail = new \App\Mail\RequestStatusMail($request->fresh(), 'request_approved');
        $this->assertStringContainsString('5 kg (requested 10)', $mail->render());
    }

    public function test_adjustments_are_validated()
    {
        $request = InventoryRequest::with('items')->where('request_code', 'IR-2026-001')->first();
        $other = InventoryRequest::with('items')->where('request_code', 'IR-2026-003')->first();
        $url = "/approval/{$request->id}/approve";

        $this->as('controller')->post($url, ['items' => $request->items->map(fn ($l) => ['id' => $l->id, 'quantity' => 0])->all()])->assertSessionHasErrors('items');
        $this->as('controller')->post($url, ['items' => [['id' => $request->items[0]->id, 'quantity' => -1]]])->assertSessionHasErrors('items.0.quantity');
        $this->as('controller')->post($url, ['items' => [['id' => $other->items[0]->id, 'quantity' => 1]]])->assertSessionHasErrors('items.0.id');

        $this->assertSame('pending', $request->fresh()->status);
        $this->assertNull($request->items[0]->fresh()->quantity_approved);
    }

    public function test_kpi_links_show_the_same_number_of_records_as_the_card()
    {
        $this->as('controller')->post('/approval/'.InventoryRequest::where('request_code', 'IR-2026-001')->value('id').'/approve');

        $this->as('controller')->get('/dashboard')->assertInertia(fn ($p) => $p->where('stats.for_delivery', 2)->where('stats.pending', 1));
        $this->as('controller')->get('/approval?status=approved')->assertInertia(fn ($p) => $p->has('requests.data', 2));
        $this->as('controller')->get('/approval?status=pending')->assertInertia(fn ($p) => $p->has('requests.data', 1));

        foreach (['low' => [0, '>'], 'out' => [0, '<='], 'restock' => null, 'in' => null] as $status => $_) {
            $expected = InventoryItem::all()->filter(fn ($i) => match ($status) {
                'low' => $i->status === 'Low Stock',
                'out' => $i->status === 'Out of Stock',
                'in' => $i->status === 'In Stock',
                'restock' => $i->status !== 'In Stock',
            })->count();
            $this->as('controller')->get("/inventory-records?status={$status}")->assertInertia(fn ($p) => $p->where('items.total', $expected));
        }
    }

    public function test_reports_totals_and_filters()
    {
        $this->as('controller')->get('/reports')->assertInertia(fn ($p) => $p->has('rows', 8)->where('kpis.3.value', 7786));
        $this->as('controller')->get('/reports?type=stock&location=Freezer 1')->assertInertia(fn ($p) => $p->has('rows', 2));
        $this->as('controller')->get('/reports?type=movement&movement=stock_in&from=2020-01-01')->assertInertia(fn ($p) => $p->has('rows', 1)->where('kpis.1.value', 576));
        $this->as('controller')->get('/reports?type=requests&status=received&from=2026-01-01&to=2026-12-31')->assertInertia(fn ($p) => $p->has('rows', 1)->where('rows.0.qty_approved', 35));
        $this->as('controller')->get('/reports?type=movement&from=2026-05-02&to=2026-05-01')->assertSessionHasErrors('to');
    }

    public function test_report_kpis_match_the_rows_they_link_to()
    {
        $checks = [
            ['type=stock&level=low', 1], ['type=stock&level=out', 2],
            ['type=requests&status=pending', 1], ['type=requests&status=approved', 2], ['type=requests&status=received', 3], ['type=requests&status=rejected', 4],
        ];
        foreach ($checks as [$query, $card]) {
            $this->as('controller')->get("/reports?{$query}")->assertInertia(fn ($p) => $p->where("kpis.{$card}.value", fn ($v) => $v === count($p->toArray()['props']['rows']) && $v > 0));
        }

        // Filtering by one KPI leaves the others unchanged.
        $this->as('controller')->get('/reports?type=movement&from=2020-01-01&movement=stock_out')
            ->assertInertia(fn ($p) => $p->has('rows', 3)->where('kpis.0.value', 6)->where('kpis.1.value', 576)->where('kpis.3.value', 1560));
    }

    public function test_report_days_follow_manila_time()
    {
        // 2026-03-01 20:00 UTC is already March 2 in Manila.
        StockTransaction::forceCreate(['inventory_item_id' => $this->item('Pork')->id, 'user_id' => User::value('id'), 'type' => 'stock_in', 'quantity' => 1, 'unit_price' => 1, 'created_at' => '2026-03-01 20:00:00']);

        $this->as('controller')->get('/reports?type=movement&from=2026-03-01&to=2026-03-01')->assertInertia(fn ($p) => $p->has('rows', 0));
        $this->as('controller')->get('/reports?type=movement&from=2026-03-02&to=2026-03-02')->assertInertia(fn ($p) => $p->has('rows', 1));
    }

    public function test_report_access_and_supervisor_scope()
    {
        $this->as('staff')->get('/reports')->assertForbidden();

        $other = User::factory()->supervisor()->create();
        $this->actingAs($other)->get('/reports?type=requests&from=2026-01-01')->assertInertia(fn ($p) => $p->has('rows', 0));
    }

    public function test_archiving_hides_an_item_but_keeps_its_history()
    {
        $milk = $this->item('Coconut Milk');
        $logged = StockTransaction::where('inventory_item_id', $milk->id)->count();

        $this->as('controller')->post("/inventory-records/{$milk->id}/archive")->assertSessionHasNoErrors();
        $this->assertNotNull($milk->fresh()->archived_at);
        $this->assertSame($logged, StockTransaction::where('inventory_item_id', $milk->id)->count());

        $names = fn ($items) => ! collect($items)->pluck('name')->contains('Coconut Milk');
        $this->as('staff')->get('/stock-in')->assertInertia(fn ($p) => $p->has('items', 7)->where('items', $names));
        $this->as('staff')->get('/encoding')->assertInertia(fn ($p) => $p->has('items', 7));
        $this->as('supervisor')->get('/dashboard')->assertInertia(fn ($p) => $p->where('stats.total_items', 7));
        $this->as('controller')->get('/inventory-records')->assertInertia(fn ($p) => $p->where('items.total', 7)->where('stats.archived', 1));
        $this->as('controller')->get('/inventory-records?view=archived')->assertInertia(fn ($p) => $p->where('items.total', 1)->where('items.data.0.name', 'Coconut Milk'));
        $this->as('controller')->get('/reports')->assertInertia(fn ($p) => $p->has('rows', 7));
        $this->as('controller')->get('/reports?type=movement&from=2020-01-01&movement=stock_in')->assertInertia(fn ($p) => $p->where('rows.0.item', 'Coconut Milk'));

        $this->as('staff')->post('/stock-in', ['inventory_item_id' => $milk->id, 'quantity' => 1, 'unit_price' => 1])->assertSessionHasErrors('inventory_item_id');
        $this->as('supervisor')->post('/inventory-requests', ['items' => [['inventory_item_id' => $milk->id, 'quantity' => 1]]])->assertSessionHasErrors('items.0.inventory_item_id');

        $this->as('controller')->post("/inventory-records/{$milk->id}/restore")->assertSessionHasNoErrors();
        $this->as('staff')->get('/stock-in')->assertInertia(fn ($p) => $p->has('items', 8));
    }

    public function test_items_in_a_pending_request_cannot_be_archived()
    {
        $pork = $this->item('Pork');
        $this->as('controller')->post("/inventory-records/{$pork->id}/archive")->assertSessionHasErrors(['archive' => 'Pork is in an unfinished request (IR-2026-001, IR-2026-005). It must be received or rejected first.']);
        $this->assertNull($pork->fresh()->archived_at);
    }

    public function test_a_rejected_request_cannot_add_stock_to_an_archived_item()
    {
        $milk = $this->item('Coconut Milk');
        $request = InventoryRequest::with('items')->where('request_code', 'IR-2026-004')->first();
        $this->as('controller')->post("/inventory-records/{$milk->id}/archive");

        $this->as('controller')->post("/approval/{$request->id}/approve")->assertSessionHasErrors('items');
        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertEquals(18, $this->item('Cooking Oil')->qty_on_hand);
        $this->as('supervisor')->get("/requests/{$request->id}")->assertInertia(fn ($p) => $p->has('request.lines', 1));
    }

    public function test_only_the_controller_can_archive_and_restore()
    {
        $milk = $this->item('Coconut Milk');
        foreach (['staff', 'supervisor'] as $role) {
            $this->as($role)->post("/inventory-records/{$milk->id}/archive")->assertForbidden();
            $this->as($role)->post("/inventory-records/{$milk->id}/restore")->assertForbidden();
        }
        $this->assertNull($milk->fresh()->archived_at);
    }

    public function test_dashboard_charts_use_manila_days_and_match_the_report()
    {
        $this->travelTo('2026-12-15 17:00:00'); // Dec 16, 1:00 AM in Manila
        StockTransaction::query()->delete();
        $rice = $this->item('Jasmine Rice')->id;
        $add = fn ($type, $qty, $price, $at) => StockTransaction::forceCreate(['inventory_item_id' => $rice, 'user_id' => User::value('id'), 'type' => $type, 'quantity' => $qty, 'unit_price' => $price, 'created_at' => $at]);
        $add('stock_in', 2, 50, '2026-12-15 16:30:00');
        $add('request_approval', 1, 50, '2026-12-15 16:40:00');
        $add('stock_out', 1, 50, '2026-12-15 15:30:00');
        $add('stock_in', 9, null, '2026-12-15 16:45:00');
        $add('stock_in', 9, 50, '2026-10-01 00:00:00');

        foreach (['controller', 'supervisor'] as $role) {
            $this->as($role)->get('/dashboard')->assertInertia(fn ($p) => $p
                ->has('charts.flow', 30)
                ->where('charts.flow.29', ['date' => '2026-12-16', 'in' => 150, 'out' => 0, 'unpriced' => 1])
                ->where('charts.flow.28', ['date' => '2026-12-15', 'in' => 0, 'out' => 50, 'unpriced' => 0])
                ->where('charts.categories.0.name', 'Condiments')
                ->where('charts.categories', fn ($c) => abs(collect($c)->sum('value') - 7786) < 0.01));
        }
    }

    public function test_controller_adds_and_renames_categories()
    {
        $this->as('controller')->get('/inventory-records')->assertInertia(fn ($p) => $p->where('categories', fn ($c) => collect($c)->pluck('name')->intersect(['Meat', 'Seafood', 'Beverages'])->count() === 3));

        $this->as('controller')->post('/categories', ['name' => ''])->assertSessionHasErrors('name');
        $this->as('controller')->post('/categories', ['name' => 'meat'])->assertSessionHasErrors('name');
        $this->as('controller')->post('/categories', ['name' => 'Desserts'])->assertSessionHasNoErrors();

        $pork = $this->item('Pork');
        $this->as('controller')->put("/categories/{$pork->category_id}", ['name' => 'Seafood'])->assertSessionHasErrors('name');
        $this->as('controller')->put("/categories/{$pork->category_id}", ['name' => 'MEAT'])->assertSessionHasNoErrors();
        $this->assertSame('MEAT', $pork->fresh()->category->name);

        foreach (['staff', 'supervisor'] as $role) {
            $this->as($role)->get('/categories')->assertForbidden();
            $this->as($role)->post('/categories', ['name' => 'Nope'])->assertForbidden();
            $this->as($role)->put("/categories/{$pork->category_id}", ['name' => 'Nope'])->assertForbidden();
        }
    }

    public function test_controller_manages_suppliers()
    {
        $this->as('controller')->post('/suppliers', ['name' => ''])->assertSessionHasErrors('name');
        $this->as('controller')->post('/suppliers', ['name' => 'X', 'phone' => 'call me', 'email' => 'bad'])->assertSessionHasErrors(['phone', 'email']);
        $this->as('controller')->post('/suppliers', ['name' => 'Bankerohan Trading', 'phone' => '+63 (82) 123-4567'])->assertSessionHasNoErrors();
        $this->as('controller')->post('/suppliers', ['name' => 'Bankerohan Trading'])->assertSessionHasErrors('name');

        $supplier = Supplier::where('name', 'Bankerohan Trading')->firstOrFail();
        $this->as('controller')->put("/suppliers/{$supplier->id}", ['name' => 'Bankerohan Trading', 'contact_person' => 'Ana'])->assertSessionHasNoErrors();
        $this->assertSame('Ana', $supplier->fresh()->contact_person);

        foreach (['staff', 'supervisor'] as $role) {
            $this->as($role)->get('/suppliers')->assertForbidden();
            $this->as($role)->post('/suppliers', ['name' => 'Nope'])->assertForbidden();
            $this->as($role)->post("/suppliers/{$supplier->id}/archive")->assertForbidden();
        }
    }

    public function test_deliveries_record_their_supplier_and_show_in_totals_and_reports()
    {
        $supplier = Supplier::create(['name' => 'Bankerohan Trading']);
        $rice = $this->item('Jasmine Rice')->id;
        $entry = ['inventory_item_id' => $rice, 'quantity' => 10, 'unit_price' => 50];

        $this->as('staff')->post('/stock-in', $entry + ['supplier_id' => $supplier->id])->assertSessionHasNoErrors();
        $this->as('staff')->post('/stock-in', $entry)->assertSessionHasNoErrors();
        $this->as('staff')->post('/stock-out', ['inventory_item_id' => $rice, 'quantity' => 1, 'supplier_id' => $supplier->id]);
        $this->assertNull(StockTransaction::latest('id')->first()->supplier_id);

        $this->as('controller')->get('/suppliers?search=Bankerohan')->assertInertia(fn ($p) => $p->where('suppliers.total', 1)->where('suppliers.data.0.deliveries', 1)->where('suppliers.data.0.purchased', 500));
        $this->as('controller')->get("/reports?type=movement&supplier={$supplier->id}")->assertInertia(fn ($p) => $p->has('rows', 1)->where('rows.0.supplier', 'Bankerohan Trading')->where('kpis.1.value', 500));

        $this->as('controller')->post("/suppliers/{$supplier->id}/archive");
        $this->as('staff')->post('/stock-in', $entry + ['supplier_id' => $supplier->id])->assertSessionHasErrors('supplier_id');
        $this->as('staff')->get('/stock-in')->assertInertia(fn ($p) => $p->has('suppliers', 3)->where('transactions.1.supplier', 'Bankerohan Trading'));
        $this->as('controller')->get('/suppliers?view=archived')->assertInertia(fn ($p) => $p->where('suppliers.total', 1));
        $this->as('controller')->post("/suppliers/{$supplier->id}/restore");
        $this->assertNull($supplier->fresh()->archived_at);
    }

    public function test_setup_command_never_touches_existing_data()
    {
        $rice = $this->item('Jasmine Rice');
        $rice->update(['qty_on_hand' => 123]);
        $this->artisan('lemongrass:setup')->assertSuccessful();
        $this->assertEquals(123, $rice->fresh()->qty_on_hand);
    }

    public function test_setup_refuses_the_demo_password_in_production()
    {
        User::query()->delete();
        $this->app['env'] = 'production';

        config(['lemongrass.seed_password' => 'password']);
        $this->artisan('lemongrass:setup')->assertFailed();
        $this->assertSame(0, User::count());
    }
}
