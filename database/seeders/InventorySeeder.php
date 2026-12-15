<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\InventoryItem;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect(['Dry Goods', 'Poultry', 'Condiments', 'Produce'])
            ->mapWithKeys(fn ($name) => [$name => Category::firstOrCreate(['name' => $name])]);

        $items = [
            ['Jasmine Rice', 'Dry Goods', 40, 'kg', 15, 52, 'Dry Storage - Shelf A'],
            ['Chicken Breast', 'Poultry', 6, 'kg', 10, 210, 'Freezer 1'],
            ['Pork', 'Poultry', 3, 'kg', 8, 320, 'Freezer 1'],
            ['Cooking Oil', 'Condiments', 18, 'L', 8, 95, 'Dry Storage - Shelf B'],
            ['Fresh Lemongrass', 'Produce', 0, 'kg', 5, 80, 'Chiller 1'],
            ['Fresh Tomatoes', 'Produce', 4, 'kg', 6, 90, 'Chiller 1'],
            ['Lettuce', 'Produce', 2, 'kg', 5, 180, 'Chiller 1'],
            ['Coconut Milk', 'Condiments', 22, 'cans', 10, 48, 'Dry Storage - Shelf B'],
        ];

        foreach ($items as [$name, $category, $qty, $unit, $reorder, $price, $location]) {
            InventoryItem::updateOrCreate(
                ['name' => $name],
                [
                    'category_id' => $categories[$category]->id,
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
