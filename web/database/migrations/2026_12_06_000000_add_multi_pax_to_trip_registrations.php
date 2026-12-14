<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Multi-pax: satu pendaftaran bisa berisi beberapa peserta.
     * Data peserta utama tetap di kolom lama; peserta tambahan disimpan
     * sebagai array terenkripsi (nama, NIK, nomor HP).
     */
    public function up(): void
    {
        Schema::table('trip_registrations', function (Blueprint $table) {
            $table->unsignedTinyInteger('pax_count')->default(1)->after('amount');
            $table->longText('passengers')->nullable()->after('pax_count');
        });
    }

    public function down(): void
    {
        Schema::table('trip_registrations', function (Blueprint $table) {
            $table->dropColumn(['pax_count', 'passengers']);
        });
    }
};
