<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tandai profil yang sudah dilengkapi lewat APK.
     *
     * User lama dianggap sudah lengkap agar tidak dipaksa mengisi ulang.
     * User baru dari OTP/Google APK dibuat dengan nilai null.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('profile_completed_at')->nullable()->after('is_active');
            $table->timestamp('terms_accepted_at')->nullable()->after('profile_completed_at');
        });

        DB::table('users')
            ->whereNull('profile_completed_at')
            ->update(['profile_completed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['profile_completed_at', 'terms_accepted_at']);
        });
    }
};
