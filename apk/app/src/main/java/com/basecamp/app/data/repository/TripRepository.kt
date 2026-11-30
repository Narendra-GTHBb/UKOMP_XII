package com.basecamp.app.data.repository

import com.basecamp.app.data.ApiResult
import com.basecamp.app.data.local.TokenStore
import com.basecamp.app.data.remote.ApiService
import com.basecamp.app.data.remote.dto.AnnouncementDto
import com.basecamp.app.data.remote.dto.CategoryDto
import com.basecamp.app.data.remote.dto.TripPackageDto

class TripRepository(
    private val api: ApiService,
    tokenStore: TokenStore,
) : BaseRepository(tokenStore) {

    suspend fun categories(): ApiResult<List<CategoryDto>> = safeCall { api.categories() }

    suspend fun trips(categoryId: Int?, search: String?): ApiResult<List<TripPackageDto>> =
        safeCall {
            api.trips(
                categoryId = categoryId,
                search = search?.trim()?.takeIf { it.isNotBlank() },
            )
        }

    suspend fun tripDetail(id: Int): ApiResult<TripPackageDto> = safeCall { api.tripDetail(id) }

    suspend fun announcements(tripId: Int): ApiResult<List<AnnouncementDto>> = safeCall { api.announcements(tripId) }
}
