package com.basecamp.app.ui.catalog

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowForward
import androidx.compose.material.icons.filled.CalendarToday
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.LocationCity
import androidx.compose.material.icons.filled.Luggage
import androidx.compose.material.icons.filled.Notifications
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.TravelExplore
import androidx.compose.material.icons.filled.Tune
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.Composable
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.focus.FocusRequester
import androidx.compose.ui.focus.focusRequester
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalSoftwareKeyboardController
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.basecamp.app.data.remote.dto.TripPackageDto
import com.basecamp.app.ui.components.ErrorBox
import com.basecamp.app.ui.components.Fmt
import com.basecamp.app.ui.components.LoadingBox
import com.basecamp.app.ui.components.MessageState
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSurfaceContainer
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanTextPrimary
import com.basecamp.app.ui.theme.StatusDanger
import com.basecamp.app.ui.theme.StatusDangerBg
import com.basecamp.app.ui.theme.StatusSuccess
import com.basecamp.app.ui.theme.StatusSuccessBg
import com.basecamp.app.ui.theme.StatusWarning
import com.basecamp.app.ui.theme.StatusWarningBg
import com.basecamp.app.viewmodel.CatalogUiState
import kotlinx.coroutines.delay

private data class ServiceItem(
    val label: String,
    val icon: androidx.compose.ui.graphics.vector.ImageVector,
    val categoryKeywords: List<String> = emptyList(),
    val showAllTrips: Boolean = false,
)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CatalogScreen(
    state: CatalogUiState,
    userName: String,
    isRefreshing: Boolean,
    onRefresh: () -> Unit,
    onProfileClick: () -> Unit,
    onCategorySelected: (Int?) -> Unit,
    onSearchChange: (String) -> Unit,
    onSearchSubmit: () -> Unit,
    onTripClick: (Int) -> Unit,
    onRetry: () -> Unit,
) {
    val greetingName = userName.trim().substringBefore(" ").ifBlank { "Teman" }
    val searchFocusRequester = remember { FocusRequester() }
    val keyboardController = LocalSoftwareKeyboardController.current
    val selectedCategoryName = state.categories
        .firstOrNull { it.id == state.selectedCategoryId }
        ?.name
    val services = listOf(
        ServiceItem("Open Trip", Icons.Filled.TravelExplore, showAllTrips = true),
        ServiceItem("Penginapan", Icons.Filled.LocationCity),
        ServiceItem("Pantai", Icons.Filled.LocationOn, listOf("pantai")),
        ServiceItem("Gunung", Icons.Filled.TravelExplore, listOf("gunung")),
        ServiceItem("Wisata Kota", Icons.Filled.LocationCity, listOf("kota", "budaya")),
        ServiceItem("Keluarga", Icons.Filled.Person),
        ServiceItem("Water Sport", Icons.Filled.TravelExplore),
        ServiceItem("Trip Weekend", Icons.Filled.Luggage),
    )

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
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 16.dp)
                        .padding(top = 12.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Text(
                            text = "Jelajahi",
                            style = MaterialTheme.typography.titleLarge,
                            fontWeight = FontWeight.Bold,
                            color = OceanTextPrimary,
                        )
                    }
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        IconButton(onClick = {
                            searchFocusRequester.requestFocus()
                            keyboardController?.show()
                        }) {
                            Icon(Icons.Filled.Search, contentDescription = "Cari")
                        }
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

                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 16.dp)
                        .padding(top = 12.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Column {
                        Text("Pagi, $greetingName", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                        Text("Mulai petualanganmu hari ini", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                    Box(modifier = Modifier.size(40.dp).clip(CircleShape).background(OceanSurfaceContainerLow), contentAlignment = Alignment.Center) {
                        Icon(Icons.Filled.Notifications, contentDescription = "Notifikasi", modifier = Modifier.size(22.dp), tint = OceanTextPrimary)
                        Box(modifier = Modifier.align(Alignment.TopEnd).padding(top = 8.dp, end = 8.dp).size(7.dp).clip(CircleShape).background(Color(0xFFBA1A1A)))
                    }
                }

                OutlinedTextField(
                    value = state.search,
                    onValueChange = onSearchChange,
                    placeholder = { Text("Cari trip, destinasi, atau aktivitas...", fontSize = 13.sp) },
                    leadingIcon = { Icon(Icons.Filled.Search, contentDescription = null, tint = MaterialTheme.colorScheme.outline) },
                    trailingIcon = {
                        IconButton(onClick = onSearchSubmit) {
                            Icon(Icons.Filled.Tune, contentDescription = "Filter", tint = OceanPrimary)
                        }
                    },
                    singleLine = true,
                    shape = RoundedCornerShape(12.dp),
                    keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search),
                    keyboardActions = KeyboardActions(onSearch = { onSearchSubmit() }),
                    colors = OutlinedTextFieldDefaults.colors(
                        unfocusedBorderColor = Color.Transparent,
                        focusedBorderColor = OceanPrimary,
                        unfocusedContainerColor = OceanSurfaceContainerLow,
                        focusedContainerColor = Color.White,
                    ),
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 16.dp)
                        .padding(top = 12.dp)
                        .height(52.dp)
                        .focusRequester(searchFocusRequester),
                )
            }

            item {
                PromoCarousel(trips = state.trips, onTripClick = onTripClick)
            }

            item {
                Column(modifier = Modifier.padding(top = 16.dp)) {
                    LazyRow(
                        contentPadding = PaddingValues(horizontal = 16.dp),
                        horizontalArrangement = Arrangement.spacedBy(12.dp),
                    ) {
                        items(services) { service ->
                            val matchingCategory = state.categories.firstOrNull { category ->
                                service.categoryKeywords.any { keyword ->
                                    category.name.contains(keyword, ignoreCase = true)
                                }
                            }
                            val isSelectable = service.showAllTrips || matchingCategory != null
                            Column(
                                horizontalAlignment = Alignment.CenterHorizontally,
                                modifier = Modifier
                                    .width(72.dp)
                                    .then(
                                        if (isSelectable) {
                                            Modifier.clickable {
                                                if (service.showAllTrips) {
                                                    onCategorySelected(null)
                                                } else {
                                                    matchingCategory?.let { onCategorySelected(it.id) }
                                                }
                                            }
                                        } else {
                                            Modifier
                                        },
                                    ),
                            ) {
                                Surface(color = Color.White, shape = RoundedCornerShape(14.dp), shadowElevation = 1.dp, modifier = Modifier.size(56.dp)) {
                                    Box(contentAlignment = Alignment.Center) {
                                        Icon(service.icon, contentDescription = service.label, tint = when (service.label) {
                                            "Pantai" -> Color(0xFF006688)
                                            "Gunung" -> OceanPrimary
                                            else -> OceanTextPrimary
                                        }, modifier = Modifier.size(24.dp))
                                    }
                                }
                                Spacer(Modifier.height(6.dp))
                                Text(service.label, style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.SemiBold, maxLines = 1, overflow = TextOverflow.Ellipsis)
                            }
                        }
                    }
                }
            }

            item {
                LazyRow(
                    contentPadding = PaddingValues(horizontal = 16.dp),
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    modifier = Modifier.padding(top = 14.dp),
                ) {
                    item {
                        CategoryChip("Semua", state.selectedCategoryId == null) { onCategorySelected(null) }
                    }
                    items(state.categories) { category ->
                        CategoryChip(category.name, state.selectedCategoryId == category.id) { onCategorySelected(category.id) }
                    }
                }
            }

            item {
                Row(modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 18.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Text(
                            selectedCategoryName?.let { "Trip kategori $it" } ?: "Trip Terpopuler",
                            style = MaterialTheme.typography.titleLarge,
                            fontWeight = FontWeight.Bold,
                            color = OceanTextPrimary,
                        )
                        Spacer(Modifier.width(6.dp))
                        Box(modifier = Modifier.size(6.dp).clip(CircleShape).background(OceanPrimary))
                    }
                    Text(
                        "Lihat Semua",
                        color = OceanPrimary,
                        fontWeight = FontWeight.Bold,
                        fontSize = 12.sp,
                        modifier = Modifier.clickable { onCategorySelected(null) },
                    )
                }
            }

            item {
                when {
                    state.loading -> LoadingBox(Modifier.fillMaxWidth().height(220.dp))
                    state.error != null -> ErrorBox(message = state.error, onRetry = onRetry, modifier = Modifier.fillMaxWidth().height(220.dp))
                    state.trips.isEmpty() -> MessageState(
                        title = selectedCategoryName?.let { "Belum ada trip di kategori $it" } ?: "Belum Ada Open Trip",
                        message = if (selectedCategoryName != null) {
                            "Coba kategori lain atau tampilkan semua trip."
                        } else {
                            "Coba kata kunci atau kategori lain."
                        },
                        actionLabel = if (selectedCategoryName != null) "Lihat semua trip" else null,
                        onAction = if (selectedCategoryName != null) {
                            { onCategorySelected(null) }
                        } else {
                            null
                        },
                        modifier = Modifier.fillMaxWidth().height(220.dp),
                    )
                    else -> {
                        val popular = state.trips.take(4)
                        Row(modifier = Modifier.padding(horizontal = 16.dp).padding(top = 10.dp), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                            popular.take(2).forEach { trip ->
                                Box(modifier = Modifier.weight(1f)) { PopularTripCard(trip, onTripClick) }
                            }
                            if (popular.size == 1) Spacer(Modifier.weight(1f))
                        }
                    }
                }
            }

            if (state.trips.isNotEmpty()) {
                item {
                    Row(modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 18.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                        Column {
                            Text("Trip Akhir Pekan Singkat", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                            Text("Liburan efisien tanpa pergi cuti kerja", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                    }
                }

                item {
                    val trip = state.trips.first()
                    WeekendTripCard(trip = trip, onClick = { onTripClick(trip.id) })
                }

                // Daftar lengkap: memastikan trip baru (termasuk hasil duplikasi
                // batch) tetap bisa ditemukan walau tanggalnya paling akhir.
                item {
                    Row(
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 22.dp),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text(
                            "Semua Open Trip",
                            style = MaterialTheme.typography.titleLarge,
                            fontWeight = FontWeight.Bold,
                            color = OceanTextPrimary,
                        )
                        Text(
                            "${state.trips.size} paket",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                        )
                    }
                }

                items(state.trips.chunked(2)) { rowTrips ->
                    Row(
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 10.dp),
                        horizontalArrangement = Arrangement.spacedBy(12.dp),
                    ) {
                        rowTrips.forEach { trip ->
                            Box(modifier = Modifier.weight(1f)) {
                                PopularTripCard(trip, onTripClick)
                            }
                        }
                        if (rowTrips.size == 1) Spacer(Modifier.weight(1f))
                    }
                }

                item { Spacer(Modifier.height(8.dp)) }
            }
        }
    }
}

@Composable
private fun PromoCarousel(
    trips: List<TripPackageDto>,
    onTripClick: (Int) -> Unit,
) {
    val slides = trips.take(5)
    val pageCount = maxOf(1, slides.size)
    val pagerState = rememberPagerState(pageCount = { pageCount })

    LaunchedEffect(pageCount) {
        if (pagerState.currentPage >= pageCount) pagerState.scrollToPage(0)
    }

    LaunchedEffect(slides.size) {
        while (slides.size > 1) {
            delay(4_000)
            if (!pagerState.isScrollInProgress) {
                pagerState.animateScrollToPage((pagerState.currentPage + 1) % slides.size)
            }
        }
    }

    Column(modifier = Modifier.padding(top = 16.dp)) {
        HorizontalPager(
            state = pagerState,
            pageSpacing = 12.dp,
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp)
                .height(160.dp),
        ) { page ->
            val trip = slides.getOrNull(page)
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .clip(RoundedCornerShape(16.dp))
                    .background(Color(0xFF174E73))
                    .clickable(enabled = trip != null) { trip?.let { onTripClick(it.id) } },
            ) {
                trip?.coverImage?.takeIf(String::isNotBlank)?.let { imageUrl ->
                    AsyncImage(
                        model = imageUrl,
                        contentDescription = trip.title,
                        contentScale = ContentScale.Crop,
                        modifier = Modifier.fillMaxSize(),
                    )
                }
                Box(modifier = Modifier.fillMaxSize().background(Color.Black.copy(alpha = 0.4f)))
                Column(
                    modifier = Modifier.fillMaxSize().padding(16.dp),
                    verticalArrangement = Arrangement.SpaceBetween,
                ) {
                    Column {
                        Surface(
                            color = Color(0xFF74F8E4),
                            shape = RoundedCornerShape(50),
                            modifier = Modifier.padding(bottom = 8.dp),
                        ) {
                            Text(
                                text = if (trip == null) "JELAJAHI OPEN TRIP" else "OPEN TRIP PILIHAN",
                                modifier = Modifier.padding(horizontal = 10.dp, vertical = 5.dp),
                                color = OceanTextPrimary,
                                fontSize = 11.sp,
                                fontWeight = FontWeight.Bold,
                            )
                        }
                        Text(
                            text = trip?.title ?: "Temukan perjalanan seru bersama Tripwise",
                            color = Color.White,
                            style = MaterialTheme.typography.titleLarge,
                            fontWeight = FontWeight.Bold,
                            maxLines = 2,
                        )
                        Text(
                            text = trip?.destination ?: "Pilih destinasi favoritmu dari katalog trip.",
                            color = Color.White.copy(alpha = 0.88f),
                            style = MaterialTheme.typography.bodySmall,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                        )
                    }
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.Bottom,
                    ) {
                        if (trip != null) {
                            Surface(
                                color = Color.White,
                                shape = RoundedCornerShape(8.dp),
                                onClick = { onTripClick(trip.id) },
                            ) {
                                Row(
                                    modifier = Modifier.padding(horizontal = 12.dp, vertical = 9.dp),
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Text("Lihat Promo", color = OceanPrimary, fontWeight = FontWeight.Bold, fontSize = 13.sp)
                                    Spacer(Modifier.width(4.dp))
                                    Icon(
                                        Icons.AutoMirrored.Filled.ArrowForward,
                                        contentDescription = null,
                                        tint = OceanPrimary,
                                        modifier = Modifier.size(16.dp),
                                    )
                                }
                            }
                        } else {
                            Spacer(Modifier.height(1.dp))
                        }
                    }
                }
            }
        }

        if (slides.size > 1) {
            Row(
                modifier = Modifier.fillMaxWidth().padding(top = 10.dp),
                horizontalArrangement = Arrangement.Center,
            ) {
                repeat(slides.size) { index ->
                    Box(
                        modifier = Modifier
                            .padding(horizontal = 3.dp)
                            .width(if (index == pagerState.currentPage) 16.dp else 6.dp)
                            .height(6.dp)
                            .clip(CircleShape)
                            .background(
                                if (index == pagerState.currentPage) OceanPrimary
                                else OceanPrimary.copy(alpha = 0.35f),
                            ),
                    )
                }
            }
        }
    }
}

@Composable
private fun CategoryChip(label: String, selected: Boolean, onClick: () -> Unit) {
    Surface(
        onClick = onClick,
        shape = RoundedCornerShape(50),
        color = if (selected) OceanPrimary else OceanSurfaceContainerLow,
    ) {
        Text(
            text = label,
            modifier = Modifier.padding(horizontal = 16.dp, vertical = 9.dp),
            color = if (selected) Color.White else MaterialTheme.colorScheme.onSurfaceVariant,
            fontSize = 13.sp,
            fontWeight = FontWeight.SemiBold,
        )
    }
}

@Composable
private fun PopularTripCard(trip: TripPackageDto, onTripClick: (Int) -> Unit) {
    Card(
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = Color.White),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
        modifier = Modifier.fillMaxWidth().clickable { onTripClick(trip.id) },
    ) {
        Column {
            Box(modifier = Modifier.fillMaxWidth().aspectRatio(4f / 3f).background(OceanSurfaceContainer)) {
                AsyncImage(model = trip.coverImage, contentDescription = trip.title, contentScale = ContentScale.Crop, modifier = Modifier.fillMaxSize())
                Surface(color = Color(0xCC19324D), shape = RoundedCornerShape(50), modifier = Modifier.align(Alignment.TopStart).padding(8.dp)) {
                    Text("${trip.departureDate ?: "-"}", modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp), color = Color.White, fontSize = 10.sp)
                }
                val slots = trip.availableSlots ?: 0
                Surface(
                    color = if (slots <= 2) StatusDangerBg else StatusSuccessBg,
                    shape = RoundedCornerShape(6.dp),
                    modifier = Modifier.align(Alignment.BottomEnd).padding(8.dp),
                ) {
                    Text("Sisa $slots kuota", modifier = Modifier.padding(horizontal = 7.dp, vertical = 4.dp), color = if (slots <= 2) StatusDanger else StatusSuccess, fontSize = 10.sp, fontWeight = FontWeight.Bold)
                }
            }
            Column(modifier = Modifier.padding(10.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Filled.LocationOn, contentDescription = null, tint = MaterialTheme.colorScheme.outline, modifier = Modifier.size(13.dp))
                    Spacer(Modifier.width(3.dp))
                    Text(trip.destination, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1, overflow = TextOverflow.Ellipsis)
                }
                Spacer(Modifier.height(4.dp))
                Text(trip.title, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = OceanTextPrimary, maxLines = 2, minLines = 2, overflow = TextOverflow.Ellipsis)
                Spacer(Modifier.height(8.dp))
                Text("Mulai", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                Text(Fmt.currency(trip.price), style = MaterialTheme.typography.titleMedium, color = OceanPrimary, fontWeight = FontWeight.Bold)
            }
        }
    }
}

@Composable
private fun WeekendTripCard(trip: TripPackageDto, onClick: () -> Unit) {
    Card(
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = Color.White),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(top = 10.dp).clickable(onClick = onClick),
    ) {
        Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
            Box(modifier = Modifier.size(92.dp, 110.dp).clip(RoundedCornerShape(12.dp)).background(OceanSurfaceContainer)) {
                AsyncImage(model = trip.coverImage, contentDescription = trip.title, contentScale = ContentScale.Crop, modifier = Modifier.fillMaxSize())
                Surface(color = Color(0xCC19324D), shape = RoundedCornerShape(50), modifier = Modifier.align(Alignment.TopStart).padding(8.dp)) {
                    Text("2H1M", modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp), color = Color.White, fontSize = 10.sp, fontWeight = FontWeight.Bold)
                }
            }
            Spacer(Modifier.width(12.dp))
            Column(modifier = Modifier.weight(1f)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Filled.LocationOn, contentDescription = null, tint = MaterialTheme.colorScheme.outline, modifier = Modifier.size(14.dp))
                    Spacer(Modifier.width(3.dp))
                    Text(trip.destination, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1)
                }
                Spacer(Modifier.height(4.dp))
                Text(trip.title, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = OceanTextPrimary, maxLines = 2)
                Spacer(Modifier.height(4.dp))
                Text(trip.departureDate?.let { "Keberangkatan $it" } ?: "Jadwal akan diumumkan", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                Spacer(Modifier.height(8.dp))
                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                    Column {
                        Text("Mulai", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        Text(Fmt.currency(trip.price), style = MaterialTheme.typography.titleMedium, color = OceanPrimary, fontWeight = FontWeight.Bold)
                    }
                    Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(8.dp), onClick = onClick) {
                        Row(modifier = Modifier.padding(horizontal = 10.dp, vertical = 8.dp), verticalAlignment = Alignment.CenterVertically) {
                            Text("Detail", color = OceanPrimary, fontWeight = FontWeight.Bold, fontSize = 12.sp)
                            Icon(Icons.AutoMirrored.Filled.ArrowForward, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(14.dp))
                        }
                    }
                }
            }
        }
    }
}
