package com.basecamp.app.ui.announcement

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
import androidx.compose.material.icons.automirrored.filled.Chat
import androidx.compose.material.icons.filled.Campaign
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.FilterList
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Tune
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.basecamp.app.ui.components.ErrorBox
import com.basecamp.app.ui.components.LoadingBox
import com.basecamp.app.ui.components.MessageState
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSecondary
import com.basecamp.app.ui.theme.OceanSurfaceContainer
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanSurfaceContainerLowest
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.OceanTextPrimary
import com.basecamp.app.viewmodel.AnnouncementUiState

@Composable
fun AnnouncementScreen(
    state: AnnouncementUiState,
    onRetry: () -> Unit,
    onProfileClick: () -> Unit,
) {
    var selectedFilter by remember { mutableStateOf("Semua") }
    var readAnnouncementIds by remember { mutableStateOf(emptySet<Int>()) }
    val unreadItems = state.items.filter { it.announcement.id !in readAnnouncementIds }
    val importantItems = state.items.filter {
        it.announcement.title.contains("Penting", ignoreCase = true)
    }
    val filtered = when (selectedFilter) {
        "Belum Dibaca" -> unreadItems
        "Penting" -> importantItems
        else -> state.items
    }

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
                    Surface(color = OceanPrimary, shape = RoundedCornerShape(8.dp), modifier = Modifier.size(34.dp)) {
                        Box(contentAlignment = Alignment.Center) {
                            Text("OT", color = Color.White, fontWeight = FontWeight.Bold, fontSize = 13.sp)
                        }
                    }
                    Spacer(Modifier.width(8.dp))
                    Text("Pengumuman", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                }
                Row {
                    Surface(
                        color = OceanPrimary,
                        shape = CircleShape,
                        modifier = Modifier.size(34.dp),
                        onClick = onProfileClick,
                    ) {
                        Box(contentAlignment = Alignment.Center) {
                            Icon(Icons.Filled.Person, contentDescription = "Profil", tint = Color.White, modifier = Modifier.size(18.dp))
                        }
                    }
                }
            }
        }

        item {
            Row(
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 14.dp),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text("Pusat Informasi", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                    Spacer(Modifier.width(6.dp))
                    Box(modifier = Modifier.size(8.dp).clip(CircleShape).background(OceanPrimary))
                }
                Text(
                    "✓ Tandai Dibaca",
                    style = MaterialTheme.typography.labelMedium,
                    color = OceanPrimary,
                    modifier = Modifier.clickable {
                        readAnnouncementIds = readAnnouncementIds + state.items.map { it.announcement.id }
                    },
                )
            }
        }

        item {
            Row(
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 12.dp),
                horizontalArrangement = Arrangement.spacedBy(8.dp),
            ) {
                AnnouncementFilter("Semua", state.items.size, selectedFilter == "Semua") { selectedFilter = "Semua" }
                AnnouncementFilter("Belum Dibaca", unreadItems.size, selectedFilter == "Belum Dibaca") { selectedFilter = "Belum Dibaca" }
                AnnouncementFilter("Penting", importantItems.size, selectedFilter == "Penting") { selectedFilter = "Penting" }
            }
        }

        item {
            Row(modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 16.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                Text("JULI 2025", style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.Bold, color = OceanTextMuted)
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text("Sinkronisasi otomatis", style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
                }
            }
        }

        item {
            when {
                state.loading -> Box(modifier = Modifier.fillMaxWidth().height(220.dp)) { LoadingBox() }
                state.error != null -> ErrorBox(message = state.error, onRetry = onRetry, modifier = Modifier.fillMaxWidth().height(220.dp))
                filtered.isEmpty() -> MessageState(
                    title = when (selectedFilter) {
                        "Belum Dibaca" -> "Semua pengumuman sudah dibaca"
                        "Penting" -> "Belum ada pengumuman penting"
                        else -> "Belum Ada Pengumuman"
                    },
                    message = if (selectedFilter == "Semua") {
                        "Pengumuman resmi trip terdaftar akan muncul di sini."
                    } else {
                        null
                    },
                    modifier = Modifier.fillMaxWidth().height(220.dp),
                )
            }
        }

        items(filtered) { item ->
            Surface(
                color = OceanSurfaceContainerLowest,
                shape = RoundedCornerShape(12.dp),
                shadowElevation = 1.dp,
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 10.dp),
            ) {
                Column(modifier = Modifier.padding(14.dp)) {
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Surface(color = if (item.announcement.title.contains("Penting", ignoreCase = true)) Color(0xFFFFF8E7) else Color(0xFFD3E3FF), shape = RoundedCornerShape(50)) {
                            Row(modifier = Modifier.padding(horizontal = 9.dp, vertical = 5.dp), verticalAlignment = Alignment.CenterVertically) {
                                Icon(
                                    imageVector = if (item.announcement.title.contains("Penting", ignoreCase = true)) Icons.Filled.FilterList else Icons.Filled.Campaign,
                                    contentDescription = null,
                                    tint = if (item.announcement.title.contains("Penting", ignoreCase = true)) Color(0xFFB28514) else OceanPrimary,
                                    modifier = Modifier.size(14.dp),
                                )
                                Spacer(Modifier.width(5.dp))
                                Text(item.announcement.title.take(24), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold, color = if (item.announcement.title.contains("Penting", ignoreCase = true)) Color(0xFFB28514) else OceanPrimary)
                            }
                        }
                        Text(item.announcement.createdAt ?: "Baru", style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
                    }
                    Spacer(Modifier.height(8.dp))
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Text(item.tripTitle, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = OceanTextPrimary, modifier = Modifier.weight(1f))
                        if (item.announcement.id !in readAnnouncementIds) {
                            Box(modifier = Modifier.size(7.dp).clip(CircleShape).background(OceanPrimary))
                        }
                    }
                    Spacer(Modifier.height(7.dp))
                    Text(item.announcement.body, style = MaterialTheme.typography.bodyMedium, color = OceanTextMuted)
                    Spacer(Modifier.height(10.dp))
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Icon(Icons.Filled.LocationOn, contentDescription = null, tint = OceanSecondary, modifier = Modifier.size(15.dp))
                            Spacer(Modifier.width(4.dp))
                            Text("Trip terdaftar", style = MaterialTheme.typography.labelSmall, color = OceanSecondary)
                        }
                        Icon(Icons.AutoMirrored.Filled.Chat, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(17.dp))
                    }
                }
            }
        }

        item {
            Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 16.dp)) {
                Row(modifier = Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Filled.Campaign, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(22.dp))
                    Spacer(Modifier.width(10.dp))
                    Column {
                        Text("Pengingat Notifikasi Perjalanan", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                        Text("Aktifkan notifikasi agar perubahan jadwal tidak terlewat.", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
                    }
                }
            }
        }
    }
}

@Composable
private fun AnnouncementFilter(label: String, count: Int, selected: Boolean, onClick: () -> Unit) {
    Surface(
        onClick = onClick,
        shape = RoundedCornerShape(50),
        color = if (selected) OceanPrimary else OceanSurfaceContainerLow,
        modifier = Modifier.height(42.dp),
    ) {
        Row(modifier = Modifier.padding(horizontal = 12.dp), verticalAlignment = Alignment.CenterVertically) {
            if (label == "Belum Dibaca") Icon(Icons.AutoMirrored.Filled.Chat, contentDescription = null, tint = if (selected) Color.White else OceanTextPrimary, modifier = Modifier.size(16.dp))
            else if (label == "Penting") Icon(Icons.Filled.Tune, contentDescription = null, tint = if (selected) Color.White else OceanTextPrimary, modifier = Modifier.size(16.dp))
            else Icon(Icons.Filled.CheckCircle, contentDescription = null, tint = if (selected) Color.White else OceanTextPrimary, modifier = Modifier.size(16.dp))
            Spacer(Modifier.width(6.dp))
            Text(label, color = if (selected) Color.White else OceanTextPrimary, fontWeight = FontWeight.SemiBold, fontSize = 12.sp)
            if (label != "Penting" && count > 0) {
                Spacer(Modifier.width(5.dp))
                Text(count.toString(), color = if (selected) OceanPrimary else OceanTextMuted, fontWeight = FontWeight.Bold, fontSize = 11.sp)
            }
        }
    }
}
