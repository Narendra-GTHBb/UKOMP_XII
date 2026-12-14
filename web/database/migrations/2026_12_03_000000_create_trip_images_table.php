<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Galeri foto trip (selain cover utama).
     *
     * Migration ini aditif: tidak mengubah/menghapus kolom lama.
     * `trip_packages.cover_image` tetap menjadi foto utama untuk kartu
     * katalog dan thumbnail.
     */
    public function up(): void
    {
        Schema::create('trip_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_package_id')->constrained('trip_packages')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['trip_package_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_images');
    }
};
