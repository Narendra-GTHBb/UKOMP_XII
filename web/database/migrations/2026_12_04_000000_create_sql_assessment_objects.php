<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Objek SQL untuk kebutuhan penilaian keterampilan (UKK):
     * - tabel log perubahan status
     * - function fn_sisa_kuota()
     * - procedure sp_ringkasan_trip()
     * - trigger trg_trip_registration_status_log
     *
     * Objek procedure/function/trigger hanya dibuat di MySQL (production/lokal),
     * karena SQLite (dipakai test) tidak mendukung sintaks yang sama.
     */
    public function up(): void
    {
        Schema::create('registration_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_registration_id')
                ->constrained('trip_registrations')
                ->cascadeOnDelete();
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['trip_registration_id', 'created_at']);
        });

        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_trip_registration_status_log');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_ringkasan_trip');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_sisa_kuota');

        DB::unprepared(<<<'SQL'
CREATE FUNCTION fn_sisa_kuota(p_trip_id INT) RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_quota INT DEFAULT 0;
    DECLARE v_used INT DEFAULT 0;

    SELECT quota INTO v_quota FROM trip_packages WHERE id = p_trip_id;

    SELECT COUNT(*) INTO v_used
    FROM trip_registrations
    WHERE trip_package_id = p_trip_id
      AND (
          status = 'terdaftar'
          OR (
              status = 'menunggu_bayar'
              AND (expires_at IS NULL OR expires_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE))
          )
      );

    RETURN GREATEST(COALESCE(v_quota, 0) - v_used, 0);
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_ringkasan_trip(IN p_trip_id INT)
BEGIN
    SELECT
        t.id,
        t.title,
        t.quota,
        (SELECT COUNT(*) FROM trip_registrations r
            WHERE r.trip_package_id = t.id AND r.status = 'terdaftar') AS peserta_lunas,
        (SELECT COUNT(*) FROM trip_registrations r
            WHERE r.trip_package_id = t.id AND r.status = 'menunggu_bayar') AS menunggu_bayar,
        (SELECT COUNT(*) FROM trip_registrations r
            WHERE r.trip_package_id = t.id AND r.status = 'dibatalkan') AS dibatalkan,
        fn_sisa_kuota(t.id) AS sisa_kuota
    FROM trip_packages t
    WHERE t.id = p_trip_id;
END
SQL);

        DB::unprepared(<<<'SQL'
CREATE TRIGGER trg_trip_registration_status_log
AFTER UPDATE ON trip_registrations
FOR EACH ROW
BEGIN
    IF OLD.status <> NEW.status THEN
        INSERT INTO registration_status_logs
            (trip_registration_id, old_status, new_status, created_at)
        VALUES
            (OLD.id, OLD.status, NEW.status, NOW());
    END IF;
END
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_trip_registration_status_log');
            DB::unprepared('DROP PROCEDURE IF EXISTS sp_ringkasan_trip');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_sisa_kuota');
        }

        Schema::dropIfExists('registration_status_logs');
    }
};
