<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('saved_items')) {
            Schema::create('saved_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_item_id')->constrained('product_items')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'product_item_id']);
            });
        }

        if (! Schema::hasColumn('products', 'saves_count')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedInteger('saves_count')->default(0)->after('likes_count');
            });

            if (Schema::hasTable('saved_products')) {
                $counts = DB::table('saved_products')
                    ->select('product_id', DB::raw('COUNT(*) as total'))
                    ->groupBy('product_id')
                    ->get();

                foreach ($counts as $row) {
                    DB::table('products')
                        ->where('id', $row->product_id)
                        ->update(['saves_count' => (int) $row->total]);
                }
            }
        }

        if (! Schema::hasColumn('product_items', 'saves_count')) {
            Schema::table('product_items', function (Blueprint $table) {
                $table->unsignedInteger('saves_count')->default(0)->after('likes_count');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('product_items', 'saves_count')) {
            Schema::table('product_items', function (Blueprint $table) {
                $table->dropColumn('saves_count');
            });
        }

        if (Schema::hasColumn('products', 'saves_count')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('saves_count');
            });
        }

        Schema::dropIfExists('saved_items');
    }
};
