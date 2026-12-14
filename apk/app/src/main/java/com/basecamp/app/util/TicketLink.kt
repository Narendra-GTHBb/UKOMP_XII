package com.basecamp.app.util

/**
 * Penyusun URL verifikasi e-tiket untuk QR check-in.
 *
 * Backend mengirim `ticket_verify_path` (mis. "/t/OT-20260101-0001?sig=ab12...").
 * APK menempelkan path itu ke host API yang sedang dipakai, sehingga QR tetap
 * bisa dibuka dari emulator (10.0.2.2), HP fisik (IP LAN), maupun domain produksi.
 *
 * Tanda tangan (sig) tetap dibuat di server; tidak ada HMAC di sisi aplikasi.
 */
object TicketLink {

    /**
     * Ambil skema + host + port dari base URL API.
     * Contoh: "http://10.0.2.2:8765/api/" -> "http://10.0.2.2:8765"
     */
    fun apiRoot(baseApiUrl: String?): String? {
        val raw = baseApiUrl?.trim().orEmpty()
        if (raw.isEmpty()) return null

        return try {
            val uri = java.net.URI(raw)
            val scheme = uri.scheme?.takeIf { it.isNotBlank() } ?: return null
            val host = uri.host?.takeIf { it.isNotBlank() } ?: return null
            val port = if (uri.port > 0) ":${uri.port}" else ""

            "$scheme://$host$port"
        } catch (_: Exception) {
            null
        }
    }

    /**
     * Gabungkan root API dengan path verifikasi tiket menjadi URL absolut.
     *
     * @return null bila path kosong atau base URL tidak valid, sehingga pemanggil
     *         bisa menampilkan fallback (kode registrasi) tanpa crash.
     */
    fun absoluteUrl(baseApiUrl: String?, path: String?): String? {
        val cleanPath = path?.trim().orEmpty()
        if (cleanPath.isEmpty()) return null

        val root = apiRoot(baseApiUrl) ?: return null

        return root.trimEnd('/') + "/" + cleanPath.trimStart('/')
    }
}
