<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_interactions')) {
            Schema::create('user_interactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('session_id', 100)->nullable()->index();
                $table->string('interactable_type', 120);
                $table->unsignedBigInteger('interactable_id');
                $table->string('event', 32);
                $table->decimal('weight', 5, 2)->default(1.00);
                $table->unsignedBigInteger('category_id')->nullable()->index();
                $table->unsignedBigInteger('subcategory_id')->nullable();
                $table->unsignedBigInteger('creator_id')->nullable()->index();
                $table->string('type_label', 60)->nullable();
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();

                $table->index(['user_id', 'created_at']);
                $table->index(['session_id', 'created_at']);
                $table->index(['interactable_type', 'interactable_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_interactions');
    }
};
