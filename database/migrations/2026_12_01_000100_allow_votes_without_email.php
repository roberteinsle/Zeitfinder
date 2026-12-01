<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Organizers can let people vote without an email address (per poll, off by default).
 * The unique index (poll_id, email) stays: PostgreSQL allows any number of NULLs in it,
 * so addresses are still unique per poll while votes without one are not limited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            $table->boolean('require_email')->default(true);
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Votes without an address cannot be kept when the column becomes required again.
        DB::table('participants')->whereNull('email')->delete();

        Schema::table('participants', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });

        Schema::table('polls', function (Blueprint $table) {
            $table->dropColumn('require_email');
        });
    }
};
