<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_requests', function (Blueprint $table) {
            $table->text('controller_remarks')->nullable()->after('rejection_reason');
            $table->unsignedBigInteger('resubmitted_from_id')->nullable()->index()->after('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_requests', function (Blueprint $table) {
            $table->dropIndex(['resubmitted_from_id']);
            $table->dropColumn(['controller_remarks', 'resubmitted_from_id']);
        });
    }
};
