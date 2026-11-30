package com.basecamp.app.ui.booking

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Chat
import androidx.compose.material.icons.filled.ContentCopy
import androidx.compose.material.icons.filled.Download
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.ReceiptLong
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.Security
import androidx.compose.material.icons.filled.Share
import androidx.compose.material.icons.filled.SupportAgent
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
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
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalClipboardManager
import androidx.compose.ui.text.AnnotatedString
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.basecamp.app.ui.components.ErrorBox
import com.basecamp.app.ui.components.Fmt
import com.basecamp.app.ui.components.LoadingBox
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSecondary
import com.basecamp.app.ui.theme.OceanSurfaceContainer
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanSurfaceContainerLowest
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.OceanTextPrimary
import com.basecamp.app.ui.theme.StatusDanger
import com.basecamp.app.ui.theme.StatusWarning
import com.basecamp.app.viewmodel.RegistrationDetailUiState

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun RegistrationDetailScreen(
    state: RegistrationDetailUiState,
    onBack: () -> Unit,
    onPayClick: (Int) -> Unit,
    onCheckPayment: (Int) -> Unit,
    onCancelClick: (Int) -> Unit,
    onRetry: () -> Unit,
    onProfileClick: () -> Unit,
) {
    val context = LocalContext.current
    val clipboard = LocalClipboardManager.current

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Status Pesanan", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Kembali")
                    }
                },
                actions = {
                    IconButton(
                        onClick = {
                            state.registration?.let { registration ->
                                val sendIntent = Intent(Intent.ACTION_SEND).apply {
                                    type = "text/plain"
                                    putExtra(
                                        Intent.EXTRA_TEXT,
                                        "Reservasi ${registration.tripPackage?.title ?: "Trip"} " +
                                            "(${registration.registrationCode}) di Tripwise.",
                                    )
                                }
                                context.startActivity(Intent.createChooser(sendIntent, "Bagikan reservasi"))
                            }
                        },
                        enabled = state.registration != null,
                    ) {
                        Icon(Icons.Filled.Share, contentDescription = "Bagikan")
                    }
                    IconButton(onClick = onProfileClick) {
                        Icon(Icons.Filled.Person, contentDescription = "Profil")
                    }
                },
            )
        },
    ) { padding ->
        when {
            state.loading -> LoadingBox(Modifier.padding(padding))
            state.error != null -> ErrorBox(
                message = state.error,
                onRetry = onRetry,
                modifier = Modifier.padding(padding),
            )
            state.registration != null -> {
                val reg = state.registration
                val trip = reg.tripPackage
                val isPaid = reg.status == "terdaftar"
                val isWaiting = reg.status == "menunggu_bayar"
                var ticketVisible by remember(reg.id) { mutableStateOf(false) }

                Column(
                    modifier = Modifier
                        .fillMaxSize()
                        .padding(padding)
                        .verticalScroll(rememberScrollState())
                        .padding(horizontal = 16.dp)
                        .padding(top = 8.dp, bottom = 24.dp),
                    verticalArrangement = Arrangement.spacedBy(16.dp),
                ) {
                    Surface(
                        color = OceanSurfaceContainerLowest,
                        shape = RoundedCornerShape(12.dp),
                        shadowElevation = 1.dp,
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Row(modifier = Modifier.padding(14.dp), verticalAlignment = Alignment.Top) {
                            Surface(
                                color = if (isPaid) Color(0xFFB9F2E4) else if (isWaiting) Color(0xFFFFF8E7) else Color(0xFFFFDAD6),
                                shape = CircleShape,
                                modifier = Modifier.size(42.dp),
                            ) {
                                Box(contentAlignment = Alignment.Center) {
                                    Icon(
                                        imageVector = if (isPaid) Icons.Filled.CheckCircle else Icons.Filled.Verified,
                                        contentDescription = null,
                                        tint = if (isPaid) Color(0xFF00685D) else if (isWaiting) StatusWarning else StatusDanger,
                                        modifier = Modifier.size(22.dp),
                                    )
                                }
                            }
                            Spacer(Modifier.width(12.dp))
                            Column(modifier = Modifier.weight(1f)) {
                                Surface(
                                    color = if (isPaid) Color(0xFFE2F7EF) else if (isWaiting) Color(0xFFFFF8E7) else Color(0xFFFFDAD6),
                                    shape = RoundedCornerShape(50),
                                ) {
                                    Text(
                                        text = if (isPaid) "Terverifikasi" else if (isWaiting) "Menunggu Pembayaran" else "Reservasi Ditutup",
                                        modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp),
                                        style = MaterialTheme.typography.labelSmall,
                                        color = if (isPaid) Color(0xFF00685D) else if (isWaiting) StatusWarning else StatusDanger,
                                    )
                                }
                                Spacer(Modifier.height(4.dp))
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Text(
                                        text = "ID: ${reg.registrationCode}",
                                        style = MaterialTheme.typography.labelSmall,
                                        color = OceanTextMuted,
                                    )
                                    Spacer(Modifier.width(5.dp))
                                    IconButton(onClick = { clipboard.setText(AnnotatedString(reg.registrationCode)) }, modifier = Modifier.size(28.dp)) {
                                        Icon(Icons.Filled.ContentCopy, contentDescription = "Salin kode reservasi", tint = OceanPrimary, modifier = Modifier.size(15.dp))
                                    }
                                }
                                Text(
                                    text = when (reg.status) {
                                        "terdaftar" -> "Terdaftar dan Lunas"
                                        "menunggu_bayar" -> "Menunggu Pembayaran"
                                        "dibatalkan" -> "Pendaftaran Dibatalkan"
                                        else -> "Pendaftaran Kedaluwarsa"
                                    },
                                    style = MaterialTheme.typography.titleLarge,
                                    fontWeight = FontWeight.Bold,
                                    color = OceanTextPrimary,
                                )
                                if (isPaid) {
                                    Text(
                                        text = "Pembayaran telah diverifikasi secara otomatis oleh Midtrans.",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = OceanTextMuted,
                                    )
                                }
                                if (isPaid) {
                                    Spacer(Modifier.height(10.dp))
                                    Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(8.dp)) {
                                        Row(modifier = Modifier.fillMaxWidth().padding(10.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                                            Row(verticalAlignment = Alignment.CenterVertically) {
                                                Icon(Icons.Filled.Security, contentDescription = null, tint = Color(0xFF00685D), modifier = Modifier.size(16.dp))
                                                Spacer(Modifier.width(5.dp))
                                                Text("Garansi Kursi Terjamin", style = MaterialTheme.typography.labelMedium, color = OceanTextMuted)
                                            }
                                            Text("1 Pax Dewasa", style = MaterialTheme.typography.labelMedium, color = OceanSecondary, fontWeight = FontWeight.Bold)
                                        }
                                    }
                                }
                            }
                        }
                    }

                    if (isPaid) {
                        Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) {
                            Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Surface(color = Color.White, shape = RoundedCornerShape(10.dp), modifier = Modifier.size(44.dp)) {
                                        Box(contentAlignment = Alignment.Center) {
                                            Icon(Icons.Filled.Chat, contentDescription = null, tint = Color(0xFF25D366), modifier = Modifier.size(24.dp))
                                        }
                                    }
                                    Spacer(Modifier.width(10.dp))
                                    Column {
                                        Row(verticalAlignment = Alignment.CenterVertically) {
                                            Text("Grup WhatsApp Peserta", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                                            Spacer(Modifier.width(6.dp))
                                            Box(modifier = Modifier.size(7.dp).clip(CircleShape).background(Color(0xFF25D366)))
                                        }
                                        Text("Tour Leader dan peserta lain untuk briefing dan koordinasi.", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
                                    }
                                }
                                Button(
                                    onClick = {
                                        trip?.whatsappGroupLink?.takeIf { it.isNotBlank() }?.let {
                                            context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(it)))
                                        }
                                    },
                                    enabled = !trip?.whatsappGroupLink.isNullOrBlank(),
                                    shape = RoundedCornerShape(12.dp),
                                    colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF25D366)),
                                    modifier = Modifier.fillMaxWidth().height(52.dp),
                                ) {
                                    Icon(Icons.Filled.Chat, contentDescription = null, modifier = Modifier.size(20.dp))
                                    Spacer(Modifier.width(8.dp))
                                    Text("Gabung Grup WhatsApp", fontWeight = FontWeight.Bold)
                                }
                            }
                        }
                    }

                    Text("Rincian Perjalanan", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = OceanTextPrimary)

                    Surface(color = OceanSurfaceContainerLowest, shape = RoundedCornerShape(12.dp), shadowElevation = 1.dp, modifier = Modifier.fillMaxWidth()) {
                        Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(14.dp)) {
                            Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(10.dp), modifier = Modifier.fillMaxWidth()) {
                                Column(modifier = Modifier.padding(12.dp)) {
                                    Text("Kode Reservasi", style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
                                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                        Text(reg.registrationCode, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                                        IconButton(onClick = { clipboard.setText(AnnotatedString(reg.registrationCode)) }) {
                                            Icon(Icons.Filled.ContentCopy, contentDescription = "Salin", tint = OceanPrimary)
                                        }
                                    }
                                }
                            }

                            Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                                Box(modifier = Modifier.size(78.dp).clip(RoundedCornerShape(10.dp)).background(OceanSurfaceContainer)) {
                                    AsyncImage(model = trip?.coverImage, contentDescription = trip?.title, contentScale = ContentScale.Crop, modifier = Modifier.fillMaxSize())
                                }
                                Spacer(Modifier.width(10.dp))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(trip?.title ?: "Paket Open Trip", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                                    Spacer(Modifier.height(3.dp))
                                    Row(verticalAlignment = Alignment.CenterVertically) {
                                        Icon(Icons.Filled.CheckCircle, contentDescription = null, tint = Color(0xFF00685D), modifier = Modifier.size(13.dp))
                                        Spacer(Modifier.width(4.dp))
                                        Text("Termasuk paket perjalanan", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
                                    }
                                }
                            }

                            DetailInfoRow(Icons.Filled.CalendarMonth, "Jadwal Keberangkatan", "${trip?.departureDate ?: "-"}${trip?.departureTime?.let { " ${it.take(5)}" } ?: ""} - ${trip?.returnDate ?: "-"}${trip?.returnTime?.let { " ${it.take(5)}" } ?: ""}", trip?.meetingTime?.let { "Pukul $it WIB" })
                            DetailInfoRow(Icons.Filled.LocationOn, "Titik Kumpul", trip?.meetingPoint ?: "Lokasi akan dikonfirmasi Tour Leader", null)
                            DetailInfoRow(Icons.Filled.Person, "Data Peserta Terdaftar", reg.participantName, "No. WhatsApp: ${reg.phone}")

                            if (isPaid) {
                                Button(
                                    onClick = { ticketVisible = !ticketVisible },
                                    shape = RoundedCornerShape(12.dp),
                                    colors = ButtonDefaults.buttonColors(containerColor = OceanPrimary),
                                    modifier = Modifier.fillMaxWidth().height(52.dp),
                                ) {
                                    Icon(Icons.Filled.Verified, contentDescription = null, modifier = Modifier.size(20.dp))
                                    Spacer(Modifier.width(8.dp))
                                    Text(if (ticketVisible) "Tutup E-Tiket" else "Lihat E-Tiket", fontWeight = FontWeight.Bold)
                                }
                            }
                        }
                    }

                    if (isPaid && ticketVisible) {
                        Surface(
                            color = OceanSurfaceContainerLowest,
                            shape = RoundedCornerShape(16.dp),
                            shadowElevation = 2.dp,
                            modifier = Modifier.fillMaxWidth(),
                        ) {
                            Column(
                                modifier = Modifier.padding(18.dp),
                                verticalArrangement = Arrangement.spacedBy(10.dp),
                            ) {
                                Text("TRIPWISE • E-TIKET RESMI", style = MaterialTheme.typography.labelMedium, color = OceanPrimary, fontWeight = FontWeight.Bold)
                                Text(trip?.title ?: "Paket Open Trip", style = MaterialTheme.typography.titleLarge, color = OceanTextPrimary, fontWeight = FontWeight.Bold)
                                Text(
                                    "${trip?.destination ?: "-"} • ${trip?.duration ?: "-"}",
                                    style = MaterialTheme.typography.bodyMedium,
                                    color = OceanTextMuted,
                                )
                                TicketInfo("Kode registrasi", reg.registrationCode)
                                TicketInfo("Nama peserta", reg.participantName)
                                TicketInfo("Nomor telepon", reg.phone)
                                TicketInfo(
                                    "Tanggal keberangkatan",
                                    "${trip?.departureDate ?: "-"}${trip?.departureTime?.let { " ${it.take(5)}" } ?: ""} – ${trip?.returnDate ?: "-"}${trip?.returnTime?.let { " ${it.take(5)}" } ?: ""}",
                                )
                                TicketInfo(
                                    "Meeting point",
                                    listOfNotNull(
                                        trip?.meetingPoint?.takeIf(String::isNotBlank),
                                        trip?.meetingTime?.takeIf(String::isNotBlank)?.let { "Pukul $it WIB" },
                                    ).joinToString(" • ").ifBlank { "Akan dikonfirmasi Tour Leader" },
                                )
                                TicketInfo(
                                    "Tour Leader",
                                    trip?.tourGuide?.name ?: trip?.picName ?: "Koordinator Tripwise",
                                )
                                (trip?.tourGuide?.licenseNumber)?.takeIf(String::isNotBlank)?.let {
                                    TicketInfo("Lisensi", it)
                                }
                                (trip?.tourGuide?.phone ?: trip?.picPhone)?.takeIf(String::isNotBlank)?.let {
                                    TicketInfo("Kontak Tour Leader", it)
                                }
                                TicketInfo("Total pembayaran", Fmt.currency(reg.amount))
                                TicketInfo("Status", "LUNAS • TERDAFTAR")
                            }
                        }
                    }

                    if (isWaiting) {
                        Button(
                            onClick = { onPayClick(reg.id) },
                            shape = RoundedCornerShape(12.dp),
                            colors = ButtonDefaults.buttonColors(containerColor = OceanPrimary),
                            modifier = Modifier.fillMaxWidth().height(52.dp),
                        ) {
                            Text("Bayar Sekarang", fontWeight = FontWeight.Bold)
                        }
                        OutlinedButton(
                            onClick = { onCheckPayment(reg.id) },
                            shape = RoundedCornerShape(12.dp),
                            modifier = Modifier.fillMaxWidth().height(48.dp),
                        ) {
                            Icon(Icons.Filled.Refresh, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(8.dp))
                            Text("Cek Status Pembayaran")
                        }
                        OutlinedButton(
                            onClick = { onCancelClick(reg.id) },
                            shape = RoundedCornerShape(12.dp),
                            colors = ButtonDefaults.outlinedButtonColors(contentColor = StatusDanger),
                            modifier = Modifier.fillMaxWidth().height(48.dp),
                        ) {
                            Text("Batalkan Pendaftaran")
                        }
                    }

                    Surface(color = OceanSurfaceContainerLowest, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) {
                        Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                            Surface(color = OceanSurfaceContainer, shape = CircleShape, modifier = Modifier.size(40.dp)) {
                                Box(contentAlignment = Alignment.Center) {
                                    Icon(Icons.Filled.SupportAgent, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(20.dp))
                                }
                            }
                            Spacer(Modifier.width(10.dp))
                            Column(modifier = Modifier.weight(1f)) {
                                Text("Butuh Bantuan Trip?", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                                Text("Pusat bantuan darurat 24/7", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
                            }
                            Text("Hubungi", color = OceanPrimary, fontWeight = FontWeight.Bold, fontSize = 12.sp)
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun TicketInfo(label: String, value: String) {
    Column {
        Text(label, style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
        Text(value, style = MaterialTheme.typography.bodyMedium, color = OceanTextPrimary, fontWeight = FontWeight.SemiBold)
    }
}

@Composable
private fun DetailInfoRow(
    icon: androidx.compose.ui.graphics.vector.ImageVector,
    label: String,
    title: String,
    subtitle: String?,
) {
    Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.Top) {
        Surface(color = OceanSurfaceContainer, shape = CircleShape, modifier = Modifier.size(34.dp)) {
            Box(contentAlignment = Alignment.Center) {
                Icon(icon, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(18.dp))
            }
        }
        Spacer(Modifier.width(10.dp))
        Column(modifier = Modifier.weight(1f)) {
            Text(label, style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
            Text(title, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
            if (subtitle != null) Text(subtitle, style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
        }
    }
}
