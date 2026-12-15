<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BranchTest extends TestCase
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

    private function branch(string $name): int
    {
        return Branch::where('name', $name)->value('id');
    }

    private function item(string $name): InventoryItem
    {
        return InventoryItem::where('name', 'like', "%{$name}%")->firstOrFail();
    }

    private function payload(array $changes = []): array
    {
        return $changes + [
            'name' => 'Sea Salt', 'category_id' => InventoryItem::value('category_id'), 'branch_id' => $this->branch('Quirino'),
            'location' => 'Dry Storage - Shelf A', 'unit_price' => 30, 'qty_on_hand' => 12, 'unit' => 'kg', 'reorder_level' => 4,
        ];
    }

    public function test_the_three_branches_are_offered_as_choices()
    {
        $this->as('staff')->get('/encoding')->assertInertia(fn (AssertableInertia $p) => $p
            ->where('branches.0.name', 'Agdao')->where('branches.1.name', 'Matina')->where('branches.2.name', 'Quirino')
            ->has('branches', 3)->has('items.0.branch_id'));
    }

    public function test_an_item_needs_a_branch_and_its_name_is_unique_per_branch()
    {
        $this->as('controller')->post('/inventory-records', $this->payload(['branch_id' => '']))->assertSessionHasErrors('branch_id');
        $this->as('controller')->post('/inventory-records', $this->payload(['branch_id' => 999]))->assertSessionHasErrors('branch_id');
        $this->as('controller')->post('/inventory-records', $this->payload())->assertSessionHasNoErrors();
        $this->as('controller')->post('/inventory-records', $this->payload())->assertSessionHasErrors('name');
        $this->as('controller')->post('/inventory-records', $this->payload(['branch_id' => $this->branch('Matina')]))->assertSessionHasNoErrors();

        $this->assertSame(2, InventoryItem::where('name', 'Sea Salt')->count());
    }

    public function test_stock_in_changes_only_the_chosen_branch()
    {
        foreach (['Quirino', 'Matina'] as $name) {
            $this->as('controller')->post('/inventory-records', $this->payload(['branch_id' => $this->branch($name)]))->assertSessionHasNoErrors();
        }
        [$quirino, $matina] = InventoryItem::where('name', 'Sea Salt')->orderBy('id')->get();

        $this->as('staff')->post('/stock-in', ['inventory_item_id' => $quirino->id, 'quantity' => 5, 'unit_price' => 30])->assertSessionHasNoErrors();

        $this->assertEquals(17, $quirino->fresh()->qty_on_hand);
        $this->assertEquals(12, $matina->fresh()->qty_on_hand);
    }

    public function test_a_request_covers_one_branch()
    {
        $lines = fn (...$names) => ['items' => array_map(fn ($n) => ['inventory_item_id' => $this->item($n)->id, 'quantity' => 1], $names)];

        $this->as('staff')->post('/encoding', $lines('Jasmine Rice', 'Pork'))->assertSessionHasErrors('items');
        $this->as('staff')->post('/encoding', $lines('Chicken', 'Pork'))->assertSessionHasNoErrors();

        $this->assertSame('Quirino', InventoryRequest::latest('id')->first()->branchName());
    }

    public function test_the_branch_cannot_change_while_a_request_is_pending()
    {
        $pork = $this->item('Pork');
        $this->as('staff')->post('/encoding', ['items' => [['inventory_item_id' => $pork->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
        $data = $this->payload(['name' => $pork->name, 'branch_id' => $this->branch('Agdao')]);

        $this->as('controller')->put("/inventory-records/{$pork->id}", $data)->assertSessionHasErrors('branch_id');

        InventoryRequest::pending()->update(['status' => InventoryRequest::REJECTED]);
        $this->as('controller')->put("/inventory-records/{$pork->id}", $data)->assertSessionHasNoErrors();
        $this->assertSame('Agdao', $pork->fresh()->branch->name);
    }

    public function test_records_and_every_report_can_be_filtered_by_branch()
    {
        $id = $this->branch('Quirino');
        $this->as('controller')->get("/inventory-records?branch={$id}")->assertInertia(fn (AssertableInertia $p) => $p
            ->has('items.data', 3)->where('items.data.0.branch', 'Quirino'));

        foreach (['stock', 'movement', 'requests'] as $type) {
            $rows = $this->as('controller')->get("/reports?type={$type}&branch={$id}&from=2020-01-01&to=".now()->addDay()->toDateString())
                ->assertOk()->viewData('page')['props']['rows'];
            $this->assertNotEmpty($rows, $type);
            $this->assertSame(['Quirino'], array_values(array_unique(array_column($rows, 'branch'))), $type);
        }
    }
}
