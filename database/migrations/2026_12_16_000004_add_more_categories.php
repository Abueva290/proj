<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NAMES = ['Meat', 'Seafood', 'Beverages'];

    /** Adds the missing categories. Any that were already added by hand are left as they are. */
    public function up(): void
    {
        $existing = DB::table('categories')->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();

        foreach (self::NAMES as $name) {
            if (! in_array(mb_strtolower($name), $existing, true)) {
                DB::table('categories')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('categories')->whereIn('name', self::NAMES)
            ->whereNotIn('id', DB::table('inventory_items')->select('category_id'))->delete();
    }
};
