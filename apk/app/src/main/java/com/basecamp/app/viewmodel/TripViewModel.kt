package com.basecamp.app.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.basecamp.app.data.ApiResult
import com.basecamp.app.data.remote.dto.AnnouncementDto
import com.basecamp.app.data.remote.dto.CategoryDto
import com.basecamp.app.data.remote.dto.TripPackageDto
import com.basecamp.app.data.repository.TripRepository
import com.basecamp.app.di.ServiceLocator
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

data class CatalogUiState(
    val loading: Boolean = true,
    val isRefreshing: Boolean = false,
    val error: String? = null,
    val categories: List<CategoryDto> = emptyList(),
    val trips: List<TripPackageDto> = emptyList(),
    val selectedCategoryId: Int? = null,
    val search: String = "",
)

data class TripDetailUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val trip: TripPackageDto? = null,
    val announcements: List<AnnouncementDto> = emptyList(),
)

class TripViewModel(
    private val repository: TripRepository = ServiceLocator.tripRepository,
) : ViewModel() {

    private val _catalog = MutableStateFlow(CatalogUiState())
    val catalog: StateFlow<CatalogUiState> = _catalog.asStateFlow()

    // Waktu (epoch ms) katalog terakhir berhasil dimuat, dipakai untuk
    // refresh otomatis saat pengguna kembali ke layar katalog.
    private var lastLoadedAt: Long = 0L

    private val _detail = MutableStateFlow(TripDetailUiState())
    val detail: StateFlow<TripDetailUiState> = _detail.asStateFlow()

    init {
        loadCategories()
        loadTrips()
    }

    fun loadTrips() {
        viewModelScope.launch {
            _catalog.update { it.copy(loading = true, error = null) }
            val state = _catalog.value
            when (val result = repository.trips(state.selectedCategoryId, state.search)) {
                is ApiResult.Success -> {
                    lastLoadedAt = System.currentTimeMillis()
                    _catalog.update {
                        it.copy(loading = false, trips = result.data, error = null)
                    }
                }
                is ApiResult.Error -> _catalog.update {
                    it.copy(loading = false, error = result.message)
                }
            }
        }
    }

    /**
     * Muat ulang katalog tanpa menutupi layar dengan loading penuh.
     * Dipakai oleh gesture tarik-untuk-refresh.
     */
    fun refresh() {
        if (_catalog.value.isRefreshing || _catalog.value.loading) return

        _catalog.update { it.copy(isRefreshing = true) }

        viewModelScope.launch {
            when (val categories = repository.categories()) {
                is ApiResult.Success -> _catalog.update { it.copy(categories = categories.data) }
                is ApiResult.Error -> Unit
            }

            val state = _catalog.value
            when (val result = repository.trips(state.selectedCategoryId, state.search)) {
                is ApiResult.Success -> {
                    lastLoadedAt = System.currentTimeMillis()
                    _catalog.update {
                        it.copy(
                            isRefreshing = false,
                            loading = false,
                            trips = result.data,
                            error = null,
                        )
                    }
                }
                is ApiResult.Error -> _catalog.update {
                    it.copy(isRefreshing = false, loading = false, error = result.message)
                }
            }
        }
    }

    /**
     * Refresh otomatis saat layar katalog kembali aktif (mis. setelah admin
     * mempublikasikan trip baru), dengan batas agar tidak spam request.
     */
    fun refreshIfStale(maxAgeMs: Long = 30_000L) {
        if (_catalog.value.loading) return

        if (System.currentTimeMillis() - lastLoadedAt >= maxAgeMs) {
            refresh()
        }
    }

    private fun loadCategories() {
        viewModelScope.launch {
            when (val result = repository.categories()) {
                is ApiResult.Success -> _catalog.update { it.copy(categories = result.data) }
                is ApiResult.Error -> Unit
            }
        }
    }

    fun selectCategory(categoryId: Int?) {
        _catalog.update { it.copy(selectedCategoryId = categoryId) }
        loadTrips()
    }

    fun updateSearch(query: String) {
        _catalog.update { it.copy(search = query) }
    }

    fun submitSearch() = loadTrips()

    fun loadTripDetail(id: Int) {
        viewModelScope.launch {
            _detail.update { it.copy(loading = true, error = null) }
            when (val result = repository.tripDetail(id)) {
                is ApiResult.Success -> {
                    _detail.update { it.copy(loading = false, trip = result.data) }
                    loadAnnouncements(id)
                }
                is ApiResult.Error -> {
                    _detail.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    private fun loadAnnouncements(tripId: Int) {
        viewModelScope.launch {
            when (val result = repository.announcements(tripId)) {
                is ApiResult.Success -> _detail.update { it.copy(announcements = result.data) }
                is ApiResult.Error -> Unit
            }
        }
    }
}
