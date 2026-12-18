<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The assistant keeps a record of the conversation: one row per turn, per rider. */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::create('assistant_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 12);
            $table->text('text');
            $table->json('places')->nullable();
            $table->string('source', 20)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'id']);
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('assistant_messages');
    }
};
