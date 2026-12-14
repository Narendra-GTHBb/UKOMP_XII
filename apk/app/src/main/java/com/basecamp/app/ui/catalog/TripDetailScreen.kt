package com.basecamp.app.ui.catalog

import android.content.Intent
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
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Campaign
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Schedule
import androidx.compose.material.icons.filled.Share
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.basecamp.app.ui.components.ErrorBox
import com.basecamp.app.ui.components.Fmt
import com.basecamp.app.ui.components.LoadingBox
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSecondary
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanTertiary
import com.basecamp.app.ui.theme.OceanTextPrimary
import com.basecamp.app.ui.theme.StatusDanger
import com.basecamp.app.ui.theme.StatusSuccess
import com.basecamp.app.viewmodel.TripDetailUiState

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun TripDetailScreen(
    state: TripDetailUiState,
    onBack: () -> Unit,
    onRegisterClick: (Int) -> Unit,
    onRetry: () -> Unit,
) {
    val context = LocalContext.current

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Detail Trip", fontWeight = FontWeight.Bold, maxLines = 1) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Kembali")
                    }
                },
                actions = {
                    IconButton(
                        onClick = {
                            state.trip?.let { trip ->
                                val sendIntent = Intent(Intent.ACTION_SEND).apply {
                                    type = "text/plain"
                                    putExtra(
                                        Intent.EXTRA_TEXT,
                                        "${trip.title} di ${trip.destination} — Tripwise.",
                                    )
                                }
                                context.startActivity(Intent.createChooser(sendIntent, "Bagikan trip"))
                            }
                        },
                        enabled = state.trip != null,
                    ) {
                        Icon(Icons.Filled.Share, contentDescription = "Bagikan")
                    }
                },
            )
        },
        bottomBar = {
            state.trip?.let { trip ->
                val available = (trip.availableSlots ?: 0) > 0
                Surface(
                    color = MaterialTheme.colorScheme.surface,
                    shadowElevation = 10.dp,
                ) {
                    Row(
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 12.dp),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Column {
                            Text("Total per orang", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            Text(Fmt.currency(trip.price), style = MaterialTheme.typography.titleLarge, color = OceanPrimary, fontWeight = FontWeight.Bold)
                        }
                        Button(
                            onClick = { onRegisterClick(trip.id) },
                            enabled = available,
                            shape = RoundedCornerShape(10.dp),
                            colors = ButtonDefaults.buttonColors(containerColor = OceanPrimary),
                            modifier = Modifier.height(48.dp),
                        ) {
                            Text(if (available) "Daftar Sekarang" else "Slot Penuh", fontWeight = FontWeight.Bold)
                        }
                    }
                }
            }
        },
    ) { padding ->
        when {
            state.loading -> LoadingBox(Modifier.padding(padding))
            state.error != null -> ErrorBox(message = state.error, onRetry = onRetry, modifier = Modifier.padding(padding))
            state.trip != null -> {
                val trip = state.trip
                val slots = trip.availableSlots ?: 0
                val used = (trip.quota - slots).coerceAtLeast(0)
                val progress = if (trip.quota > 0) used.toFloat() / trip.quota.toFloat() else 0f
                val itineraryLines = trip.itinerary.orEmpty()
                    .split('\n')
                    .map { it.trim() }
                    .filter { it.isNotBlank() }

                // Galeri: cover utama + foto tambahan, tanpa duplikasi URL.
                val galleryImages = remember(trip.id, trip.coverImage, trip.images) {
                    buildList {
                        trip.coverImage?.takeIf { it.isNotBlank() }?.let { add(it) }
                        trip.images.forEach { image ->
                            if (image.url.isNotBlank() && !contains(image.url)) {
                                add(image.url)
                            }
                        }
                    }
                }
                val galleryPager = rememberPagerState(pageCount = { maxOf(1, galleryImages.size) })

                Column(
                    modifier = Modifier
                        .fillMaxSize()
                        .padding(padding)
                        .verticalScroll(rememberScrollState()),
                ) {
                    Box(modifier = Modifier.fillMaxWidth().height(240.dp).background(OceanSurfaceContainerLow)) {
                        if (galleryImages.isNotEmpty()) {
                            HorizontalPager(
                                state = galleryPager,
                                modifier = Modifier.fillMaxSize(),
                            ) { page ->
                                AsyncImage(
                                    model = galleryImages[page],
                                    contentDescription = "${trip.title} - foto ${page + 1}",
                                    contentScale = ContentScale.Crop,
                                    modifier = Modifier.fillMaxSize(),
                                )
                            }
                        } else {
                            AsyncImage(
                                model = null,
                                contentDescription = trip.title,
                                contentScale = ContentScale.Crop,
                                modifier = Modifier.fillMaxSize(),
                            )
                        }

                        Box(modifier = Modifier.fillMaxSize().background(Color.Black.copy(alpha = 0.18f)))

                        if (galleryImages.size > 1) {
                            Surface(
                                color = Color.Black.copy(alpha = 0.55f),
                                shape = RoundedCornerShape(50),
                                modifier = Modifier.align(Alignment.TopEnd).padding(12.dp),
                            ) {
                                Text(
                                    text = "${galleryPager.currentPage + 1}/${galleryImages.size}",
                                    color = Color.White,
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.Bold,
                                    modifier = Modifier.padding(horizontal = 10.dp, vertical = 5.dp),
                                )
                            }
                        }

                        Row(
                            modifier = Modifier.align(Alignment.BottomStart).fillMaxWidth().padding(16.dp),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Surface(color = Color(0xFF74F8E4), shape = RoundedCornerShape(50)) {
                                Row(modifier = Modifier.padding(horizontal = 10.dp, vertical = 6.dp), verticalAlignment = Alignment.CenterVertically) {
                                    Icon(Icons.Filled.Verified, contentDescription = null, tint = OceanTextPrimary, modifier = Modifier.size(14.dp))
                                    Spacer(Modifier.width(5.dp))
                                    Text("Trip Terverifikasi", color = OceanTextPrimary, fontSize = 11.sp, fontWeight = FontWeight.Bold)
                                }
                            }
                            Surface(color = Color.White.copy(alpha = 0.92f), shape = RoundedCornerShape(50)) {
                                Row(modifier = Modifier.padding(horizontal = 10.dp, vertical = 6.dp), verticalAlignment = Alignment.CenterVertically) {
                                    Icon(Icons.Filled.Schedule, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(14.dp))
                                    Spacer(Modifier.width(5.dp))
                                    Text(trip.duration ?: "-", color = OceanTextPrimary, fontSize = 11.sp, fontWeight = FontWeight.Bold)
                                }
                            }
                        }
                    }

                    Column(modifier = Modifier.padding(horizontal = 16.dp).padding(top = 18.dp, bottom = 28.dp), verticalArrangement = Arrangement.spacedBy(20.dp)) {
                        Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            Text(trip.title, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Icon(Icons.Filled.LocationOn, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(18.dp))
                                Spacer(Modifier.width(5.dp))
                                Text(trip.destination, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold, color = OceanTextPrimary)
                            }
                            Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) {
                                Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    Row(verticalAlignment = Alignment.CenterVertically) {
                                        Icon(Icons.Filled.Schedule, contentDescription = null, tint = OceanSecondary, modifier = Modifier.size(17.dp))
                                        Spacer(Modifier.width(7.dp))
                                        Text(
                                            "${trip.departureDate ?: "-"}${trip.departureTime?.let { " ${it.take(5)}" } ?: ""} - ${trip.returnDate ?: "-"}${trip.returnTime?.let { " ${it.take(5)}" } ?: ""}",
                                            style = MaterialTheme.typography.bodySmall,
                                            color = OceanTextPrimary,
                                        )
                                    }
                                    trip.timelineLabel?.takeIf { it.isNotBlank() }?.let { label ->
                                        Text(
                                            label,
                                            style = MaterialTheme.typography.labelSmall,
                                            fontWeight = FontWeight.SemiBold,
                                            color = OceanSecondary,
                                        )
                                    }
                                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                        Text(
                                            "Sisa ${slots} kuota dari ${trip.quota} peserta",
                                            style = MaterialTheme.typography.labelMedium,
                                            color = if (slots > 0) StatusDanger else StatusDanger,
                                        )
                                        Box(modifier = Modifier.width(72.dp).height(7.dp).clip(CircleShape).background(OceanSurfaceContainerLow)) {
                                            Box(modifier = Modifier.fillMaxWidth(progress.coerceIn(0f, 1f)).height(7.dp).clip(CircleShape).background(OceanPrimary))
                                        }
                                    }
                                }
                            }
                        }

                        DetailSectionTitle("Ringkasan Perjalanan")
                        Text(
                            trip.description ?: "Petualangan open trip yang memadukan destinasi alam, koordinasi tour leader, dan pengalaman bersama komunitas.",
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )

                        if (itineraryLines.isNotEmpty()) {
                            DetailSectionTitle("Itinerary Singkat")
                            Column(modifier = Modifier.padding(start = 4.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                                itineraryLines.take(3).forEachIndexed { index, line ->
                                    val dotColor = when (index) { 0 -> OceanPrimary; 1 -> OceanSecondary; else -> OceanTertiary }
                                    Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.Top) {
                                        Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                            Box(modifier = Modifier.size(12.dp).clip(CircleShape).background(dotColor))
                                            if (index < itineraryLines.take(3).size - 1) {
                                                Box(modifier = Modifier.width(2.dp).height(58.dp).background(OceanSurfaceContainerLow))
                                            }
                                        }
                                        Spacer(Modifier.width(10.dp))
                                        Surface(color = Color.White, shape = RoundedCornerShape(12.dp), shadowElevation = 1.dp, modifier = Modifier.weight(1f)) {
                                            Text(line, modifier = Modifier.padding(12.dp), style = MaterialTheme.typography.bodySmall, color = OceanTextPrimary)
                                        }
                                    }
                                }
                            }
                        }

                        DetailSectionTitle("Lokasi Titik Kumpul")
                        Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) {
                            Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                                Row(verticalAlignment = Alignment.Top) {
                                    Surface(color = Color(0xFFD3E3FF), shape = CircleShape, modifier = Modifier.size(38.dp)) {
                                        Box(contentAlignment = Alignment.Center) {
                                            Icon(Icons.Filled.LocationOn, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(20.dp))
                                        }
                                    }
                                    Spacer(Modifier.width(10.dp))
                                    Column {
                                        Text(trip.meetingPoint ?: "Lokasi kumpul akan dikonfirmasi Tour Leader", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                                        if (!trip.meetingTime.isNullOrBlank()) {
                                            Text("Jam kumpul ${trip.meetingTime}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                        }
                                    }
                                }
                                if (!trip.picName.isNullOrBlank()) {
                                    Row(verticalAlignment = Alignment.CenterVertically) {
                                        Icon(Icons.Filled.Campaign, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(18.dp))
                                        Spacer(Modifier.width(7.dp))
                                        Text("Tour Leader: ${trip.picName}${trip.picPhone?.let { " • $it" }.orEmpty()}", style = MaterialTheme.typography.bodySmall, color = OceanTextPrimary)
                                    }
                                }
                            }
                        }

                        DetailSectionTitle("Termasuk dalam Paket")
                        Surface(color = Color.White, shape = RoundedCornerShape(12.dp), shadowElevation = 1.dp, modifier = Modifier.fillMaxWidth()) {
                            val includes = listOf(
                                "Transportasi dan pengemudi selama perjalanan",
                                "Tiket area wisata sesuai itinerary",
                                "Penginapan bersama sesuai paket",
                                "Tour Leader dan koordinasi lapangan",
                                "Asuransi perjalanan wisata",
                            )
                            Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                                includes.forEach { item ->
                                    Row(verticalAlignment = Alignment.CenterVertically) {
                                        Box(modifier = Modifier.size(20.dp).clip(CircleShape).background(Color(0xFFB9F2E4)), contentAlignment = Alignment.Center) {
                                            Icon(Icons.Filled.CheckCircle, contentDescription = null, tint = OceanTertiary, modifier = Modifier.size(14.dp))
                                        }
                                        Spacer(Modifier.width(9.dp))
                                        Text(item, style = MaterialTheme.typography.bodySmall, color = OceanTextPrimary)
                                    }
                                }
                            }
                        }

                        if (!trip.bringList.isNullOrBlank()) {
                            DetailSectionTitle("Perlengkapan Wajib Bawa")
                            Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) {
                                Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                    trip.bringList.split(',', '\n').map { it.trim() }.filter { it.isNotBlank() }.forEach { item ->
                                        Row(verticalAlignment = Alignment.Top) {
                                            Text("•", color = OceanPrimary, fontWeight = FontWeight.Bold)
                                            Spacer(Modifier.width(8.dp))
                                            Text(item, style = MaterialTheme.typography.bodySmall, color = OceanTextPrimary)
                                        }
                                    }
                                }
                            }
                        }

                        if (state.announcements.isNotEmpty()) {
                            DetailSectionTitle("Pengumuman Penyelenggara")
                            state.announcements.take(2).forEach { announcement ->
                                Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth().padding(bottom = 8.dp)) {
                                    Column(modifier = Modifier.padding(12.dp)) {
                                        Text(announcement.title, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                                        Spacer(Modifier.height(3.dp))
                                        Text(announcement.body, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun DetailSectionTitle(title: String) {
    Row(verticalAlignment = Alignment.CenterVertically) {
        Box(modifier = Modifier.width(4.dp).height(18.dp).clip(RoundedCornerShape(50)).background(OceanPrimary))
        Spacer(Modifier.width(8.dp))
        Text(title, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
    }
}
