package com.basecamp.app.data

/**
 * Hasil operasi network yang seragam untuk dikonsumsi ViewModel.
 */
sealed interface ApiResult<out T> {
    data class Success<T>(val data: T) : ApiResult<T>
    data class Error(
        val message: String,
        val code: Int? = null,
        val fieldErrors: Map<String, List<String>> = emptyMap(),
    ) : ApiResult<Nothing>
}

fun ApiResult<*>.errorMessageOrNull(): String? =
    (this as? ApiResult.Error)?.message

fun ApiResult.Error.firstFieldError(): String? =
    fieldErrors.values.firstOrNull()?.firstOrNull()
