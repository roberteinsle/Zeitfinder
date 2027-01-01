<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A single row (id = 1), edited in the admin area.
        Schema::create('registration_settings', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 20)->default('invite');
            $table->string('host_name', 80)->nullable();
            $table->timestampsTz();
        });

        DB::table('registration_settings')->insert(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);

        // One row per address; deleted when the invitation is accepted.
        Schema::create('invitation_requests', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 60);
            $table->string('last_name', 60);
            $table->string('email')->unique();
            $table->string('phone', 50)->nullable();
            $table->string('message', 1000);
            $table->string('status', 20)->default('pending')->index();
            $table->char('token_hash', 64)->nullable()->unique();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('requested_at');
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_requests');
        Schema::dropIfExists('registration_settings');
    }
};
