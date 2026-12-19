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
    Schema::create('cards', function (Blueprint $table) {
        $table->id();
        $table->string('kode_saraf');      // Contoh: CN I
        $table->string('nama_saraf');      // Contoh: Olfactory
        $table->text('pertanyaan');        // Soal di kartu
        $table->string('pilihan_a')->nullable();
        $table->string('pilihan_b')->nullable();
        $table->string('pilihan_c')->nullable();
        $table->string('pilihan_d')->nullable();
        $table->string('jawaban_benar');   // Kunci jawaban
        $table->integer('poin')->default(10);
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cards');
    }
};
