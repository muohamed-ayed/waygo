<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Support can answer a report with a picture or a voice note, not only with words. */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->string('reply_media_path', 255)->nullable()->after('photo_path');
            $table->string('reply_media_kind', 10)->nullable()->after('reply_media_path');
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropColumn(['reply_media_path', 'reply_media_kind']);
        });
    }
};
