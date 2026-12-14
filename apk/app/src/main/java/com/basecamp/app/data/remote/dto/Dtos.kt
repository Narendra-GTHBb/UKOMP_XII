package com.basecamp.app.data.remote.dto

import com.google.gson.annotations.SerializedName

/** Envelope response standar OpenTrip API: { success, message, data, errors } */
data class ApiEnvelope<T>(
    val success: Boolean = false,
    val message: String? = null,
    val data: T? = null,
    val errors: Map<String, List<String>>? = null,
)

data class UserDto(
    val id: Int,
    val name: String,
    val email: String,
    val phone: String? = null,
    val role: String? = null,
    @SerializedName("is_active") val isActive: Boolean = true,
    @SerializedName("profile_completed") val profileCompleted: Boolean = true,
    @SerializedName("terms_accepted") val termsAccepted: Boolean = false,
)

data class AuthData(
    val user: UserDto,
    val token: String,
)

data class GoogleAuthResult(
    val user: UserDto? = null,
    val token: String? = null,
)

data class PasswordResetStartResult(
    val email: String,
)

data class PasswordResetVerifyResult(
    val email: String,
    @SerializedName("reset_token") val resetToken: String,
)

data class RegistrationStartResult(
    @SerializedName("registration_required") val registrationRequired: Boolean = false,
    val email: String? = null,
    @SerializedName("registration_token") val registrationToken: String? = null,
)

data class CategoryDto(
    val id: Int,
    val name: String,
    val slug: String? = null,
)

data class TripPackageDto(
    val id: Int,
    @SerializedName("category_id") val categoryId: Int,
    val category: CategoryDto? = null,
    val title: String,
    val slug: String? = null,
    val destination: String,
    val description: String? = null,
    val itinerary: String? = null,
    @SerializedName("departure_date") val departureDate: String? = null,
    @SerializedName("departure_time") val departureTime: String? = null,
    @SerializedName("return_date") val returnDate: String? = null,
    @SerializedName("return_time") val returnTime: String? = null,
    @SerializedName("timeline_status") val timelineStatus: String? = null,
    @SerializedName("timeline_label") val timelineLabel: String? = null,
    val duration: String? = null,
    val price: Double = 0.0,
    val quota: Int = 0,
    @SerializedName("available_slots") val availableSlots: Int? = null,
    @SerializedName("cover_image") val coverImage: String? = null,
    val images: List<TripImageDto> = emptyList(),
    @SerializedName("meeting_point") val meetingPoint: String? = null,
    @SerializedName("meeting_time") val meetingTime: String? = null,
    @SerializedName("bring_list") val bringList: String? = null,
    @SerializedName("pic_name") val picName: String? = null,
    @SerializedName("pic_phone") val picPhone: String? = null,
    @SerializedName("tour_guide") val tourGuide: TourGuideDto? = null,
    @SerializedName("whatsapp_group_link") val whatsappGroupLink: String? = null,
    val status: String,
    @SerializedName("is_published") val isPublished: Boolean = true,
)

data class TourGuideDto(
    val name: String,
    val phone: String? = null,
    @SerializedName("license_number") val licenseNumber: String? = null,
)

/** Satu foto galeri trip (selain cover utama). */
data class TripImageDto(
    val id: Int = 0,
    val url: String,
    @SerializedName("sort_order") val sortOrder: Int = 0,
)

data class TripRegistrationDto(
    val id: Int,
    @SerializedName("registration_code") val registrationCode: String,
    @SerializedName("user_id") val userId: Int,
    val user: UserDto? = null,
    @SerializedName("trip_package_id") val tripPackageId: Int,
    @SerializedName("trip_package") val tripPackage: TripPackageDto? = null,
    @SerializedName("participant_name") val participantName: String,
    val phone: String,
    @SerializedName("emergency_name") val emergencyName: String,
    @SerializedName("emergency_phone") val emergencyPhone: String,
    val amount: Double = 0.0,
    val status: String,
    @SerializedName("expires_at") val expiresAt: String? = null,
    @SerializedName("paid_at") val paidAt: String? = null,
    @SerializedName("refund_status") val refundStatus: String? = null,
    @SerializedName("refunded_at") val refundedAt: String? = null,
    @SerializedName("created_at") val createdAt: String? = null,
    @SerializedName("pax_count") val paxCount: Int = 1,
    val passengers: List<TripPassengerDto> = emptyList(),
    // URL verifikasi e-tiket untuk QR check-in (hanya terisi saat sudah lunas).
    @SerializedName("ticket_verify_url") val ticketVerifyUrl: String? = null,
    @SerializedName("ticket_verify_path") val ticketVerifyPath: String? = null,
)

data class TripPassengerDto(
    val name: String,
    @SerializedName("nik_masked") val nikMasked: String? = null,
    val phone: String? = null,
    @SerializedName("is_lead") val isLead: Boolean = false,
)

data class SnapPayDto(
    @SerializedName("snap_token") val snapToken: String,
    @SerializedName("redirect_url") val redirectUrl: String? = null,
    @SerializedName("order_id") val orderId: String? = null,
)

data class SyncPaymentDto(
    val status: String,
)

data class AnnouncementDto(
    val id: Int,
    @SerializedName("trip_package_id") val tripPackageId: Int,
    val title: String,
    val body: String,
    @SerializedName("created_at") val createdAt: String? = null,
)
