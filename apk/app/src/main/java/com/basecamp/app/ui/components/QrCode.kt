package com.basecamp.app.ui.components

import androidx.compose.foundation.Canvas
import androidx.compose.foundation.layout.size
import androidx.compose.runtime.Composable
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import com.google.zxing.BarcodeFormat
import com.google.zxing.EncodeHintType
import com.google.zxing.qrcode.QRCodeWriter
import com.google.zxing.qrcode.decoder.ErrorCorrectionLevel
import kotlin.math.max

/**
 * QR code e-tiket yang dirender lokal dengan ZXing lalu digambar ke Canvas.
 *
 * - Tanpa jaringan dan tanpa WebView.
 * - Selalu hitam-putih di atas latar putih agar mudah dipindai.
 * - Digambar per modul sehingga tetap tajam pada ukuran berapa pun.
 */
@Composable
fun TicketQrCode(
    content: String,
    modifier: Modifier = Modifier,
    size: Dp = 200.dp,
    quietZoneModules: Int = 2,
) {
    val matrix = remember(content) { buildQrMatrix(content) } ?: return

    Canvas(modifier = modifier.size(size)) {
        val modules = matrix.size + (quietZoneModules * 2)
        if (modules <= 0) return@Canvas

        val moduleSize: Float = this.size.minDimension / modules

        // Latar putih penuh (termasuk quiet zone) supaya kontras QR maksimal.
        drawRect(color = Color.White, size = this.size)

        for (y in matrix.indices) {
            val row = matrix[y]
            for (x in row.indices) {
                if (!row[x]) continue

                drawRect(
                    color = Color.Black,
                    topLeft = Offset(
                        x = (x + quietZoneModules) * moduleSize,
                        y = (y + quietZoneModules) * moduleSize,
                    ),
                    // Sedikit dilebihkan agar tidak ada celah sub-piksel antar modul.
                    size = Size(moduleSize + 0.6f, moduleSize + 0.6f),
                )
            }
        }
    }
}

/**
 * Ubah teks menjadi matriks boolean QR. Null bila konten tidak bisa di-encode
 * (mis. kosong), sehingga pemanggil bisa memakai tampilan fallback.
 */
internal fun buildQrMatrix(content: String, sizePx: Int = 512): Array<BooleanArray>? {
    val trimmed = content.trim()
    if (trimmed.isEmpty()) return null

    return try {
        val hints = mapOf(
            EncodeHintType.ERROR_CORRECTION to ErrorCorrectionLevel.M,
            EncodeHintType.MARGIN to 0,
            EncodeHintType.CHARACTER_SET to "UTF-8",
        )

        val bitMatrix = QRCodeWriter().encode(
            trimmed,
            BarcodeFormat.QR_CODE,
            max(64, sizePx),
            max(64, sizePx),
            hints,
        )

        Array(bitMatrix.height) { y ->
            BooleanArray(bitMatrix.width) { x -> bitMatrix[x, y] }
        }
    } catch (_: Throwable) {
        null
    }
}
