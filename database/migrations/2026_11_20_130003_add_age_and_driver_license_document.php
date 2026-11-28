<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'date_of_birth')) $table->date('date_of_birth')->nullable();
            if (!Schema::hasColumn('users', 'license_document_path')) $table->string('license_document_path')->nullable();
        });

        DB::table('users')->where('role', 'driver')->update(['verification_status' => 'pending', 'is_online' => false]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['date_of_birth', 'license_document_path'] as $column) {
                if (Schema::hasColumn('users', $column)) $table->dropColumn($column);
            }
        });
    }
};
