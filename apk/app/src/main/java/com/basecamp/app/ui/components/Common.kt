package com.basecamp.app.ui.components

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CloudOff
import androidx.compose.material.icons.filled.Inbox
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import com.basecamp.app.ui.theme.StatusDanger
import com.basecamp.app.ui.theme.StatusDangerBg
import com.basecamp.app.ui.theme.StatusNeutral
import com.basecamp.app.ui.theme.StatusNeutralBg
import com.basecamp.app.ui.theme.StatusSuccess
import com.basecamp.app.ui.theme.StatusSuccessBg
import com.basecamp.app.ui.theme.StatusWarning
import com.basecamp.app.ui.theme.StatusWarningBg
import java.text.NumberFormat
import java.text.SimpleDateFormat
import java.util.Locale

object Fmt {
    fun currency(value: Double): String {
        val number = NumberFormat.getNumberInstance(Locale.forLanguageTag("id-ID"))
        return "Rp " + number.format(value)
    }

    fun rupiah(value: Double): String = currency(value)

    fun date(raw: String?): String {
        if (raw.isNullOrBlank()) return "-"
        val candidate = raw.take(10)
        return runCatching {
            val parser = SimpleDateFormat("yyyy-MM-dd", Locale.US)
            val date = parser.parse(candidate)
            val output = SimpleDateFormat("dd MMM yyyy", Locale.forLanguageTag("id-ID"))
            output.format(date!!)
        }.getOrDefault(raw)
    }
}

data class StatusVisual(val label: String, val fg: Color, val bg: Color)

fun statusVisual(status: String): StatusVisual = when (status) {
    "menunggu_bayar" -> StatusVisual("Menunggu Bayar", StatusWarning, StatusWarningBg)
    "terdaftar" -> StatusVisual("Terdaftar (Lunas)", StatusSuccess, StatusSuccessBg)
    "kedaluwarsa" -> StatusVisual("Kedaluwarsa", StatusDanger, StatusDangerBg)
    "dibatalkan" -> StatusVisual("Dibatalkan", StatusDanger, StatusDangerBg)
    else -> StatusVisual(status.replace('_', ' '), StatusNeutral, StatusNeutralBg)
}

@Composable
fun StatusBadge(status: String, modifier: Modifier = Modifier) {
    val visual = statusVisual(status)
    Box(
        modifier = modifier
            .clip(RoundedCornerShape(999.dp))
            .background(visual.bg)
            .padding(horizontal = 10.dp, vertical = 4.dp),
    ) {
        Text(
            text = visual.label,
            color = visual.fg,
            style = MaterialTheme.typography.labelLarge,
        )
    }
}

@Composable
fun LoadingBox(modifier: Modifier = Modifier) {
    Box(
        modifier = modifier.fillMaxSize(),
        contentAlignment = Alignment.Center,
    ) {
        CircularProgressIndicator(color = MaterialTheme.colorScheme.primary)
    }
}

@Composable
fun MessageState(
    title: String,
    message: String? = null,
    description: String? = null,
    icon: ImageVector = Icons.Filled.Inbox,
    actionLabel: String? = null,
    onAction: (() -> Unit)? = null,
    modifier: Modifier = Modifier,
) {
    val textBody = message ?: description
    Column(
        modifier = modifier
            .fillMaxSize()
            .padding(32.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.Center,
    ) {
        Icon(
            imageVector = icon,
            contentDescription = null,
            tint = MaterialTheme.colorScheme.outline,
        )
        Text(
            text = title,
            style = MaterialTheme.typography.titleMedium,
            textAlign = TextAlign.Center,
            modifier = Modifier.padding(top = 12.dp),
        )
        if (!textBody.isNullOrBlank()) {
            Text(
                text = textBody,
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                textAlign = TextAlign.Center,
                modifier = Modifier.padding(top = 6.dp),
            )
        }
        if (actionLabel != null && onAction != null) {
            Button(
                onClick = onAction,
                modifier = Modifier.padding(top = 16.dp),
            ) {
                Text(actionLabel)
            }
        }
    }
}

@Composable
fun ErrorBox(message: String, onRetry: (() -> Unit)? = null, modifier: Modifier = Modifier) {
    MessageState(
        title = "Terjadi Kendala",
        description = message,
        icon = Icons.Filled.CloudOff,
        actionLabel = if (onRetry != null) "Coba Lagi" else null,
        onAction = onRetry,
        modifier = modifier,
    )
}

@Composable
fun SectionCard(
    modifier: Modifier = Modifier,
    content: @Composable () -> Unit,
) {
    Surface(
        modifier = modifier.fillMaxWidth(),
        shape = RoundedCornerShape(12.dp),
        color = MaterialTheme.colorScheme.surface,
        tonalElevation = 1.dp,
    ) {
        Column(modifier = Modifier.padding(16.dp)) {
            content()
        }
    }
}

@Composable
fun LabeledValue(label: String, value: String, modifier: Modifier = Modifier) {
    Column(modifier = modifier) {
        Text(
            text = label.uppercase(Locale.forLanguageTag("id-ID")),
            style = MaterialTheme.typography.bodySmall,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
        )
        Text(
            text = value,
            style = MaterialTheme.typography.bodyLarge,
            fontWeight = FontWeight.Medium,
        )
    }
}

@Composable
fun AppCardPadding(): PaddingValues = PaddingValues(16.dp)
