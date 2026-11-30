<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_google_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('google_id')->unique();
            $table->string('name');
            $table->string('avatar')->nullable();
            $table->string('registration_token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_google_registrations');
    }
};
