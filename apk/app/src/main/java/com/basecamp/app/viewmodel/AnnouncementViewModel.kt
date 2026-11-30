package com.basecamp.app.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.basecamp.app.data.ApiResult
import com.basecamp.app.data.remote.dto.AnnouncementDto
import com.basecamp.app.data.repository.RegistrationRepository
import com.basecamp.app.data.repository.TripRepository
import com.basecamp.app.di.ServiceLocator
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

data class AnnouncementItem(
    val announcement: AnnouncementDto,
    val tripTitle: String,
)

data class AnnouncementUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val items: List<AnnouncementItem> = emptyList(),
)

class AnnouncementViewModel(
    private val registrationRepository: RegistrationRepository = ServiceLocator.registrationRepository,
    private val tripRepository: TripRepository = ServiceLocator.tripRepository,
) : ViewModel() {
    private val _state = MutableStateFlow(AnnouncementUiState())
    val state: StateFlow<AnnouncementUiState> = _state.asStateFlow()

    fun load() {
        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            when (val result = registrationRepository.myRegistrations()) {
                is ApiResult.Success -> {
                    val paidRegistrations = result.data.filter { it.status == "terdaftar" }
                    val items = mutableListOf<AnnouncementItem>()
                    paidRegistrations.forEach { registration ->
                        val tripId = registration.tripPackageId
                        when (val announcements = tripRepository.announcements(tripId)) {
                            is ApiResult.Success -> announcements.data.forEach { announcement ->
                                items += AnnouncementItem(
                                    announcement = announcement,
                                    tripTitle = registration.tripPackage?.title ?: "Paket Open Trip",
                                )
                            }
                            is ApiResult.Error -> Unit
                        }
                    }
                    _state.update { it.copy(loading = false, items = items.sortedByDescending { item -> item.announcement.createdAt.orEmpty() }) }
                }
                is ApiResult.Error -> _state.update { it.copy(loading = false, error = result.message) }
            }
        }
    }
}
