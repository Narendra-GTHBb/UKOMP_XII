package com.basecamp.app.data.remote

import java.net.URI

/**
 * Validasi URL backend agar build release tidak pernah mengirim bearer token
 * Sanctum lewat HTTP. Debug masih boleh HTTP untuk emulator/LAN.
 */
object BaseUrlPolicy {

    fun requireValid(raw: String, isDebug: Boolean): String {
        val value = raw.trim()

        require(value.isNotEmpty()) { "API base URL tidak boleh kosong." }
        require(value.endsWith("/")) { "API base URL harus diakhiri dengan '/'." }

        val uri = try {
            URI(value)
        } catch (error: Exception) {
            throw IllegalArgumentException("API base URL tidak valid: $raw", error)
        }

        val scheme = uri.scheme?.lowercase()
        require(scheme == "http" || scheme == "https") {
            "API base URL harus memakai skema http atau https."
        }
        require(!uri.host.isNullOrBlank()) { "API base URL harus memiliki host." }

        if (!isDebug) {
            require(scheme == "https") {
                "Build release mewajibkan HTTPS; HTTP hanya untuk debug lokal."
            }
        }

        return value
    }
}
