<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cranial_match_results', function (Blueprint $table): void {
            $table->unsignedBigInteger('duration_ms')->nullable();
            $table->json('scanned_materials')->nullable();
            $table->boolean('leaderboard_hidden')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('cranial_match_results', function (Blueprint $table): void {
            $table->dropColumn(['duration_ms', 'scanned_materials', 'leaderboard_hidden']);
        });
    }
};
