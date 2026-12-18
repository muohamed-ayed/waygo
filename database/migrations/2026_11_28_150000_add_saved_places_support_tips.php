<?php
/** Migration: creates saved places, support tickets and tips. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('saved_places')) {
            Schema::create('saved_places', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('label', 60);
                $table->string('icon', 30)->default('fa-location-dot');
                $table->string('address', 190)->nullable();
                $table->decimal('lat', 10, 7);
                $table->decimal('lng', 10, 7);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('support_tickets')) {
            Schema::create('support_tickets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('ride_id')->nullable();
                $table->string('category', 30)->default('other');
                $table->string('subject', 120);
                $table->text('message');
                $table->string('status', 20)->default('open');
                $table->text('admin_reply')->nullable();
                $table->timestamp('replied_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('rides', function (Blueprint $table) {
            if (! Schema::hasColumn('rides', 'tip_egp')) {
                $table->decimal('tip_egp', 8, 2)->default(0);
            }
            if (! Schema::hasColumn('rides', 'cancel_reason')) {
                $table->string('cancel_reason', 60)->nullable();
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('saved_places');
    }
};
