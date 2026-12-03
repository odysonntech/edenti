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
        // 1. Sistema Dinámico de Notificaciones
        Schema::create('system_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40)->default('system'); // sale, claim, appeal, news, credits, system
            $table->string('title');
            $table->text('message');
            $table->string('action_url')->nullable();
            $table->string('icon', 50)->default('🔔');
            $table->timestamp('read_at')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
        });

        // 2. Módulo de Noticias y Novedades de la Plataforma
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // autor admin
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 60)->default('General');
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->string('cover_image_path')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();
        });

        // 3. Adjunto de evidencia para apelaciones / contra-notificaciones de derechos
        Schema::table('copyright_claims', function (Blueprint $table) {
            $table->string('counter_claim_evidence_path')->nullable()->after('counter_claim_submitted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('copyright_claims', function (Blueprint $table) {
            $table->dropColumn('counter_claim_evidence_path');
        });

        Schema::dropIfExists('news');
        Schema::dropIfExists('system_notifications');
    }
};
