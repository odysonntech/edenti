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
        // Modificaciones a la tabla products para permitir librerías basadas en ítems y moderación
        Schema::table('products', function (Blueprint $table) {
            $table->string('download_file_path')->nullable()->change();
            $table->text('moderation_reason')->nullable()->after('status');
            $table->foreignId('moderated_by')->nullable()->after('moderation_reason')->constrained('users')->nullOnDelete();
        });

        // Tabla de ítems individuales pertenecientes a una librería / pack
        Schema::create('product_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('title');
            $table->string('type_label')->default('Item'); // ej. Audio WAV, Loop, Stems, Preset, Plantilla
            $table->text('description')->nullable();
            $table->string('file_path'); // Archivo individual (RAR, ZIP, WAV, MP3, MP4, etc.)
            $table->string('file_name')->nullable();
            $table->bigInteger('file_size_bytes')->nullable();
            $table->string('disk')->default('local'); // local o spaces
            $table->string('preview_file_path')->nullable(); // Demo o preview reproducible
            $table->integer('duration_seconds')->nullable();
            $table->integer('order')->default(0);
            $table->string('status')->default('published'); // published, hidden, blocked
            $table->text('moderation_reason')->nullable();
            $table->unsignedInteger('downloads_count')->default(0);
            $table->timestamps();
        });

        // Tabla de Reclamaciones de Derechos (DMCA / Copyright estilo YouTube, Spotify, Beatstars)
        Schema::create('copyright_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Usuario que reporta (opcional)
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete(); // Librería reclamada
            $table->foreignId('product_item_id')->nullable()->constrained('product_items')->cascadeOnDelete(); // Ítem específico si aplica
            $table->string('claimant_name');
            $table->string('claimant_email');
            $table->string('claimant_type')->default('owner'); // owner, author, exclusive_licensee, legal_representative
            $table->string('claimant_company')->nullable();
            $table->string('original_work_title');
            $table->string('original_work_url'); // Enlace de prueba (Spotify, YouTube, Beatstars, etc.)
            $table->string('infringement_type')->default('unauthorized_sample'); // unauthorized_sample, audio_theft, artwork_theft, full_copy, trademark, other
            $table->text('description'); // Detalles de la infracción y marcas de tiempo
            $table->string('evidence_file_path')->nullable(); // Certificado, documento legal o registro ISRC
            $table->string('signature'); // Firma electrónica legal
            $table->boolean('good_faith_confirmed')->default(true); // Declaración bajo juramento
            $table->string('status')->default('pending'); // pending, under_review, upheld, rejected, counter_claimed
            $table->text('admin_notes')->nullable();
            $table->string('resolution_action')->nullable(); // blocked_library, blocked_item, rejected, dismissed
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('counter_claim_text')->nullable();
            $table->timestamp('counter_claim_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('copyright_claims');
        Schema::dropIfExists('product_items');

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['moderated_by']);
            $table->dropColumn(['moderated_by', 'moderation_reason']);
        });
    }
};
