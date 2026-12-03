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
        if (!Schema::hasColumn('product_items', 'price')) {
            Schema::table('product_items', function (Blueprint $table) {
                $table->decimal('price', 10, 2)->default(0.00)->after('description');
            });
        }

        Schema::table('purchases', function (Blueprint $table) {
            // Asegurar que buyer_id tenga su propio índice antes de eliminar el unique compuesto
            try {
                $table->index('buyer_id');
            } catch (\Exception $e) {}

            try {
                $table->dropUnique('purchases_buyer_id_product_id_unique');
            } catch (\Exception $e) {}

            if (!Schema::hasColumn('purchases', 'product_item_id')) {
                $table->foreignId('product_item_id')->nullable()->after('product_id')->constrained('product_items')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            if (Schema::hasColumn('purchases', 'product_item_id')) {
                $table->dropForeign(['product_item_id']);
                $table->dropColumn('product_item_id');
            }
            try {
                $table->unique(['buyer_id', 'product_id']);
            } catch (\Exception $e) {}
        });

        if (Schema::hasColumn('product_items', 'price')) {
            Schema::table('product_items', function (Blueprint $table) {
                $table->dropColumn('price');
            });
        }
    }
};
