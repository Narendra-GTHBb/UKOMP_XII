package com.basecamp.app.data.repository

import com.basecamp.app.data.ApiResult
import com.basecamp.app.data.local.TokenStore
import com.basecamp.app.data.remote.ApiService
import com.basecamp.app.data.remote.dto.CreateRegistrationRequest
import com.basecamp.app.data.remote.dto.PassengerRequest
import com.basecamp.app.data.remote.dto.SnapPayDto
import com.basecamp.app.data.remote.dto.SyncPaymentDto
import com.basecamp.app.data.remote.dto.TripRegistrationDto

class RegistrationRepository(
    private val api: ApiService,
    tokenStore: TokenStore,
) : BaseRepository(tokenStore) {

    /** Pendaftaran trip (JSON payload, tanpa upload KTP) */
    suspend fun createRegistration(
        tripPackageId: Int,
        participantName: String,
        nik: String,
        phone: String,
        emergencyName: String,
        emergencyPhone: String,
        paxCount: Int = 1,
        passengers: List<PassengerRequest> = emptyList(),
    ): ApiResult<TripRegistrationDto> = safeCall {
        api.createRegistration(
            CreateRegistrationRequest(
                tripPackageId = tripPackageId,
                participantName = participantName.trim(),
                nik = nik.trim(),
                phone = phone.trim(),
                emergencyName = emergencyName.trim(),
                emergencyPhone = emergencyPhone.trim(),
                paxCount = paxCount,
                passengers = passengers.map {
                    it.copy(name = it.name.trim(), nik = it.nik.trim(), phone = it.phone.trim())
                },
            )
        )
    }

    suspend fun myRegistrations(): ApiResult<List<TripRegistrationDto>> = safeCall { api.myRegistrations() }

    suspend fun registrationDetail(id: Int): ApiResult<TripRegistrationDto> = safeCall { api.registrationDetail(id) }

    suspend fun cancelRegistration(id: Int): ApiResult<Unit> = safeCall { api.cancelRegistration(id) }

    suspend fun paySnap(id: Int, paymentMethod: String): ApiResult<SnapPayDto> =
        safeCall { api.paySnap(id, paymentMethod) }

    suspend fun checkPaymentStatus(id: Int): ApiResult<SyncPaymentDto> = safeCall { api.checkPaymentStatus(id) }
}
