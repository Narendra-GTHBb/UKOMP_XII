package com.basecamp.app

import com.basecamp.app.ui.components.formatCountdown
import com.basecamp.app.ui.components.remainingSecondsUntil
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test

class CountdownTest {

    @Test
    fun format_countdown_handles_minutes_and_hours() {
        assertEquals("00:00", formatCountdown(0))
        assertEquals("01:05", formatCountdown(65))
        assertEquals("59:59", formatCountdown(3599))
        assertEquals("01:01:01", formatCountdown(3661))
    }

    @Test
    fun remaining_seconds_is_zero_for_missing_or_past_deadline() {
        assertEquals(0L, remainingSecondsUntil(null))
        assertEquals(0L, remainingSecondsUntil(""))
        assertEquals(0L, remainingSecondsUntil("2020-01-01T00:00:00+07:00"))
    }

    @Test
    fun remaining_seconds_is_positive_for_future_deadline() {
        val future = java.text.SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ssXXX", java.util.Locale.US)
            .format(java.util.Date(System.currentTimeMillis() + 60 * 60 * 1000L))

        assertTrue(remainingSecondsUntil(future) > 0L)
    }
}
