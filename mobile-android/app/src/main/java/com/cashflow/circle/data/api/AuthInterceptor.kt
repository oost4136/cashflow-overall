package com.cashflow.circle.data.api

import okhttp3.Interceptor
import okhttp3.Response

class AuthInterceptor : Interceptor {
    @Volatile
    var token: String? = null

    override fun intercept(chain: Interceptor.Chain): Response {
        val request = chain.request().newBuilder()
        token?.let { request.header("Authorization", "Bearer $it") }
        return chain.proceed(request.build())
    }
}
