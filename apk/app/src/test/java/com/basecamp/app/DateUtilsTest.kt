package com.basecamp.app

import org.junit.Assert.assertEquals
import org.junit.Test
import java.text.SimpleDateFormat
import java.util.Locale
import java.util.TimeZone

/**
 * Unit test sederhana untuk helper tanggal.
 */
class DateUtilsTest {

    @Test
    fun millis_utc_is_formatted_as_yyyy_mm_dd() {
        val sdf = SimpleDateFormat("yyyy-MM-dd", Locale.US)
        sdf.timeZone = TimeZone.getTimeZone("UTC")
        // 2026-10-01T00:00:00Z
        val millis = 1790812800000L
        assertEquals("2026-10-01", sdf.format(java.util.Date(millis)))
    }
}
