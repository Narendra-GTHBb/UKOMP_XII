<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_code')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('trip_package_id')->constrained('trip_packages')->cascadeOnDelete();
            $table->string('participant_name');
            $table->text('nik'); // Terenkripsi cast 'encrypted'
            $table->string('phone');
            $table->string('emergency_name');
            $table->string('emergency_phone');
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['menunggu_bayar', 'terdaftar', 'dibatalkan', 'kadaluarsa'])->default('menunggu_bayar');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->enum('refund_status', ['perlu_refund', 'sudah_refund'])->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();

            $table->index(['trip_package_id', 'status']);
            $table->index(['user_id', 'trip_package_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_registrations');
    }
};
