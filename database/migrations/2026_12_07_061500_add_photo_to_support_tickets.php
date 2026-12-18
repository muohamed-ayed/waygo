<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A rider can send a picture with a report, and the admin sees it with the ticket. */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->string('photo_path', 255)->nullable()->after('message');
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });
    }
};
