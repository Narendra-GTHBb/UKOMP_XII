package com.basecamp.app.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.basecamp.app.data.ApiResult
import com.basecamp.app.data.remote.dto.UserDto
import com.basecamp.app.data.repository.AuthRepository
import com.basecamp.app.di.ServiceLocator
import com.basecamp.app.util.Validators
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
    val forgotPasswordStep: Int = 0,
    val forgotPasswordEmail: String = "",
    val forgotPasswordToken: String = "",
    val forgotPasswordNotice: String? = null,
    val passwordOtpSent: Boolean = false,
    val authenticated: Boolean = false,
    val user: UserDto? = null,
    val profileRequired: Boolean = false,
)

class AuthViewModel(
    private val repository: AuthRepository = ServiceLocator.authRepository,
) : ViewModel() {

    // Disimpan sementara hanya untuk mengirim ulang OTP login.
    private var pendingLoginPassword: String? = null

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

    fun requestOtp(email: String, password: String, turnstileToken: String?) {
        if (email.isBlank()) {
            _state.update { it.copy(error = "Alamat email wajib diisi.") }
            return
        }
        if (password.isBlank()) {
            _state.update { it.copy(error = "Password wajib diisi.") }
            return
        }

        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            when (val result = repository.login(email, password, turnstileToken)) {
                is ApiResult.Success -> {
                    pendingLoginPassword = password
                    _state.update {
                        it.copy(
                            loading = false,
                            error = null,
                            otpSent = true,
                            emailSubmitted = email.trim().lowercase(),
                            otpNotice = null,
                            manualRegistrationToken = null,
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
     * Kirim ulang OTP tanpa menghapus token pendaftaran manual.
     * Dipakai dari layar OTP agar alur daftar tidak kembali ke awal.
     */
    fun resendOtp() {
        val email = _state.value.emailSubmitted
        if (email.isBlank()) {
            _state.update { it.copy(error = "Alamat email tidak tersedia. Mulai ulang proses masuk.") }
            return
        }

        val registrationToken = _state.value.manualRegistrationToken
        val password = pendingLoginPassword

        if (registrationToken == null && password.isNullOrBlank()) {
            _state.update { it.copy(error = "Silakan masuk ulang dengan password.") }
            return
        }

        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null, otpNotice = null) }
            val result = if (registrationToken != null) {
                repository.resendRegistrationOtp(registrationToken)
            } else {
                repository.resendLoginOtp(email, password.orEmpty())
            }
            when (result) {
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
        turnstileToken: String?,
        onOtpSent: () -> Unit,
    ) {
        val normalizedEmail = email.trim().lowercase()
        if (!Validators.isValidPersonName(firstName)) {
            _state.update { it.copy(error = "Nama depan hanya boleh berisi huruf, minimal 2 karakter, dan tanpa angka.") }
            return
        }
        if (lastName.isNotBlank() && !Validators.isValidPersonName(lastName)) {
            _state.update { it.copy(error = "Nama belakang hanya boleh berisi huruf, minimal 2 karakter, dan tanpa angka.") }
            return
        }
        if (!normalizedEmail.contains("@")) {
            _state.update { it.copy(error = "Masukkan alamat email yang valid.") }
            return
        }
        if (!Validators.isStrongPassword(password)) {
            _state.update { it.copy(error = "Password minimal 8 karakter serta memuat huruf besar, huruf kecil, angka, dan simbol.") }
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
                    turnstileToken = turnstileToken,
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
            val result = if (manualToken != null) {
                repository.verifyRegistration(manualToken, code)
            } else {
                repository.verifyOtp(email, code)
            }

            when (result) {
                is ApiResult.Success -> {
                    pendingLoginPassword = null
                    _state.update {
                        it.copy(
                            loading = false,
                            authenticated = true,
                            user = result.data.user,
                            profileRequired = !result.data.user.profileCompleted,
                            manualRegistrationToken = null,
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
                    val user = result.data.user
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
                            )
                        }
                    }
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun openForgotPassword() {
        _state.update {
            it.copy(
                loading = false,
                error = null,
                forgotPasswordStep = 1,
                forgotPasswordEmail = "",
                forgotPasswordToken = "",
                forgotPasswordNotice = null,
            )
        }
    }

    fun closeForgotPassword() {
        _state.update {
            it.copy(
                loading = false,
                error = null,
                forgotPasswordStep = 0,
                forgotPasswordEmail = "",
                forgotPasswordToken = "",
                forgotPasswordNotice = null,
            )
        }
    }

    fun forgotPasswordBack() {
        _state.update {
            if (it.forgotPasswordStep <= 1) {
                it.copy(
                    error = null,
                    forgotPasswordStep = 0,
                    forgotPasswordEmail = "",
                    forgotPasswordToken = "",
                    forgotPasswordNotice = null,
                )
            } else {
                it.copy(
                    error = null,
                    forgotPasswordStep = 1,
                    forgotPasswordToken = "",
                    forgotPasswordNotice = null,
                )
            }
        }
    }

    fun requestPasswordReset(email: String) {
        val normalizedEmail = email.trim().lowercase()
        if (! Regex("^[^\\s@]+@[^\\s@]+\\.[^\\s@]+$").matches(normalizedEmail)) {
            _state.update { it.copy(error = "Format email tidak valid.") }
            return
        }

        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null, forgotPasswordNotice = null) }
            when (val result = repository.forgotPassword(normalizedEmail)) {
                is ApiResult.Success -> {
                    _state.update {
                        it.copy(
                            loading = false,
                            forgotPasswordStep = 2,
                            forgotPasswordEmail = normalizedEmail,
                            forgotPasswordNotice = "Kode OTP sudah dikirim ke email Anda.",
                        )
                    }
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun resendPasswordResetOtp() {
        requestPasswordReset(_state.value.forgotPasswordEmail)
    }

    fun verifyPasswordResetOtp(code: String) {
        if (code.length != 6) {
            _state.update { it.copy(error = "Kode OTP harus berupa 6 digit angka.") }
            return
        }

        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null, forgotPasswordNotice = null) }
            when (val result = repository.verifyPasswordResetOtp(_state.value.forgotPasswordEmail, code)) {
                is ApiResult.Success -> {
                    _state.update {
                        it.copy(
                            loading = false,
                            forgotPasswordStep = 3,
                            forgotPasswordToken = result.data.resetToken,
                            forgotPasswordNotice = "Kode OTP benar. Silakan buat password baru.",
                        )
                    }
                }
                is ApiResult.Error -> {
                    _state.update { it.copy(loading = false, error = result.message) }
                }
            }
        }
    }

    fun completePasswordReset(password: String, confirmation: String) {
        if (!Validators.isStrongPassword(password)) {
            _state.update {
                it.copy(
                    error = "Password minimal 8 karakter serta memuat huruf besar, huruf kecil, angka, dan simbol.",
                )
            }
            return
        }
        if (password != confirmation) {
            _state.update { it.copy(error = "Konfirmasi password baru tidak cocok.") }
            return
        }

        viewModelScope.launch {
            _state.update { it.copy(loading = true, error = null) }
            when (val result = repository.resetPassword(
                email = _state.value.forgotPasswordEmail,
                resetToken = _state.value.forgotPasswordToken,
                password = password,
                confirmation = confirmation,
            )) {
                is ApiResult.Success -> {
                    pendingLoginPassword = null
                    _state.update {
                        it.copy(
                            loading = false,
                            authenticated = true,
                            user = result.data.user,
                            profileRequired = !result.data.user.profileCompleted,
                            forgotPasswordStep = 0,
                            forgotPasswordEmail = "",
                            forgotPasswordToken = "",
                            forgotPasswordNotice = null,
                            manualRegistrationToken = null,
                        )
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
        if (!Validators.isValidPersonName(firstName)) {
            _state.update { it.copy(error = "Nama depan hanya boleh berisi huruf, minimal 2 karakter, dan tanpa angka.") }
            return
        }
        if (lastName.isNotBlank() && !Validators.isValidPersonName(lastName)) {
            _state.update { it.copy(error = "Nama belakang hanya boleh berisi huruf, minimal 2 karakter, dan tanpa angka.") }
            return
        }
        if (!Validators.isValidIndonesianPhone(phone)) {
            _state.update { it.copy(error = "Nomor WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx atau +628xxxxxxxxxx.") }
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
        if (!Validators.isValidPersonName(name)) {
            _state.update { it.copy(error = "Nama hanya boleh berisi huruf, minimal 2 karakter, dan tanpa angka.") }
            return
        }
        if (!phone.isNullOrBlank() && !Validators.isValidIndonesianPhone(phone)) {
            _state.update { it.copy(error = "Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx atau +628xxxxxxxxxx.") }
            return
        }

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
