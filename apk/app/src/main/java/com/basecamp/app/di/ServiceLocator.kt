package com.basecamp.app.di

import android.content.Context
import com.basecamp.app.data.local.TokenStore
import com.basecamp.app.data.remote.ApiClient
import com.basecamp.app.data.remote.ApiService
import com.basecamp.app.data.repository.AuthRepository
import com.basecamp.app.data.repository.RegistrationRepository
import com.basecamp.app.data.repository.TripRepository

/**
 * Service locator sederhana (tanpa Hilt/Dagger) supaya setup ringan untuk proyek UKK OpenTrip.
 */
object ServiceLocator {

    lateinit var tokenStore: TokenStore
        private set
    lateinit var api: ApiService
        private set
    lateinit var authRepository: AuthRepository
        private set
    lateinit var tripRepository: TripRepository
        private set
    lateinit var registrationRepository: RegistrationRepository
        private set

    private var initialized = false

    fun init(context: Context) {
        if (initialized) return
        val appContext = context.applicationContext
        tokenStore = TokenStore(appContext)
        api = ApiClient.create(tokenStore)
        authRepository = AuthRepository(api, tokenStore)
        tripRepository = TripRepository(api, tokenStore)
        registrationRepository = RegistrationRepository(api, tokenStore)
        initialized = true
    }
}
