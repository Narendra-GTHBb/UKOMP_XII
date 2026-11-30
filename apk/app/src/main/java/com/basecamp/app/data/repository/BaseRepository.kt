package com.basecamp.app.data.repository

import com.basecamp.app.data.ApiResult
import com.basecamp.app.data.local.TokenStore
import com.basecamp.app.data.remote.ApiService
import com.basecamp.app.data.remote.dto.ApiEnvelope
import com.google.gson.JsonSyntaxException
import retrofit2.HttpException
import java.io.IOException

/**
 * Helper untuk memanggil endpoint API dan menormalkan hasilnya menjadi [ApiResult].
 */
open class BaseRepository(private val tokenStore: TokenStore) {

    protected suspend fun <T> safeCall(
        call: suspend () -> ApiEnvelope<T>,
    ): ApiResult<T> {
        return try {
            val response = call()
            val data = response.data

            if (!response.success) {
                ApiResult.Error(
                    message = response.errors?.values?.firstOrNull()?.firstOrNull()
                        ?: response.message
                        ?: "Terjadi kesalahan.",
                    fieldErrors = response.errors.orEmpty(),
                )
            } else if (data == null) {
                @Suppress("UNCHECKED_CAST")
                ApiResult.Success(Unit as T)
            } else {
                ApiResult.Success(data)
            }
        } catch (e: HttpException) {
            handleHttpException(e)
        } catch (e: IOException) {
            ApiResult.Error(
                message = "Tidak dapat terhubung ke server. Pastikan backend berjalan dan perangkat terhubung.",
            )
        } catch (e: JsonSyntaxException) {
            ApiResult.Error(message = "Respons server tidak valid.")
        } catch (e: Exception) {
            ApiResult.Error(message = e.message ?: "Terjadi kesalahan tak terduga.")
        }
    }

    private suspend fun handleHttpException(e: HttpException): ApiResult.Error {
        val body = e.response()?.errorBody()?.string()
        val parsed = body?.let { raw ->
            runCatching {
                com.google.gson.Gson().fromJson(raw, ApiEnvelope::class.java)
            }.getOrNull()
        }

        if (e.code() == 401) {
            tokenStore.clear()
        }

        val message = parsed?.errors?.values?.firstOrNull()?.firstOrNull()
            ?: parsed?.message
            ?: when (e.code()) {
                401 -> "Sesi berakhir. Silakan login kembali."
                403 -> "Anda tidak punya akses ke aksi ini."
                404 -> "Data tidak ditemukan."
                409 -> "Tanggal yang dipilih sudah dibooking."
                422 -> "Data yang dikirim tidak valid."
                429 -> "Terlalu banyak permintaan. Coba lagi nanti."
                500 -> "Terjadi kesalahan di server."
                503 -> "Pembayaran belum dikonfigurasi oleh admin."
                else -> "Terjadi kesalahan (${e.code()})."
            }

        return ApiResult.Error(
            message = message,
            code = e.code(),
            fieldErrors = parsed?.errors.orEmpty(),
        )
    }
}
