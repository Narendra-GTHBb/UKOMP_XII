<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('destination');
            $table->text('description');
            $table->text('itinerary');
            $table->date('departure_date');
            $table->date('return_date');
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('quota');
            $table->string('cover_image')->nullable();
            $table->string('meeting_point')->nullable();
            $table->time('meeting_time')->nullable();
            $table->text('bring_list')->nullable();
            $table->string('pic_name')->nullable();
            $table->string('pic_phone')->nullable();
            $table->string('whatsapp_group_link')->nullable();
            $table->enum('status', ['dibuka', 'berlangsung', 'selesai', 'dibatalkan'])->default('dibuka');
            $table->boolean('is_published')->default(false);
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_packages');
    }
};
