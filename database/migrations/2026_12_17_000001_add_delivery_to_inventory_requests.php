<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_requests', function (Blueprint $table) {
            $table->foreignId('received_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable()->after('received_by');
        });

        // Requests approved before deliveries existed already added their stock, so they must not be received again.
        foreach (DB::table('inventory_requests')->where('status', 'approved')->get(['id', 'reviewed_at']) as $request) {
            $at = $request->reviewed_at ?? now();
            DB::table('inventory_requests')->where('id', $request->id)->update(['status' => 'received', 'received_at' => $at]);
            DB::table('request_status_logs')->insert([
                'inventory_request_id' => $request->id,
                'from_status' => 'approved',
                'to_status' => 'received',
                'remarks' => 'Stock was added on approval, before delivery tracking.',
                'created_at' => $at,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('inventory_requests')->where('status', 'received')->update(['status' => 'approved']);
        Schema::table('inventory_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('received_by');
            $table->dropColumn('received_at');
        });
    }
};
