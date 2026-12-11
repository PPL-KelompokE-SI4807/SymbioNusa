<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->tinyInteger('rating_mutu')->nullable()->after('rating');
            $table->tinyInteger('rating_ketepatan')->nullable()->after('rating_mutu');
            $table->tinyInteger('rating_komunikasi')->nullable()->after('rating_ketepatan');
            $table->timestamp('dibuat_pada', 6)->nullable()->after('komentar');
            $table->timestamp('diubah_pada', 6)->nullable()->after('dibuat_pada');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropColumn([
                'rating_mutu',
                'rating_ketepatan',
                'rating_komunikasi',
                'dibuat_pada',
                'diubah_pada',
            ]);
        });
    }
};
