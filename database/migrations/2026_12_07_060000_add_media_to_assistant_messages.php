<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A voice note or a photo stays in the conversation: the record keeps where it was stored. */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('assistant_messages', function (Blueprint $table) {
            $table->string('media_url', 255)->nullable()->after('text');
            $table->string('media_kind', 10)->nullable()->after('media_url');
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('assistant_messages', function (Blueprint $table) {
            $table->dropColumn(['media_url', 'media_kind']);
        });
    }
};
