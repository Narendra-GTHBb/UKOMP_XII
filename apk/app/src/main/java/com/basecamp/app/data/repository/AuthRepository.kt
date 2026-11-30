package com.basecamp.app.data.repository

import com.basecamp.app.data.ApiResult
import com.basecamp.app.data.local.TokenStore
import com.basecamp.app.data.remote.ApiService
import com.basecamp.app.data.remote.dto.AuthData
import com.basecamp.app.data.remote.dto.CompleteProfileRequest
import com.basecamp.app.data.remote.dto.GoogleLoginRequest
import com.basecamp.app.data.remote.dto.GoogleAuthResult
import com.basecamp.app.data.remote.dto.GoogleRegistrationVerifyRequest
import com.basecamp.app.data.remote.dto.OtpRequest
import com.basecamp.app.data.remote.dto.OtpVerifyRequest
import com.basecamp.app.data.remote.dto.PasswordUpdateRequest
import com.basecamp.app.data.remote.dto.RegisterRequest
import com.basecamp.app.data.remote.dto.RegistrationStartResult
import com.basecamp.app.data.remote.dto.RegistrationVerifyRequest
import com.basecamp.app.data.remote.dto.UpdateProfileRequest
import com.basecamp.app.data.remote.dto.UserDto

class AuthRepository(
    private val api: ApiService,
    private val tokenStore: TokenStore,
) : BaseRepository(tokenStore) {

    /** Minta kode OTP 6 digit dikirim ke email */
    suspend fun requestOtp(email: String): ApiResult<Unit> {
        return safeCall { api.requestOtp(OtpRequest(email.trim().lowercase())) }
    }

    /** Verifikasi OTP dan simpan token Sanctum jika sukses */
    suspend fun verifyOtp(email: String, code: String): ApiResult<AuthData> {
        val result = safeCall { api.verifyOtp(OtpVerifyRequest(email.trim().lowercase(), code.trim())) }
        if (result is ApiResult.Success) {
            tokenStore.save(result.data.token, result.data.user.name, result.data.user.role.orEmpty())
        }
        return result
    }

    /** Mulai pendaftaran manual; akun baru dibuat setelah OTP diverifikasi. */
    suspend fun register(
        firstName: String,
        lastName: String,
        email: String,
        password: String,
        confirmation: String,
    ): ApiResult<RegistrationStartResult> = safeCall {
        api.register(
            RegisterRequest(
                firstName = firstName.trim(),
                lastName = lastName.trim().ifBlank { null },
                email = email.trim().lowercase(),
                password = password,
                passwordConfirmation = confirmation,
            )
        )
    }

    suspend fun verifyRegistration(
        registrationToken: String,
        code: String,
    ): ApiResult<AuthData> {
        val result = safeCall {
            api.verifyRegistration(
                RegistrationVerifyRequest(registrationToken, code.trim()),
            )
        }
        if (result is ApiResult.Success) {
            tokenStore.save(result.data.token, result.data.user.name, result.data.user.role.orEmpty())
        }
        return result
    }

    suspend fun loginWithGoogle(idToken: String): ApiResult<GoogleAuthResult> {
        val result = safeCall { api.googleLogin(GoogleLoginRequest(idToken)) }
        if (result is ApiResult.Success && !result.data.registrationRequired) {
            val user = result.data.user
                ?: return ApiResult.Error("Respons login Google dari server tidak lengkap.")
            val token = result.data.token
                ?: return ApiResult.Error("Respons login Google dari server tidak lengkap.")
            tokenStore.save(token, user.name, user.role.orEmpty())
        }
        return result
    }

    suspend fun verifyGoogleRegistration(
        registrationToken: String,
        code: String,
    ): ApiResult<AuthData> {
        val result = safeCall {
            api.verifyGoogleRegistration(
                GoogleRegistrationVerifyRequest(registrationToken, code.trim()),
            )
        }
        if (result is ApiResult.Success) {
            tokenStore.save(result.data.token, result.data.user.name, result.data.user.role.orEmpty())
        }
        return result
    }

    suspend fun profile(): ApiResult<UserDto> = safeCall { api.profile() }

    suspend fun completeProfile(
        firstName: String,
        lastName: String,
        phone: String,
        termsAccepted: Boolean,
    ): ApiResult<UserDto> {
        val result = safeCall {
            api.completeProfile(
                CompleteProfileRequest(
                    firstName = firstName.trim(),
                    lastName = lastName.trim().ifBlank { null },
                    phone = phone.trim(),
                    termsAccepted = termsAccepted,
                )
            )
        }
        if (result is ApiResult.Success) {
            tokenStore.save(tokenStore.cachedToken.orEmpty(), result.data.name, result.data.role.orEmpty())
        }
        return result
    }

    suspend fun updateProfile(name: String, phone: String?): ApiResult<UserDto> {
        val result = safeCall { api.updateProfile(UpdateProfileRequest(name.trim(), phone?.trim())) }
        if (result is ApiResult.Success) {
            tokenStore.save(tokenStore.cachedToken.orEmpty(), result.data.name, result.data.role.orEmpty())
        }
        return result
    }

    suspend fun requestPasswordOtp(): ApiResult<Unit> = safeCall {
        api.requestPasswordOtp()
    }

    suspend fun updatePassword(code: String, password: String, confirmation: String): ApiResult<Unit> =
        safeCall {
            api.updatePassword(
                PasswordUpdateRequest(
                    code = code.trim(),
                    password = password,
                    passwordConfirmation = confirmation,
                )
            )
        }

    suspend fun logout(): ApiResult<Unit> {
        val result = safeCall { api.logout() }
        tokenStore.clear()
        return result
    }

    fun isLoggedIn(): Boolean = tokenStore.isLoggedIn()

    fun cachedName(): String? = tokenStore.userName
}
