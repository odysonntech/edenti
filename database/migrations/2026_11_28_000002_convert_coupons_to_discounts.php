<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->enum('type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('value', 10, 2);
            $table->decimal('min_spend', 10, 2)->nullable();
            $table->decimal('max_discount', 10, 2)->nullable();
            $table->integer('usage_limit')->nullable();
            $table->integer('usage_limit_per_user')->nullable();
            $table->integer('times_used')->default(0);
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('applies_to', 20)->default('all'); // 'all', 'library_only', 'items_only'
            $table->foreignId('product_item_id')->nullable()->constrained('product_items')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('discount_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discount_id')->constrained('discounts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('discount_amount', 10, 2);
            $table->timestamps();
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->foreignId('discount_id')->nullable()->after('product_item_id')->constrained('discounts')->nullOnDelete();
        });

        // Migrar registros previos de cupones a descuentos automáticos si existieran
        if (Schema::hasTable('coupons')) {
            $oldCoupons = DB::table('coupons')->get();
            foreach ($oldCoupons as $old) {
                DB::table('discounts')->insert([
                    'id' => $old->id,
                    'user_id' => $old->user_id,
                    'name' => $old->name ?: 'Descuento promocional',
                    'type' => $old->type,
                    'value' => $old->value,
                    'min_spend' => $old->min_spend,
                    'max_discount' => $old->max_discount,
                    'usage_limit' => $old->usage_limit,
                    'usage_limit_per_user' => $old->usage_limit_per_user,
                    'times_used' => $old->times_used,
                    'product_id' => $old->product_id,
                    'applies_to' => $old->applies_to ?? 'all',
                    'product_item_id' => $old->product_item_id ?? null,
                    'category_id' => $old->category_id,
                    'starts_at' => $old->starts_at,
                    'expires_at' => $old->expires_at,
                    'is_active' => $old->is_active,
                    'created_at' => $old->created_at,
                    'updated_at' => $old->updated_at,
                ]);
            }

            if (Schema::hasTable('coupon_usages')) {
                $oldUsages = DB::table('coupon_usages')->get();
                foreach ($oldUsages as $usage) {
                    DB::table('discount_usages')->insert([
                        'id' => $usage->id,
                        'discount_id' => $usage->coupon_id,
                        'user_id' => $usage->user_id,
                        'purchase_id' => $usage->purchase_id,
                        'discount_amount' => $usage->discount_amount,
                        'created_at' => $usage->created_at,
                        'updated_at' => $usage->updated_at,
                    ]);
                }
            }

            if (Schema::hasColumn('purchases', 'coupon_id')) {
                DB::table('purchases')
                    ->whereNotNull('coupon_id')
                    ->update(['discount_id' => DB::raw('coupon_id')]);

                Schema::table('purchases', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('coupon_id');
                });
            }

            Schema::dropIfExists('coupon_usages');
            Schema::dropIfExists('coupons');
        }
    }

    public function down(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code')->unique();
            $table->string('name')->nullable();
            $table->enum('type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('value', 10, 2);
            $table->decimal('min_spend', 10, 2)->nullable();
            $table->decimal('max_discount', 10, 2)->nullable();
            $table->integer('usage_limit')->nullable();
            $table->integer('usage_limit_per_user')->default(1);
            $table->integer('times_used')->default(0);
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('applies_to', 20)->default('all');
            $table->foreignId('product_item_id')->nullable()->constrained('product_items')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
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
            $table->dropConstrainedForeignId('discount_id');
        });

        Schema::dropIfExists('discount_usages');
        Schema::dropIfExists('discounts');
    }
};
