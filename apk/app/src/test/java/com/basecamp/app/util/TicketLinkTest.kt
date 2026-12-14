package com.basecamp.app.util

import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test

/**
 * Unit test penyusun URL QR e-tiket (tanpa Android, murni JVM).
 */
class TicketLinkTest {

    @Test
    fun `apiRoot membuang path api pada base URL`() {
        assertEquals("http://10.0.2.2:8765", TicketLink.apiRoot("http://10.0.2.2:8765/api/"))
        assertEquals("http://192.168.1.10:8765", TicketLink.apiRoot("http://192.168.1.10:8765/api/"))
        assertEquals("https://tripwise.example", TicketLink.apiRoot("https://tripwise.example/api/"))
    }

    @Test
    fun `absoluteUrl memakai host emulator`() {
        val url = TicketLink.absoluteUrl(
            "http://10.0.2.2:8765/api/",
            "/t/OT-20260101-0001?sig=abcdef",
        )

        assertEquals("http://10.0.2.2:8765/t/OT-20260101-0001?sig=abcdef", url)
    }

    @Test
    fun `absoluteUrl memakai IP LAN untuk HP fisik`() {
        val url = TicketLink.absoluteUrl(
            "http://192.168.1.10:8765/api/",
            "/t/OT-20260101-0002?sig=123456",
        )

        assertEquals("http://192.168.1.10:8765/t/OT-20260101-0002?sig=123456", url)
    }

    @Test
    fun `absoluteUrl memakai domain HTTPS produksi`() {
        val url = TicketLink.absoluteUrl(
            "https://domain-anda.example/api/",
            "/t/OT-20260101-0003?sig=zzz",
        )

        assertEquals("https://domain-anda.example/t/OT-20260101-0003?sig=zzz", url)
    }

    @Test
    fun `absoluteUrl menangani path tanpa garis miring awal`() {
        val url = TicketLink.absoluteUrl("http://10.0.2.2:8765/api/", "t/OT-X?sig=y")

        assertEquals("http://10.0.2.2:8765/t/OT-X?sig=y", url)
    }

    @Test
    fun `absoluteUrl mengembalikan null saat path kosong`() {
        assertNull(TicketLink.absoluteUrl("http://10.0.2.2:8765/api/", null))
        assertNull(TicketLink.absoluteUrl("http://10.0.2.2:8765/api/", ""))
        assertNull(TicketLink.absoluteUrl("http://10.0.2.2:8765/api/", "   "))
    }

    @Test
    fun `absoluteUrl mengembalikan null saat base URL tidak valid`() {
        assertNull(TicketLink.absoluteUrl(null, "/t/OT-X?sig=y"))
        assertNull(TicketLink.absoluteUrl("", "/t/OT-X?sig=y"))
        assertNull(TicketLink.absoluteUrl("bukan-url", "/t/OT-X?sig=y"))
    }
}
