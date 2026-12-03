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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // Creador del cupón (admin o vendedor)
            $table->string('code')->unique();
            $table->string('name')->nullable();
            $table->enum('type', ['percentage', 'fixed'])->default('percentage'); // % o $ fijo
            $table->decimal('value', 10, 2);
            $table->decimal('min_spend', 10, 2)->nullable();
            $table->decimal('max_discount', 10, 2)->nullable(); // Tope máximo si es porcentaje
            $table->integer('usage_limit')->nullable(); // Cantidad total de usos permitidos
            $table->integer('usage_limit_per_user')->default(1); // Usos por usuario
            $table->integer('times_used')->default(0);
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete(); // Aplica a un producto específico
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete(); // Aplica a una categoría
            $table->dateTime('starts_at')->nullable(); // Programación: fecha inicio
            $table->dateTime('expires_at')->nullable(); // Programación: fecha expiración
            $table->boolean('is_active')->default(true); // Activar / desactivar manualmente
            $table->timestamps();
        });

        Schema::create('coupon_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('discount_amount', 10, 2);
            $table->timestamps();
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->after('product_id')->constrained('coupons')->nullOnDelete();
            $table->decimal('discount_amount', 10, 2)->default(0.00)->after('price_paid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropForeign(['coupon_id']);
            $table->dropColumn(['coupon_id', 'discount_amount']);
        });

        Schema::dropIfExists('coupon_usages');
        Schema::dropIfExists('coupons');
    }
};
