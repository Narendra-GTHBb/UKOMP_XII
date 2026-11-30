package com.basecamp.app.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.basecamp.app.data.ApiResult
import com.basecamp.app.data.remote.dto.SnapPayDto
import com.basecamp.app.data.remote.dto.TripRegistrationDto
import com.basecamp.app.data.repository.RegistrationRepository
import com.basecamp.app.di.ServiceLocator
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

data class RegistrationFormUiState(
    val submitting: Boolean = false,
    val error: String? = null,
    val createdRegistration: TripRegistrationDto? = null,
)

data class MyTripsUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val registrations: List<TripRegistrationDto> = emptyList(),
)

data class PaymentUiState(
    val loading: Boolean = false,
    val error: String? = null,
    val snapData: SnapPayDto? = null,
    val syncedStatus: String? = null,
)

data class RegistrationDetailUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val registration: TripRegistrationDto? = null,
)

class RegistrationViewModel(
    private val repository: RegistrationRepository = ServiceLocator.registrationRepository,
) : ViewModel() {

    private val _form = MutableStateFlow(RegistrationFormUiState())
    val form: StateFlow<RegistrationFormUiState> = _form.asStateFlow()

    private val _myTrips = MutableStateFlow(MyTripsUiState())
    val myTrips: StateFlow<MyTripsUiState> = _myTrips.asStateFlow()

    private val _payment = MutableStateFlow(PaymentUiState())
    val payment: StateFlow<PaymentUiState> = _payment.asStateFlow()

    private val _detail = MutableStateFlow(RegistrationDetailUiState())
    val detail: StateFlow<RegistrationDetailUiState> = _detail.asStateFlow()

    fun submitRegistration(
        tripPackageId: Int,
        participantName: String,
        nik: String,
        phone: String,
        emergencyName: String,
        emergencyPhone: String,
        onSuccess: (TripRegistrationDto) -> Unit,
    ) {
        if (participantName.isBlank() || nik.isBlank() || phone.isBlank() ||
            emergencyName.isBlank() || emergencyPhone.isBlank()
        ) {
            _form.update { it.copy(error = "Seluruh kolom formulir wajib diisi.") }
            return
        }

        if (nik.trim().length != 16 || !nik.trim().all { it.isDigit() }) {
            _form.update { it.copy(error = "NIK harus berupa 16 digit angka.") }
            return
        }

        viewModelScope.launch {
            _form.update { it.copy(submitting = true, error = null) }
            when (
                val result = repository.createRegistration(
                    tripPackageId = tripPackageId,
                    participantName = participantName,
                    nik = nik,
                    phone = phone,
                    emergencyName = emergencyName,
                    emergencyPhone = emergencyPhone,
                )
            ) {
                is ApiResult.Success -> {
                    _form.update { it.copy(submitting = false, createdRegistration = result.data) }
                    onSuccess(result.data)
                }
                is ApiResult.Error -> {
                    _form.update { it.copy(submitting = false, error = result.message) }
                }
            }
        }
    }

    fun loadMyTrips() {
        viewModelScope.launch {
            _myTrips.update { it.copy(loading = true, error = null) }
            when (val result = repository.myRegistrations()) {
                is ApiResult.Success -> {
                    _myTrips.update { it.copy(loading = false, registrations = result.data) }
                }
                is ApiResult.Error -> {
                    _myTrips.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun loadDetail(id: Int) {
        viewModelScope.launch {
            _detail.update { it.copy(loading = true, error = null) }
            when (val result = repository.registrationDetail(id)) {
                is ApiResult.Success -> {
                    _detail.update { it.copy(loading = false, registration = result.data) }
                }
                is ApiResult.Error -> {
                    _detail.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun requestSnapToken(registrationId: Int, paymentMethod: String) {
        viewModelScope.launch {
            _payment.update { it.copy(loading = true, error = null) }
            when (val result = repository.paySnap(registrationId, paymentMethod)) {
                is ApiResult.Success -> {
                    _payment.update { it.copy(loading = false, snapData = result.data) }
                }
                is ApiResult.Error -> {
                    _payment.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun checkPayment(registrationId: Int, onComplete: () -> Unit) {
        viewModelScope.launch {
            syncPaymentStatus(registrationId)
            onComplete()
        }
    }

    suspend fun syncPaymentStatus(registrationId: Int): String? {
        _payment.update { it.copy(loading = true, error = null) }
        return when (val result = repository.checkPaymentStatus(registrationId)) {
            is ApiResult.Success -> {
                _payment.update { it.copy(loading = false, syncedStatus = result.data.status) }
                loadDetail(registrationId)
                loadMyTrips()
                result.data.status
            }
            is ApiResult.Error -> {
                _payment.update { it.copy(loading = false, error = result.message) }
                null
            }
        }
    }

    fun cancelRegistration(registrationId: Int, onSuccess: () -> Unit) {
        viewModelScope.launch {
            when (val result = repository.cancelRegistration(registrationId)) {
                is ApiResult.Success -> {
                    loadDetail(registrationId)
                    loadMyTrips()
                    onSuccess()
                }
                is ApiResult.Error -> {
                    _detail.update { it.copy(error = result.message) }
                }
            }
        }
    }

    fun consumeFormError() {
        _form.update { it.copy(error = null) }
    }
}
