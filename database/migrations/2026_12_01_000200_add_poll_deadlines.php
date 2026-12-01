<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Organizers can close a poll by hand or set a deadline. After closing, everybody with an
 * address gets a results mail: right away when closed by hand, after a delay at the deadline.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            $table->timestampTz('closes_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->timestampTz('results_mail_due_at')->nullable();
            $table->timestampTz('results_mailed_at')->nullable();

            $table->index(['status', 'closes_at']);
            $table->index(['status', 'results_mail_due_at']);
        });
    }

    public function down(): void
    {
        // Closed polls without a final date become open again.
        DB::table('polls')->where('status', 'closed')->update(['status' => 'open']);

        Schema::table('polls', function (Blueprint $table) {
            $table->dropIndex(['status', 'closes_at']);
            $table->dropIndex(['status', 'results_mail_due_at']);
            $table->dropColumn(['closes_at', 'closed_at', 'results_mail_due_at', 'results_mailed_at']);
        });
    }
};
