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
        Schema::table('coupons', function (Blueprint $table) {
            $table->string('applies_to', 20)->default('all')->after('product_id'); // 'all', 'library_only', 'items_only'
            $table->foreignId('product_item_id')->nullable()->after('applies_to')->constrained('product_items')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropForeign(['product_item_id']);
            $table->dropColumn(['applies_to', 'product_item_id']);
        });
    }
};
