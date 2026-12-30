<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cranial_learning_notes', function (Blueprint $table): void {
            $table->unsignedTinyInteger('nerve_number')->primary();
            $table->text('explanation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cranial_learning_notes');
    }
};
