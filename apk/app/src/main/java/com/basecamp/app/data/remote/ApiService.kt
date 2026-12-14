package com.basecamp.app.data.remote

import com.basecamp.app.data.remote.dto.AnnouncementDto
import com.basecamp.app.data.remote.dto.ApiEnvelope
import com.basecamp.app.data.remote.dto.AuthData
import com.basecamp.app.data.remote.dto.CategoryDto
import com.basecamp.app.data.remote.dto.CompleteProfileRequest
import com.basecamp.app.data.remote.dto.CreateRegistrationRequest
import com.basecamp.app.data.remote.dto.GoogleLoginRequest
import com.basecamp.app.data.remote.dto.ForgotPasswordRequest
import com.basecamp.app.data.remote.dto.GoogleAuthResult
import com.basecamp.app.data.remote.dto.LoginOtpResendRequest
import com.basecamp.app.data.remote.dto.LoginRequest
import com.basecamp.app.data.remote.dto.OtpResendRequest
import com.basecamp.app.data.remote.dto.OtpVerifyRequest
import com.basecamp.app.data.remote.dto.PasswordResetRequest
import com.basecamp.app.data.remote.dto.PasswordResetStartResult
import com.basecamp.app.data.remote.dto.PasswordResetVerifyRequest
import com.basecamp.app.data.remote.dto.PasswordResetVerifyResult
import com.basecamp.app.data.remote.dto.PasswordUpdateRequest
import com.basecamp.app.data.remote.dto.RegisterRequest
import com.basecamp.app.data.remote.dto.RegistrationStartResult
import com.basecamp.app.data.remote.dto.RegistrationVerifyRequest
import com.basecamp.app.data.remote.dto.SnapPayDto
import com.basecamp.app.data.remote.dto.SyncPaymentDto
import com.basecamp.app.data.remote.dto.TripPackageDto
import com.basecamp.app.data.remote.dto.TripRegistrationDto
import com.basecamp.app.data.remote.dto.UpdateProfileRequest
import com.basecamp.app.data.remote.dto.UserDto
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Path
import retrofit2.http.Query

interface ApiService {

    // --- Autentikasi password + OTP (User) ---
    @POST("auth/login")
    suspend fun login(@Body body: LoginRequest): ApiEnvelope<Unit>

    @POST("auth/otp/resend")
    suspend fun resendRegistrationOtp(@Body body: OtpResendRequest): ApiEnvelope<Unit>

    @POST("auth/otp/resend")
    suspend fun resendLoginOtp(@Body body: LoginOtpResendRequest): ApiEnvelope<Unit>

    @POST("auth/otp/verify")
    suspend fun verifyOtp(@Body body: OtpVerifyRequest): ApiEnvelope<AuthData>

    @POST("auth/register")
    suspend fun register(@Body body: RegisterRequest): ApiEnvelope<RegistrationStartResult>

    @POST("auth/register/verify")
    suspend fun verifyRegistration(@Body body: RegistrationVerifyRequest): ApiEnvelope<AuthData>

    @POST("auth/google")
    suspend fun googleLogin(@Body body: GoogleLoginRequest): ApiEnvelope<GoogleAuthResult>

    @POST("auth/password/forgot")
    suspend fun forgotPassword(@Body body: ForgotPasswordRequest): ApiEnvelope<PasswordResetStartResult>

    @POST("auth/password/forgot/verify")
    suspend fun verifyPasswordResetOtp(
        @Body body: PasswordResetVerifyRequest,
    ): ApiEnvelope<PasswordResetVerifyResult>

    @POST("auth/password/reset")
    suspend fun resetPassword(@Body body: PasswordResetRequest): ApiEnvelope<AuthData>

    @GET("user")
    suspend fun profile(): ApiEnvelope<UserDto>

    @POST("profile/complete")
    suspend fun completeProfile(@Body body: CompleteProfileRequest): ApiEnvelope<UserDto>

    @PUT("profile")
    suspend fun updateProfile(@Body body: UpdateProfileRequest): ApiEnvelope<UserDto>

    @POST("profile/password/otp/request")
    suspend fun requestPasswordOtp(): ApiEnvelope<Unit>

    @PUT("profile/password")
    suspend fun updatePassword(@Body body: PasswordUpdateRequest): ApiEnvelope<Unit>

    @POST("logout")
    suspend fun logout(): ApiEnvelope<Unit>

    // --- Katalog Open Trip (Public) ---
    @GET("categories")
    suspend fun categories(): ApiEnvelope<List<CategoryDto>>

    @GET("trips")
    suspend fun trips(
        @Query("category_id") categoryId: Int? = null,
        @Query("search") search: String? = null,
    ): ApiEnvelope<List<TripPackageDto>>

    @GET("trips/{id}")
    suspend fun tripDetail(@Path("id") id: Int): ApiEnvelope<TripPackageDto>

    // --- Pendaftaran & Pemesanan Open Trip (User Sanctum) ---
    @POST("registrations")
    suspend fun createRegistration(@Body body: CreateRegistrationRequest): ApiEnvelope<TripRegistrationDto>

    @GET("registrations")
    suspend fun myRegistrations(): ApiEnvelope<List<TripRegistrationDto>>

    @GET("registrations/{id}")
    suspend fun registrationDetail(@Path("id") id: Int): ApiEnvelope<TripRegistrationDto>

    @POST("registrations/{id}/cancel")
    suspend fun cancelRegistration(@Path("id") id: Int): ApiEnvelope<Unit>

    // --- Pembayaran Midtrans Snap ---
    @POST("registrations/{id}/pay")
    suspend fun paySnap(
        @Path("id") id: Int,
        @Query("payment_method") paymentMethod: String,
    ): ApiEnvelope<SnapPayDto>

    @POST("registrations/{id}/check-payment")
    suspend fun checkPaymentStatus(@Path("id") id: Int): ApiEnvelope<SyncPaymentDto>

    // --- Pengumuman Trip (Hanya untuk peserta terdaftar) ---
    @GET("trips/{id}/announcements")
    suspend fun announcements(@Path("id") tripId: Int): ApiEnvelope<List<AnnouncementDto>>
}
