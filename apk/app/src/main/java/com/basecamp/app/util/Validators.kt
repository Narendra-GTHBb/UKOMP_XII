package com.basecamp.app.util

/**
 * Aturan validasi yang sama dengan server.
 * Dipakai di form agar pengguna mendapat pesan lebih cepat.
 */
object Validators {
    private val NAME_PATTERN = Regex("^[\\p{L}\\p{M} .'\\-]+$")
    private val PHONE_PATTERN = Regex("^08[0-9]{8,13}$")

    fun isValidPersonName(value: String): Boolean {
        val name = value.trim()
        return name.length in 2..120 &&
            !name.any(Char::isDigit) &&
            NAME_PATTERN.matches(name)
    }

    fun normalizePhone(value: String?): String? {
        if (value.isNullOrBlank()) return null
        val digits = value.filter(Char::isDigit)
        if (digits.isEmpty()) return null
        return when {
            digits.startsWith("62") -> "0" + digits.removePrefix("62")
            digits.startsWith("8") -> "0$digits"
            else -> digits
        }
    }

    fun isValidIndonesianPhone(value: String?): Boolean {
        val normalized = normalizePhone(value) ?: return false
        return PHONE_PATTERN.matches(normalized)
    }

    data class PasswordPolicy(
        val minLength: Boolean,
        val hasUppercase: Boolean,
        val hasLowercase: Boolean,
        val hasDigit: Boolean,
        val hasSymbol: Boolean,
    ) {
        val isValid: Boolean
            get() = minLength && hasUppercase && hasLowercase && hasDigit && hasSymbol
    }

    fun passwordPolicy(value: String): PasswordPolicy = PasswordPolicy(
        minLength = value.length >= 8,
        hasUppercase = value.any(Char::isUpperCase),
        hasLowercase = value.any(Char::isLowerCase),
        hasDigit = value.any(Char::isDigit),
        hasSymbol = value.any { !it.isLetterOrDigit() },
    )

    fun isStrongPassword(value: String): Boolean = passwordPolicy(value).isValid

    /**
     * NIK: 16 digit, kode provinsi wajar, dan tanggal lahir valid.
     * Digit 7-12 = DDMMYY; tanggal perempuan ditambah 40.
     */
    fun isValidNik(value: String): Boolean {
        val nik = value.trim()
        if (nik.length != 16 || !nik.all(Char::isDigit)) return false
        if (nik.toSet().size == 1) return false

        val province = nik.substring(0, 2).toIntOrNull() ?: return false
        if (province !in 11..94) return false

        var day = nik.substring(6, 8).toIntOrNull() ?: return false
        val month = nik.substring(8, 10).toIntOrNull() ?: return false
        val shortYear = nik.substring(10, 12).toIntOrNull() ?: return false
        if (day > 40) day -= 40
        if (month !in 1..12 || day !in 1..31) return false

        val currentYear = java.util.Calendar.getInstance().get(java.util.Calendar.YEAR)
        val fullYear = if (shortYear <= currentYear % 100) 2000 + shortYear else 1900 + shortYear
        if (fullYear < currentYear - 120) return false

        return try {
            val calendar = java.util.GregorianCalendar().apply {
                isLenient = false
                set(fullYear, month - 1, day, 0, 0, 0)
                set(java.util.Calendar.MILLISECOND, 0)
            }
            val birth = calendar.time
            birth <= java.util.Date()
        } catch (_: IllegalArgumentException) {
            false
        }
    }
}
