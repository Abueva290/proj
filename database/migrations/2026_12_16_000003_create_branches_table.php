<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        foreach (['Agdao', 'Matina', 'Quirino'] as $name) {
            DB::table('branches')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('category_id')->constrained()->restrictOnDelete();
        });

        // Items saved before branches existed start in Agdao. The Controller can move them in Inventory Records.
        DB::table('inventory_items')->update(['branch_id' => DB::table('branches')->where('name', 'Agdao')->value('id')]);
    }

    public function down(): void
    {
        Schema::table('inventory_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('branch_id'));
        Schema::dropIfExists('branches');
    }
};
