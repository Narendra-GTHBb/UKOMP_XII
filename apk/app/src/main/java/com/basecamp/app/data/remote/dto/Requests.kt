package com.basecamp.app.data.remote.dto

import com.google.gson.annotations.SerializedName

/** Request login: password diverifikasi sebelum OTP dikirim. */
data class LoginRequest(
    val email: String,
    val password: String,
    @SerializedName("turnstile_token") val turnstileToken: String? = null,
)

/** Request kirim ulang OTP untuk pendaftaran yang belum selesai. */
data class OtpResendRequest(
    @SerializedName("registration_token") val registrationToken: String,
)

/** Request kirim ulang OTP login setelah password terverifikasi. */
data class LoginOtpResendRequest(
    val email: String,
    val password: String,
)

/** Request verifikasi kode OTP 6 digit */
data class OtpVerifyRequest(
    val email: String,
    val code: String,
)

/** Request pendaftaran manual dengan email + password */
data class RegisterRequest(
    @SerializedName("first_name") val firstName: String,
    @SerializedName("last_name") val lastName: String? = null,
    val email: String,
    val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String,
    @SerializedName("turnstile_token") val turnstileToken: String? = null,
)

/** Request verifikasi OTP pendaftaran manual */
data class RegistrationVerifyRequest(
    @SerializedName("registration_token") val registrationToken: String,
    val code: String,
)

/** Request verifikasi ID token Google */
data class GoogleLoginRequest(
    @SerializedName("id_token") val idToken: String,
)



/** Request lupa password: kirim OTP reset ke email. */
data class ForgotPasswordRequest(
    val email: String,
)

/** Request verifikasi OTP reset password. */
data class PasswordResetVerifyRequest(
    val email: String,
    val code: String,
)

/** Request menyimpan password baru setelah OTP reset diverifikasi. */
data class PasswordResetRequest(
    val email: String,
    @SerializedName("reset_token") val resetToken: String,
    val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String,
)

/** Request melengkapi profil peserta baru dari APK */
data class CompleteProfileRequest(
    @SerializedName("first_name") val firstName: String,
    @SerializedName("last_name") val lastName: String? = null,
    val phone: String,
    @SerializedName("terms_accepted") val termsAccepted: Boolean,
)

/** Request update profil nama dan phone */
data class UpdateProfileRequest(
    val name: String,
    val phone: String? = null,
)

data class PasswordUpdateRequest(
    val code: String,
    val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String,
)

/** Request pendaftaran open trip (tanpa upload KTP, NIK numerik 16 digit) */
data class PassengerRequest(
    val name: String,
    val nik: String,
    val phone: String,
)

data class CreateRegistrationRequest(
    @SerializedName("trip_package_id") val tripPackageId: Int,
    @SerializedName("participant_name") val participantName: String,
    val nik: String,
    val phone: String,
    @SerializedName("emergency_name") val emergencyName: String,
    @SerializedName("emergency_phone") val emergencyPhone: String,
    @SerializedName("pax_count") val paxCount: Int = 1,
    val passengers: List<PassengerRequest> = emptyList(),
)
