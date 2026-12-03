<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('cover_photo')->nullable()->after('avatar');
            $table->string('headline')->nullable()->after('cover_photo'); // Profesión o título (ej. "Motion Designer", "Audio Engineer")
            $table->string('location')->nullable()->after('headline');
            $table->string('website')->nullable()->after('location');
            $table->string('instagram_handle')->nullable()->after('website');
            $table->string('twitter_handle')->nullable()->after('instagram_handle');
            $table->boolean('is_verified')->default(false)->after('twitter_handle');
            $table->timestamp('verified_at')->nullable()->after('is_verified');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'cover_photo',
                'headline',
                'location',
                'website',
                'instagram_handle',
                'twitter_handle',
                'is_verified',
                'verified_at',
            ]);
        });
    }
};
