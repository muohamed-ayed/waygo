<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a village row is a station or only a village.
 *
 * The governorate has 119 villages but 47 local units, and a village station exists where a
 * local unit sits. The row is set from the researched local-unit list, never guessed, so a
 * screen can say "47 village stations" and mean it.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasColumn('stations', 'serves_local_unit')) {
            Schema::table('stations', function (Blueprint $table) {
                $table->boolean('serves_local_unit')->default(false)->after('is_unconfirmed');
            });
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        if (Schema::hasColumn('stations', 'serves_local_unit')) {
            Schema::table('stations', function (Blueprint $table) {
                $table->dropColumn('serves_local_unit');
            });
        }
    }
};
