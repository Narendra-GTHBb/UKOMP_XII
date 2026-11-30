<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_guides', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone');
            $table->string('specialist_area'); // Wilayah tugas / spesialisasi (misal: Bromo & Malang, Labuan Bajo, Lombok)
            $table->enum('status', ['tersedia', 'bertugas', 'cuti_nonaktif'])->default('tersedia');
            $table->string('license_number')->nullable(); // Nomor Lisensi Pramuwisata / HPI
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Tambah tour_guide_id ke trip_packages
        Schema::table('trip_packages', function (Blueprint $table) {
            $table->foreignId('tour_guide_id')->nullable()->after('category_id')->constrained('tour_guides')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('trip_packages', function (Blueprint $table) {
            $table->dropForeign(['tour_guide_id']);
            $table->dropColumn('tour_guide_id');
        });

        Schema::dropIfExists('tour_guides');
    }
};
