<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A report is a conversation: every answer keeps its own words and its own picture or voice note. */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::create('support_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('role', 10);
            $table->text('body')->nullable();
            $table->string('media_path', 255)->nullable();
            $table->string('media_kind', 10)->nullable();
            $table->timestamps();
            $table->index(['support_ticket_id', 'id']);
        });

        // The answers already on the tickets become the first turns of their threads.
        foreach (DB::table('support_tickets')->whereNotNull('admin_reply')->get() as $ticket) {
            DB::table('support_replies')->insert([
                'support_ticket_id' => $ticket->id,
                'author_id' => null,
                'role' => 'admin',
                'body' => $ticket->admin_reply,
                'media_path' => $ticket->reply_media_path ?? null,
                'media_kind' => $ticket->reply_media_kind ?? null,
                'created_at' => $ticket->replied_at ?? $ticket->updated_at ?? now(),
                'updated_at' => $ticket->replied_at ?? $ticket->updated_at ?? now(),
            ]);
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('support_replies');
    }
};
