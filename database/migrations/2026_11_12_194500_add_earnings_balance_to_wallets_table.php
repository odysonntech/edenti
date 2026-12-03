<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->decimal('earnings_balance', 12, 2)->default(0.00)->after('balance');
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->string('type', 50)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn('earnings_balance');
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->enum('type', ['deposit', 'purchase', 'sale_earnings', 'withdrawal', 'refund'])->change();
        });
    }
};
