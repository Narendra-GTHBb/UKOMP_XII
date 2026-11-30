package com.basecamp.app.data.local

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.first

private val Context.dataStore: DataStore<Preferences> by preferencesDataStore(name = "basecamp_prefs")

/**
 * Menyimpan Sanctum token secara lokal (DataStore) + cache in-memory
 * supaya bisa dibaca sinkron oleh OkHttp interceptor.
 */
class TokenStore(private val context: Context) {

    private val tokenKey = stringPreferencesKey("token")
    private val nameKey = stringPreferencesKey("user_name")
    private val roleKey = stringPreferencesKey("user_role")

    @Volatile
    var cachedToken: String? = null
        private set

    @Volatile
    var userName: String? = null
        private set

    @Volatile
    var userRole: String? = null
        private set

    suspend fun load() {
        val prefs = context.dataStore.data.first()
        cachedToken = prefs[tokenKey]
        userName = prefs[nameKey]
        userRole = prefs[roleKey]
    }

    suspend fun save(token: String, name: String, role: String) {
        cachedToken = token
        userName = name
        userRole = role
        context.dataStore.edit {
            it[tokenKey] = token
            it[nameKey] = name
            it[roleKey] = role
        }
    }

    suspend fun clear() {
        cachedToken = null
        userName = null
        userRole = null
        context.dataStore.edit { it.clear() }
    }

    fun isLoggedIn(): Boolean = !cachedToken.isNullOrBlank()
}
