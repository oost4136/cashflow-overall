package com.cashflow.circle.data.api

import kotlinx.serialization.json.Json
import retrofit2.HttpException
import java.io.IOException

class ApiException(
    val statusCode: Int,
    override val message: String,
    val fieldErrors: Map<String, List<String>> = emptyMap()
) : Exception(message) {
    companion object {
        fun from(error: Throwable, json: Json): ApiException = when (error) {
            is ApiException -> error
            is HttpException -> {
                val body = runCatching { error.response()?.errorBody()?.string() }.getOrNull()
                val parsed = body?.let { runCatching { json.decodeFromString<ApiErrorResponse>(it) }.getOrNull() }
                val fieldMessage = parsed?.errors?.values?.flatten()?.joinToString(" ")
                ApiException(
                    statusCode = error.code(),
                    message = parsed?.message ?: fieldMessage ?: "Request failed (${error.code()})",
                    fieldErrors = parsed?.errors ?: emptyMap()
                )
            }

            is IOException -> ApiException(0, "No internet connection. Check your connection and try again.")
            else -> ApiException(0, error.message ?: "Something went wrong. Please try again.")
        }
    }
}
