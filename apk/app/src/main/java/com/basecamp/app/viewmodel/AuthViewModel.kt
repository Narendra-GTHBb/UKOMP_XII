package com.basecamp.app.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.basecamp.app.data.ApiResult
import com.basecamp.app.data.remote.dto.UserDto
import com.basecamp.app.data.repository.AuthRepository
import com.basecamp.app.di.ServiceLocator
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

data class AuthUiState(
    val loading: Boolean = false,
    val error: String? = null,
    val otpSent: Boolean = false,
    val emailSubmitted: String = "",
    val otpNotice: String? = null,
    val manualRegistrationToken: String? = null,
    val googleRegistrationToken: String? = null,
    val googleVerificationAction: String? = null,
    val passwordOtpSent: Boolean = false,
    val authenticated: Boolean = false,
    val user: UserDto? = null,
    val profileRequired: Boolean = false,
)

class AuthViewModel(
    private val repository: AuthRepository = ServiceLocator.authRepository,
) : ViewModel() {

    private val _state = MutableStateFlow(
        AuthUiState(
            authenticated = repository.isLoggedIn(),
        )
    )
    val state: StateFlow<AuthUiState> = _state.asStateFlow()

    init {
        if (repository.isLoggedIn()) {
            loadProfile()
        }
    }

    fun restoreSession() {
        val authenticated = repository.isLoggedIn()
        _state.update {
            it.copy(
                authenticated = authenticated,
                user = if (authenticated) it.user else null,
            )
        }
        if (authenticated) loadProfile()
    }

    fun requestOtp(email: String) {
        if (email.isBlank()) {
            _state.update { it.copy(error = "Alamat email wajib diisi.") }
            return
        }

        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            when (val result = repository.requestOtp(email)) {
                is ApiResult.Success -> {
                    _state.update {
                        it.copy(
                            loading = false,
                            error = null,
                            otpSent = true,
                            emailSubmitted = email.trim().lowercase(),
                            otpNotice = null,
                            manualRegistrationToken = null,
                            googleRegistrationToken = null,
                            googleVerificationAction = null,
                        )
                    }
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    /**
     * Kirim ulang OTP tanpa menghapus token pendaftaran manual/Google.
     * Dipakai dari layar OTP agar alur daftar tidak kembali ke awal.
     */
    fun resendOtp() {
        val email = _state.value.emailSubmitted
        if (email.isBlank()) {
            _state.update { it.copy(error = "Alamat email tidak tersedia. Mulai ulang proses masuk.") }
            return
        }

        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null, otpNotice = null) }
            when (val result = repository.requestOtp(email)) {
                is ApiResult.Success -> {
                    _state.update {
                        it.copy(
                            loading = false,
                            error = null,
                            otpNotice = "Kode OTP baru sudah dikirim. Cek email lagi.",
                        )
                    }
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun register(
        firstName: String,
        lastName: String,
        email: String,
        password: String,
        confirmation: String,
        onOtpSent: () -> Unit,
    ) {
        val normalizedEmail = email.trim().lowercase()
        if (firstName.isBlank()) {
            _state.update { it.copy(error = "Nama depan wajib diisi.") }
            return
        }
        if (!normalizedEmail.contains("@")) {
            _state.update { it.copy(error = "Masukkan alamat email yang valid.") }
            return
        }
        if (password.length < 8) {
            _state.update { it.copy(error = "Password minimal 8 karakter.") }
            return
        }
        if (password != confirmation) {
            _state.update { it.copy(error = "Konfirmasi password tidak cocok.") }
            return
        }

        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            when (
                val result = repository.register(
                    firstName = firstName,
                    lastName = lastName,
                    email = normalizedEmail,
                    password = password,
                    confirmation = confirmation,
                )
            ) {
                is ApiResult.Success -> {
                    val registrationToken = result.data.registrationToken
                    val registeredEmail = result.data.email
                    if (registrationToken.isNullOrBlank() || registeredEmail.isNullOrBlank()) {
                        _state.update {
                            it.copy(
                                loading = false,
                                error = "Data pendaftaran dari server tidak lengkap.",
                            )
                        }
                    } else {
                        _state.update {
                            it.copy(
                                loading = false,
                                otpSent = true,
                                emailSubmitted = registeredEmail,
                                manualRegistrationToken = registrationToken,
                                googleRegistrationToken = null,
                                googleVerificationAction = null,
                            )
                        }
                        onOtpSent()
                    }
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun verifyOtp(code: String) {
        val email = _state.value.emailSubmitted
        if (code.length != 6) {
            _state.update { it.copy(error = "Kode OTP harus berupa 6 digit angka.") }
            return
        }

        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null, otpNotice = null) }
            val manualToken = _state.value.manualRegistrationToken
            val googleToken = _state.value.googleRegistrationToken
            val result = when {
                manualToken != null -> repository.verifyRegistration(manualToken, code)
                googleToken != null -> repository.verifyGoogleRegistration(googleToken, code)
                else -> repository.verifyOtp(email, code)
            }

            when (result) {
                is ApiResult.Success -> {
                    _state.update {
                        it.copy(
                            loading = false,
                            authenticated = true,
                            user = result.data.user,
                            profileRequired = !result.data.user.profileCompleted,
                            manualRegistrationToken = null,
                            googleRegistrationToken = null,
                            googleVerificationAction = null,
                        )
                    }
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun loginWithGoogle(idToken: String) {
        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            when (val result = repository.loginWithGoogle(idToken)) {
                is ApiResult.Success -> {
                    val data = result.data
                    if (data.registrationRequired) {
                        val email = data.email
                        val registrationToken = data.registrationToken
                        if (email.isNullOrBlank() || registrationToken.isNullOrBlank()) {
                            _state.update {
                                it.copy(
                                    loading = false,
                                    error = "Data pendaftaran Google dari server tidak lengkap.",
                                )
                            }
                        } else {
                            _state.update {
                                it.copy(
                                    loading = false,
                                    otpSent = true,
                                    emailSubmitted = email,
                                    manualRegistrationToken = null,
                                    googleRegistrationToken = registrationToken,
                                    googleVerificationAction = data.verificationAction
                                        ?: "register",
                                )
                            }
                        }
                    } else {
                        val user = data.user
                        if (user == null) {
                            _state.update {
                                it.copy(
                                    loading = false,
                                    error = "Data akun Google dari server tidak lengkap.",
                                )
                            }
                        } else {
                            _state.update {
                                it.copy(
                                    loading = false,
                                    authenticated = true,
                                    user = user,
                                    profileRequired = !user.profileCompleted,
                                    manualRegistrationToken = null,
                                    googleRegistrationToken = null,
                                    googleVerificationAction = null,
                                )
                            }
                        }
                    }
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun loadProfile() {
        viewModelScope.launch {
            when (val result = repository.profile()) {
                is ApiResult.Success -> _state.update {
                    it.copy(
                        user = result.data,
                        profileRequired = !result.data.profileCompleted,
                    )
                }
                is ApiResult.Error -> {
                    if (result.code == 401) {
                        repository.logout()
                        _state.update { AuthUiState(authenticated = false) }
                    }
                }
            }
        }
    }

    fun completeProfile(
        firstName: String,
        lastName: String,
        phone: String,
        termsAccepted: Boolean,
        onSuccess: () -> Unit,
    ) {
        if (firstName.isBlank()) {
            _state.update { it.copy(error = "Nama depan wajib diisi.") }
            return
        }
        val normalizedPhone = phone.trim()
        if (
            normalizedPhone.length !in 9..20 ||
            !normalizedPhone.matches(Regex("^[0-9+()\\-\\s]+$"))
        ) {
            _state.update { it.copy(error = "Masukkan nomor WhatsApp yang valid.") }
            return
        }
        if (!termsAccepted) {
            _state.update { it.copy(error = "Centang persetujuan sebelum melanjutkan.") }
            return
        }

        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            when (
                val result = repository.completeProfile(
                    firstName = firstName,
                    lastName = lastName,
                    phone = phone,
                    termsAccepted = termsAccepted,
                )
            ) {
                is ApiResult.Success -> {
                    _state.update {
                        it.copy(
                            loading = false,
                            user = result.data,
                            profileRequired = false,
                        )
                    }
                    onSuccess()
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun updateProfile(name: String, phone: String?, onSuccess: () -> Unit) {
        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            when (val result = repository.updateProfile(name, phone)) {
                is ApiResult.Success -> {
                    _state.update { it.copy(loading = false, user = result.data) }
                    onSuccess()
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun requestPasswordOtp() {
        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            when (val result = repository.requestPasswordOtp()) {
                is ApiResult.Success -> {
                    _state.update { it.copy(loading = false, passwordOtpSent = true) }
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun updatePassword(
        code: String,
        password: String,
        confirmation: String,
        onSuccess: () -> Unit,
    ) {
        if (code.length != 6 || !code.all(Char::isDigit)) {
            _state.update { it.copy(error = "Kode OTP harus berupa 6 digit angka.") }
            return
        }
        if (password.length < 8) {
            _state.update { it.copy(error = "Password minimal 8 karakter.") }
            return
        }
        if (password != confirmation) {
            _state.update { it.copy(error = "Konfirmasi password tidak cocok.") }
            return
        }

        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            when (val result = repository.updatePassword(code, password, confirmation)) {
                is ApiResult.Success -> {
                    _state.update { it.copy(loading = false, passwordOtpSent = false) }
                    onSuccess()
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun resetPasswordFlow() {
        _state.update { it.copy(passwordOtpSent = false, error = null) }
    }

    fun logout(onDone: () -> Unit) {
        viewModelScope.launch {
            repository.logout()
            _state.update { AuthUiState(authenticated = false) }
            onDone()
        }
    }

    fun resetToInputEmail() {
        _state.update {
            it.copy(
                otpSent = false,
                error = null,
                otpNotice = null,
                manualRegistrationToken = null,
                googleRegistrationToken = null,
                googleVerificationAction = null,
            )
        }
    }

    fun reportGoogleSignInError(message: String) {
        _state.update {
            it.copy(loading = false, error = message)
        }
    }

    fun consumeError() {
        _state.update { it.copy(error = null) }
    }
}
