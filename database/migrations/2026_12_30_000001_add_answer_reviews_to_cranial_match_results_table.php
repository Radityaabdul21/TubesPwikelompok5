<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cranial_match_results', function (Blueprint $table): void {
            $table->json('answer_reviews')->nullable()->after('scores');
        });
    }

    public function down(): void
    {
        Schema::table('cranial_match_results', function (Blueprint $table): void {
            $table->dropColumn('answer_reviews');
        });
    }
};
