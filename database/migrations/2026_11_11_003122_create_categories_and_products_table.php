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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0.00);
            $table->integer('items_count')->default(1); // ej: 200 items en el pack
            $table->string('type_label')->default('Sound'); // Sound, Music, Image, Video, Sample Pack
            $table->string('cover_image_path')->nullable(); // Imagen de portada
            $table->string('preview_file_path')->nullable(); // Archivo demo/preview reproducible
            $table->string('download_file_path'); // Archivo final entregable (.zip, etc)
            $table->string('disk')->default('local'); // 'local' (privado) o 'spaces' (DigitalOcean)
            $table->bigInteger('file_size_bytes')->nullable();
            $table->enum('status', ['published', 'draft', 'archived'])->default('published');
            $table->unsignedInteger('sales_count')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
