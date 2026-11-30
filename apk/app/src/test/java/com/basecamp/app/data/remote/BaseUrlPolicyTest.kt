package com.basecamp.app.data.remote

import org.junit.Assert.assertEquals
import org.junit.Assert.assertThrows
import org.junit.Test

class BaseUrlPolicyTest {

    @Test
    fun debug_allows_http_emulator_host() {
        assertEquals(
            "http://10.0.2.2:8765/api/",
            BaseUrlPolicy.requireValid("http://10.0.2.2:8765/api/", isDebug = true),
        )
    }

    @Test
    fun release_allows_https() {
        assertEquals(
            "https://api.tripwise.example/api/",
            BaseUrlPolicy.requireValid("https://api.tripwise.example/api/", isDebug = false),
        )
    }

    @Test
    fun release_rejects_http() {
        assertThrows(IllegalArgumentException::class.java) {
            BaseUrlPolicy.requireValid("http://192.168.1.10:8765/api/", isDebug = false)
        }
    }

    @Test
    fun base_url_must_end_with_slash() {
        assertThrows(IllegalArgumentException::class.java) {
            BaseUrlPolicy.requireValid("https://api.tripwise.example/api", isDebug = false)
        }
    }
}
