package com.basecamp.app.data.remote.dto

import com.google.gson.annotations.SerializedName

/** Request kirim OTP email */
data class OtpRequest(
    val email: String,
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

data class GoogleRegistrationVerifyRequest(
    @SerializedName("registration_token") val registrationToken: String,
    val code: String,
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
data class CreateRegistrationRequest(
    @SerializedName("trip_package_id") val tripPackageId: Int,
    @SerializedName("participant_name") val participantName: String,
    val nik: String,
    val phone: String,
    @SerializedName("emergency_name") val emergencyName: String,
    @SerializedName("emergency_phone") val emergencyPhone: String,
)
