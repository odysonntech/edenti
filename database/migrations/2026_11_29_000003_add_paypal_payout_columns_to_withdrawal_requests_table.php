<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdrawal_requests', function (Blueprint $table) {
            $table->string('payout_batch_id', 120)->nullable()->after('reference_id')->index();
            $table->string('payout_status', 40)->nullable()->after('payout_batch_id');
            $table->json('payout_response')->nullable()->after('payout_status');
        });
    }

    public function down(): void
    {
        Schema::table('withdrawal_requests', function (Blueprint $table) {
            $table->dropIndex(['payout_batch_id']);
            $table->dropColumn(['payout_batch_id', 'payout_status', 'payout_response']);
        });
    }
};
