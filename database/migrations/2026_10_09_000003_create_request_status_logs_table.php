<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_request_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['inventory_request_id', 'created_at']);
        });

        foreach (DB::table('inventory_requests')->orderBy('id')->get() as $request) {
            DB::table('request_status_logs')->insert([
                'inventory_request_id' => $request->id,
                'from_status' => null,
                'to_status' => 'pending',
                'user_id' => $request->requested_by,
                'remarks' => null,
                'created_at' => $request->created_at,
            ]);

            if ($request->status !== 'pending') {
                DB::table('request_status_logs')->insert([
                    'inventory_request_id' => $request->id,
                    'from_status' => 'pending',
                    'to_status' => $request->status,
                    'user_id' => $request->reviewed_by,
                    'remarks' => $request->rejection_reason,
                    'created_at' => $request->reviewed_at ?? $request->updated_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('request_status_logs');
    }
};
