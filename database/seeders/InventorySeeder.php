<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Category;
use App\Models\InventoryItem;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect(['Dry Goods', 'Poultry', 'Condiments', 'Produce', 'Meat'])
            ->mapWithKeys(fn ($name) => [$name => Category::firstOrCreate(['name' => $name])]);

        $branches = Branch::pluck('id', 'name');

        $items = [
            ['Jasmine Rice', 'Dry Goods', 40, 'kg', 15, 52, 'Dry Storage - Shelf A', 'Agdao'],
            ['Chicken Breast', 'Poultry', 6, 'kg', 10, 210, 'Freezer 1', 'Quirino'],
            ['Pork', 'Meat', 3, 'kg', 8, 320, 'Freezer 1', 'Quirino'],
            ['Cooking Oil', 'Condiments', 18, 'L', 8, 95, 'Dry Storage - Shelf B', 'Agdao'],
            ['Fresh Lemongrass', 'Produce', 0, 'kg', 5, 80, 'Chiller 1', 'Matina'],
            ['Fresh Tomatoes', 'Produce', 4, 'kg', 6, 90, 'Chiller 1', 'Quirino'],
            ['Lettuce', 'Produce', 2, 'kg', 5, 180, 'Chiller 1', 'Matina'],
            ['Coconut Milk', 'Condiments', 22, 'cans', 10, 48, 'Dry Storage - Shelf B', 'Agdao'],
        ];

        foreach ($items as [$name, $category, $qty, $unit, $reorder, $price, $location, $branch]) {
            InventoryItem::updateOrCreate(
                ['name' => $name],
                [
                    'category_id' => $categories[$category]->id,
                    'branch_id' => $branches[$branch],
                    'location' => $location,
                    'unit_price' => $price,
                    'qty_on_hand' => $qty,
                    'unit' => $unit,
                    'reorder_level' => $reorder,
                ],
            );
        }
    }
}
