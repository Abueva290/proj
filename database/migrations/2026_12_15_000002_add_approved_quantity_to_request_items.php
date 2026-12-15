<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_request_items', function (Blueprint $table) {
            $table->decimal('quantity_approved', 10, 2)->nullable()->after('quantity_requested');
        });

        // Requests approved before this change were always approved in full.
        DB::table('inventory_request_items')
            ->whereIn('inventory_request_id', DB::table('inventory_requests')->where('status', 'approved')->select('id'))
            ->update(['quantity_approved' => DB::raw('quantity_requested')]);
    }

    public function down(): void
    {
        Schema::table('inventory_request_items', fn (Blueprint $table) => $table->dropColumn('quantity_approved'));
    }
};