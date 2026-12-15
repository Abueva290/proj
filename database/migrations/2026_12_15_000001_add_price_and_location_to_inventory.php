<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->string('location', 100)->nullable()->after('category_id');
            $table->decimal('unit_price', 10, 2)->default(0)->after('unit');
        });

        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->decimal('unit_price', 10, 2)->nullable()->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('stock_transactions', fn (Blueprint $table) => $table->dropColumn('unit_price'));
        Schema::table('inventory_items', fn (Blueprint $table) => $table->dropColumn(['location', 'unit_price']));
    }
};