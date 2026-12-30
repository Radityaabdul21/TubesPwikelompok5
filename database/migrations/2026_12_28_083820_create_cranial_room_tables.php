<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cranial_rooms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 6)->unique();
            $table->json('state');
            $table->timestamps();
        });
        Schema::create('cranial_room_members', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('cranial_room_id')->constrained()->cascadeOnDelete();
            $table->string('name', 24);
            $table->unsignedTinyInteger('slot');
            $table->string('token_hash', 64)->unique();
            $table->timestamps();
            $table->unique(['cranial_room_id', 'slot']);
        });
        Schema::create('cranial_room_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('cranial_room_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('cranial_room_member_id')->constrained()->cascadeOnDelete();
            $table->string('action_id', 80);
            $table->string('fingerprint', 64);
            $table->json('response');
            $table->timestamps();
            $table->unique(['cranial_room_member_id', 'action_id'], 'cranial_receipt_member_action_unique');
        });
        Schema::create('cranial_match_results', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('cranial_room_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('match_index');
            $table->uuid('winner_player_id')->nullable();
            $table->json('scores');
            $table->timestamps();
            $table->unique(['cranial_room_id', 'match_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cranial_match_results');
        Schema::dropIfExists('cranial_room_receipts');
        Schema::dropIfExists('cranial_room_members');
        Schema::dropIfExists('cranial_rooms');
    }
};
