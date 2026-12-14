package com.basecamp.app.ui.booking

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CalendarToday
import androidx.compose.material.icons.filled.ContentCopy
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Notifications
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Schedule
import androidx.compose.material.icons.filled.Share
import androidx.compose.material.icons.filled.Explore
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalClipboardManager
import androidx.compose.ui.platform.LocalUriHandler
import androidx.compose.ui.text.AnnotatedString
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.basecamp.app.data.remote.dto.TripRegistrationDto
import com.basecamp.app.ui.components.ErrorBox
import com.basecamp.app.ui.components.Fmt
import com.basecamp.app.ui.components.LoadingBox
import com.basecamp.app.ui.components.MessageState
import com.basecamp.app.ui.components.formatCountdown
import com.basecamp.app.ui.components.rememberRemainingSeconds
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSurfaceContainer
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanSurfaceContainerLowest
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.OceanTextPrimary
import com.basecamp.app.ui.theme.StatusDanger
import com.basecamp.app.ui.theme.StatusWarning
import com.basecamp.app.viewmodel.MyTripsUiState

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MyTripsScreen(
    state: MyTripsUiState,
    isRefreshing: Boolean,
    onRefresh: () -> Unit,
    onRegistrationClick: (Int) -> Unit,
    onPayClick: (Int) -> Unit,
    onExploreClick: () -> Unit = {},
    onRetry: () -> Unit,
    onProfileClick: () -> Unit,
) {
    var selectedTab by remember { mutableStateOf("Mendatang") }
    val tabs = listOf("Mendatang", "Menunggu", "Riwayat")
    val paid = state.registrations.filter { it.status == "terdaftar" }
    val waiting = state.registrations.filter { it.status == "menunggu_bayar" }
    val history = state.registrations.filter { it.status != "terdaftar" && it.status != "menunggu_bayar" }
    val visible = when (selectedTab) {
        "Menunggu" -> waiting
        "Riwayat" -> history
        else -> paid
    }

    PullToRefreshBox(
        isRefreshing = isRefreshing,
        onRefresh = onRefresh,
        modifier = Modifier.fillMaxSize(),
    ) {
        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            contentPadding = PaddingValues(bottom = 24.dp),
        ) {
            item {
                Row(
                    modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 12.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Text("Trip Saya", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                    }
                    Row {
                        Surface(
                            color = OceanPrimary,
                            shape = CircleShape,
                            modifier = Modifier.size(34.dp),
                            onClick = onProfileClick,
                        ) {
                            Box(contentAlignment = Alignment.Center) { Icon(Icons.Filled.Person, contentDescription = "Profil", tint = Color.White, modifier = Modifier.size(18.dp)) }
                        }
                    }
                }
            }

            item {
                Row(modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 14.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                    Column {
                        Text("Rencana Petualanganmu", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                        Text("${paid.size + waiting.size} pesanan perjalanan aktif terdaftar", style = MaterialTheme.typography.bodyMedium, color = OceanTextMuted)
                    }
                    Icon(Icons.Filled.Schedule, contentDescription = null, tint = OceanPrimary)
                }
            }

            item {
                Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 14.dp)) {
                    Row(modifier = Modifier.fillMaxWidth().padding(8.dp), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                        tabs.forEach { tab ->
                            val count = when (tab) { "Menunggu" -> waiting.size; "Riwayat" -> history.size; else -> paid.size }
                            val selected = tab == selectedTab
                            Surface(
                                onClick = { selectedTab = tab },
                                shape = RoundedCornerShape(10.dp),
                                color = if (selected) Color.White else OceanSurfaceContainerLow,
                                shadowElevation = if (selected) 1.dp else 0.dp,
                                modifier = Modifier.weight(1f),
                            ) {
                                Row(modifier = Modifier.padding(vertical = 10.dp), horizontalArrangement = Arrangement.Center, verticalAlignment = Alignment.CenterVertically) {
                                    Text(tab, fontWeight = if (selected) FontWeight.Bold else FontWeight.SemiBold, color = if (selected) OceanTextPrimary else OceanTextMuted)
                                    Spacer(Modifier.width(5.dp))
                                    Text(count.toString(), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold, color = OceanPrimary)
                                }
                            }
                        }
                    }
                }
            }

            if (waiting.isNotEmpty() && selectedTab != "Riwayat") {
                item {
                    Surface(color = Color(0xFFE5EEFF), shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 12.dp)) {
                        Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                            Surface(color = OceanPrimary, shape = CircleShape, modifier = Modifier.size(40.dp)) {
                                Box(contentAlignment = Alignment.Center) { Icon(Icons.Filled.Notifications, contentDescription = null, tint = Color.White, modifier = Modifier.size(20.dp)) }
                            }
                            Spacer(Modifier.width(10.dp))
                            Text(
                                "Ada ${waiting.size} trip yang butuh tindakan! Selesaikan pembayaran sebelum batas waktu.",
                                style = MaterialTheme.typography.bodyMedium,
                                color = OceanTextPrimary,
                                modifier = Modifier.weight(1f),
                            )
                        }
                    }
                }
            }

            item {
                when {
                    state.loading -> Box(modifier = Modifier.fillMaxWidth().height(180.dp)) { LoadingBox() }
                    state.error != null -> ErrorBox(message = state.error, onRetry = onRetry, modifier = Modifier.fillMaxWidth().height(180.dp))
                    visible.isEmpty() -> Column(
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 34.dp),
                        horizontalAlignment = Alignment.CenterHorizontally,
                    ) {
                        Surface(
                            color = OceanSurfaceContainerLow,
                            shape = CircleShape,
                            modifier = Modifier.size(142.dp),
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                Icon(Icons.Filled.LocationOn, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(62.dp))
                            }
                        }
                        Spacer(Modifier.height(24.dp))
                        Text(
                            "Belum Ada Jadwal Open Trip",
                            style = MaterialTheme.typography.headlineSmall,
                            fontWeight = FontWeight.Bold,
                            color = OceanTextPrimary,
                        )
                        Spacer(Modifier.height(8.dp))
                        Text(
                            "Jelajahi keindahan Indonesia bersama kawan baru dan nikmati pengalaman open trip terverifikasi.",
                            style = MaterialTheme.typography.bodyMedium,
                            color = OceanTextMuted,
                            modifier = Modifier.padding(horizontal = 18.dp),
                        )
                        Spacer(Modifier.height(20.dp))
                        Button(
                            onClick = onExploreClick,
                            shape = RoundedCornerShape(12.dp),
                            colors = ButtonDefaults.buttonColors(containerColor = OceanPrimary),
                            modifier = Modifier.fillMaxWidth().height(52.dp),
                        ) {
                            Icon(Icons.Filled.Explore, contentDescription = null, modifier = Modifier.size(20.dp))
                            Spacer(Modifier.width(8.dp))
                            Text("Cari Open Trip Sekarang", fontWeight = FontWeight.Bold)
                        }
                    }
                }
            }

            items(visible) { registration ->
                TripCard(registration, onRegistrationClick, onPayClick)
            }

            item {
                Surface(
                    color = OceanSurfaceContainerLow,
                    shape = RoundedCornerShape(12.dp),
                    modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 16.dp),
                ) {
                    Row(modifier = Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) {
                        Surface(color = Color.White, shape = RoundedCornerShape(10.dp), modifier = Modifier.size(52.dp)) {
                            Box(contentAlignment = Alignment.Center) { Icon(Icons.Filled.LocationOn, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(26.dp)) }
                        }
                        Spacer(Modifier.width(10.dp))
                        Column(modifier = Modifier.weight(1f)) {
                            Text("Ingin eksplor pulau lain?", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                            Text("Temukan lebih banyak trip terverifikasi.", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun TripCard(
    registration: TripRegistrationDto,
    onRegistrationClick: (Int) -> Unit,
    onPayClick: (Int) -> Unit,
) {
    val clipboard = LocalClipboardManager.current
    val uriHandler = LocalUriHandler.current
    val paid = registration.status == "terdaftar"
    val waiting = registration.status == "menunggu_bayar"
    val needsRefund = registration.refundStatus == "perlu_refund"
    val refunded = registration.refundStatus == "sudah_refund"
    val remainingSeconds = rememberRemainingSeconds(registration.expiresAt)
    val paymentExpired = waiting && !registration.expiresAt.isNullOrBlank() && remainingSeconds <= 0
    val whatsappGroupLink = registration.tripPackage?.whatsappGroupLink
    Card(
        shape = RoundedCornerShape(14.dp),
        colors = CardDefaults.cardColors(containerColor = OceanSurfaceContainerLowest),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 12.dp).clickable { onRegistrationClick(registration.id) },
    ) {
        Column(modifier = Modifier.padding(14.dp)) {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Surface(
                    color = if (paid) Color(0xFFE2F7EF) else if (waiting || needsRefund) Color(0xFFFFF8E7) else if (refunded) Color(0xFFE2F7EF) else Color(0xFFFFDAD6),
                    shape = RoundedCornerShape(50),
                ) {
                    Text(
                        text = when {
                            paid -> "Siap Berangkat"
                            waiting -> "Menunggu Pembayaran"
                            needsRefund -> "Refund Diproses"
                            refunded -> "Sudah Refund"
                            else -> "Reservasi Ditutup"
                        },
                        modifier = Modifier.padding(horizontal = 9.dp, vertical = 4.dp),
                        style = MaterialTheme.typography.labelSmall,
                        fontWeight = FontWeight.Bold,
                        color = when {
                            paid || refunded -> Color(0xFF00685D)
                            waiting || needsRefund -> StatusWarning
                            else -> StatusDanger
                        },
                    )
                }
                Text(registration.registrationCode, style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
            }

            Spacer(Modifier.height(12.dp))
            Row(verticalAlignment = Alignment.Top) {
                Box(modifier = Modifier.size(88.dp).clip(RoundedCornerShape(10.dp)).background(OceanSurfaceContainer)) {
                    AsyncImage(model = registration.tripPackage?.coverImage, contentDescription = registration.tripPackage?.title, contentScale = ContentScale.Crop, modifier = Modifier.fillMaxSize())
                }
                Spacer(Modifier.width(12.dp))
                Column(modifier = Modifier.weight(1f)) {
                    Text(registration.tripPackage?.title ?: "Paket Open Trip", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                    Spacer(Modifier.height(5.dp))
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Icon(Icons.Filled.CalendarToday, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(15.dp))
                        Spacer(Modifier.width(5.dp))
                        Text("${registration.tripPackage?.departureDate ?: "-"}${registration.tripPackage?.departureTime?.let { " ${it.take(5)}" } ?: ""} - ${registration.tripPackage?.returnDate ?: "-"}${registration.tripPackage?.returnTime?.let { " ${it.take(5)}" } ?: ""} • ${registration.paxCount} Peserta", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
                    }
                    Spacer(Modifier.height(4.dp))
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Text(Fmt.currency(registration.amount), style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = OceanPrimary)
                        if (paid) {
                            Spacer(Modifier.width(8.dp))
                            Text("Lunas", style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold, color = OceanPrimary)
                        } else if (waiting) {
                            Spacer(Modifier.width(8.dp))
                            Text("${registration.paxCount} Pax", style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
                        }
                    }
                }
            }

            if (paid) {
                Spacer(Modifier.height(10.dp))
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Filled.LocationOn, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(16.dp))
                    Spacer(Modifier.width(5.dp))
                    Text("Meeting Point: ${registration.tripPackage?.meetingPoint ?: "Dikonfirmasi Tour Leader"}", style = MaterialTheme.typography.bodyMedium, color = OceanTextPrimary)
                }
                Spacer(Modifier.height(12.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    Button(onClick = { onRegistrationClick(registration.id) }, colors = ButtonDefaults.buttonColors(containerColor = Color.White), modifier = Modifier.weight(1f)) {
                        Text("Detail Reservasi", color = OceanPrimary)
                    }
                    Button(
                        onClick = { whatsappGroupLink?.takeIf { it.isNotBlank() }?.let(uriHandler::openUri) },
                        enabled = !whatsappGroupLink.isNullOrBlank(),
                        colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF74F8E4)),
                        modifier = Modifier.weight(1f),
                    ) {
                        Text("Grup WA", color = Color(0xFF00685D))
                    }
                }
            } else if (waiting) {
                Spacer(Modifier.height(12.dp))
                Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(8.dp), modifier = Modifier.fillMaxWidth()) {
                    Row(modifier = Modifier.padding(10.dp), verticalAlignment = Alignment.CenterVertically) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text("Kode Reservasi", style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
                            Text(registration.registrationCode, fontFamily = androidx.compose.ui.text.font.FontFamily.Monospace, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                        }
                        IconButton(onClick = { clipboard.setText(AnnotatedString(registration.registrationCode)) }) {
                            Icon(Icons.Filled.ContentCopy, contentDescription = "Salin", tint = OceanPrimary)
                        }
                    }
                }
                Spacer(Modifier.height(12.dp))
                Text(
                    text = if (paymentExpired) {
                        "Waktu pembayaran habis"
                    } else {
                        "Sisa waktu pembayaran: ${formatCountdown(remainingSeconds)}"
                    },
                    style = MaterialTheme.typography.labelMedium,
                    fontWeight = FontWeight.Bold,
                    color = if (paymentExpired) StatusDanger else StatusWarning,
                )
                Spacer(Modifier.height(8.dp))
                Button(
                    onClick = { onPayClick(registration.id) },
                    enabled = !paymentExpired,
                    shape = RoundedCornerShape(10.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = OceanPrimary),
                    modifier = Modifier.fillMaxWidth().height(48.dp),
                ) {
                    Text(
                        if (paymentExpired) "Waktu Pembayaran Habis" else "Selesaikan Pembayaran Sekarang",
                        fontWeight = FontWeight.Bold,
                    )
                }
            } else {
                Spacer(Modifier.height(8.dp))
                Text("Riwayat reservasi tidak aktif.", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
            }
        }
    }
}
