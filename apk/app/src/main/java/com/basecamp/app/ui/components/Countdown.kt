package com.basecamp.app.ui.components

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Timer
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.StatusDanger
import com.basecamp.app.ui.theme.StatusWarning
import kotlinx.coroutines.delay
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import java.util.TimeZone

/**
 * Sisa detik sampai `expiresAt` (format ISO-8601 dari API). 0 bila kosong/lewat.
 */
fun remainingSecondsUntil(expiresAt: String?): Long {
    if (expiresAt.isNullOrBlank()) return 0L

    val patterns = listOf(
        "yyyy-MM-dd'T'HH:mm:ssXXX",
        "yyyy-MM-dd'T'HH:mm:ss.SSSXXX",
        "yyyy-MM-dd'T'HH:mm:ss'Z'",
        "yyyy-MM-dd HH:mm:ss",
    )

    val target: Date = patterns.firstNotNullOfOrNull { pattern ->
        runCatching {
            SimpleDateFormat(pattern, Locale.US).apply {
                timeZone = if (pattern.endsWith("'Z'")) TimeZone.getTimeZone("UTC") else TimeZone.getDefault()
            }.parse(expiresAt)
        }.getOrNull()
    } ?: return 0L

    return ((target.time - System.currentTimeMillis()) / 1000L).coerceAtLeast(0L)
}

/**
 * Countdown yang berdetak tiap detik dan berhenti di 0.
 */
@Composable
fun rememberRemainingSeconds(expiresAt: String?): Long {
    var remaining by remember(expiresAt) { mutableStateOf(remainingSecondsUntil(expiresAt)) }

    LaunchedEffect(expiresAt) {
        while (true) {
            remaining = remainingSecondsUntil(expiresAt)
            if (remaining <= 0L) break
            delay(1_000)
        }
    }

    return remaining
}

fun formatCountdown(seconds: Long): String {
    val total = seconds.coerceAtLeast(0L)
    val hours = total / 3600
    val minutes = (total % 3600) / 60
    val secs = total % 60

    return if (hours > 0) {
        String.format(Locale.US, "%02d:%02d:%02d", hours, minutes, secs)
    } else {
        String.format(Locale.US, "%02d:%02d", minutes, secs)
    }
}

/**
 * Kartu sisa waktu pembayaran. Hanya tampil untuk status `menunggu_bayar`.
 * Saat waktu habis, memanggil [onExpired] satu kali (untuk sinkron status ke server).
 */
@Composable
fun PaymentCountdown(
    expiresAt: String?,
    status: String,
    modifier: Modifier = Modifier,
    onExpired: (() -> Unit)? = null,
) {
    if (status != "menunggu_bayar" || expiresAt.isNullOrBlank()) return

    val remaining = rememberRemainingSeconds(expiresAt)
    val expired = remaining <= 0L
    val almostOut = remaining in 1..600

    LaunchedEffect(expired) {
        if (expired) onExpired?.invoke()
    }

    val containerColor = when {
        expired -> Color(0xFFFFDAD6)
        almostOut -> Color(0xFFFFF0D5)
        else -> OceanSurfaceContainerLow
    }
    val contentColor = when {
        expired -> StatusDanger
        almostOut -> Color(0xFF9A5B00)
        else -> OceanPrimary
    }

    Surface(color = containerColor, shape = RoundedCornerShape(12.dp), modifier = modifier.fillMaxWidth()) {
        Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
            Icon(Icons.Filled.Timer, contentDescription = null, tint = contentColor, modifier = Modifier.size(20.dp))
            Spacer(Modifier.width(8.dp))
            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = if (expired) "Waktu pembayaran habis" else "Sisa waktu pembayaran",
                    style = MaterialTheme.typography.labelMedium,
                    color = contentColor,
                    fontWeight = FontWeight.Bold,
                )
                Text(
                    text = if (expired) {
                        "Slot sudah dilepas. Silakan daftar ulang bila masih tersedia."
                    } else {
                        "Bayar sebelum batas waktu agar kursi tidak dilepas."
                    },
                    style = MaterialTheme.typography.labelSmall,
                    color = OceanTextMuted,
                )
            }
            if (!expired) {
                Text(
                    text = formatCountdown(remaining),
                    color = contentColor,
                    fontSize = 18.sp,
                    fontWeight = FontWeight.Bold,
                    fontFamily = FontFamily.Monospace,
                )
            } else {
                Text(
                    text = "00:00",
                    color = contentColor,
                    fontSize = 16.sp,
                    fontWeight = FontWeight.Bold,
                    fontFamily = FontFamily.Monospace,
                )
            }
        }
    }
}
