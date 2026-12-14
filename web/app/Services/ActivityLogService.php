<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\TripRegistration;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pencatat jejak aktivitas (audit trail) untuk aksi penting di panel admin
 * dan perubahan status pembayaran.
 *
 * Kegagalan menulis log tidak boleh menggagalkan aksi bisnis, sehingga
 * semua error ditangkap dan hanya ditulis ke file log aplikasi.
 */
class ActivityLogService
{
    /**
     * Daftar action yang dipakai (dipakai untuk filter di halaman log admin).
     *
     * @var array<string, string>
     */
    public const ACTIONS = [
        'admin.login' => 'Admin masuk',
        'admin.logout' => 'Admin keluar',
        'admin.profile_updated' => 'Profil admin diperbarui',
        'admin.password_changed' => 'Password admin diubah',
        'trip.created' => 'Trip dibuat',
        'trip.updated' => 'Trip diperbarui',
        'trip.status_changed' => 'Status trip diubah',
        'trip.deleted' => 'Trip dihapus',
        'trip.duplicated' => 'Batch trip diduplikasi',
        'trip.images_added' => 'Foto galeri ditambah',
        'trip.image_deleted' => 'Foto galeri dihapus',
        'category.created' => 'Kategori dibuat',
        'category.updated' => 'Kategori diperbarui',
        'category.deleted' => 'Kategori dihapus',
        'announcement.created' => 'Pengumuman dibuat',
        'announcement.updated' => 'Pengumuman diperbarui',
        'announcement.deleted' => 'Pengumuman dihapus',
        'registration.created' => 'Pendaftaran dibuat admin',
        'registration.updated' => 'Data peserta diperbarui',
        'registration.refunded' => 'Refund dicatat',
        'registration.cancelled' => 'Pendaftaran dibatalkan',
        'registration.paid' => 'Pembayaran lunas',
        'registration.expired' => 'Pendaftaran kedaluwarsa',
        'guide.created' => 'Tour guide dibuat',
        'guide.updated' => 'Tour guide diperbarui',
        'guide.deleted' => 'Tour guide dihapus',
        'user.status_toggled' => 'Status akun diubah',
    ];

    /**
     * Simpan satu baris log aktivitas.
     *
     * @param  string  $action  Salah satu kunci pada self::ACTIONS.
     * @param  string  $description  Kalimat penjelas dalam Bahasa Indonesia.
     * @param  TripRegistration|int|null  $registration  Pendaftaran terkait (opsional).
     * @param  int|null  $actorId  ID user pelaku; default user yang sedang login.
     */
    public function record(
        string $action,
        string $description,
        TripRegistration|int|null $registration = null,
        ?int $actorId = null,
    ): ?ActivityLog {
        try {
            $registrationId = $registration instanceof TripRegistration
                ? $registration->getKey()
                : $registration;

            return ActivityLog::create([
                'user_id' => $actorId ?? Auth::id(),
                'trip_registration_id' => $registrationId,
                'action' => $action,
                'description' => $description,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Gagal menulis activity log', [
                'action' => $action,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Label ramah untuk sebuah action.
     */
    public static function label(?string $action): string
    {
        if ($action === null) {
            return '-';
        }

        return self::ACTIONS[$action] ?? $action;
    }
}
