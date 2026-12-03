<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('likeable');
            $table->timestamps();

            $table->unique(['user_id', 'likeable_type', 'likeable_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('likes_count')->default(0)->after('sales_count');
        });

        Schema::table('product_items', function (Blueprint $table) {
            $table->unsignedInteger('likes_count')->default(0)->after('downloads_count');
        });
    }

    public function down(): void
    {
        Schema::table('product_items', function (Blueprint $table) {
            $table->dropColumn('likes_count');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('likes_count');
        });

        Schema::dropIfExists('likes');
    }
};
