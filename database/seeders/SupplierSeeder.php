<?php

namespace Database\Seeders;

use App\Models\StockTransaction;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

/** Made-up suppliers for the demo. Replace them with the branch's real ones. */
class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Dry Goods', 'Meat', 'Produce'] as $type) {
            Supplier::firstOrCreate(['name' => "Sample {$type} Supplier"], ['contact_person' => 'Sample Contact', 'phone' => '0900 000 0000', 'address' => 'Davao City']);
        }

        StockTransaction::where('type', StockTransaction::STOCK_IN)->where('notes', 'Supplier delivery')->whereNull('supplier_id')
            ->update(['supplier_id' => Supplier::where('name', 'Sample Dry Goods Supplier')->value('id')]);
    }
}
