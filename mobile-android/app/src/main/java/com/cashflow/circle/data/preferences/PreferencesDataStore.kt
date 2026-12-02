package com.cashflow.circle.data.preferences

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.booleanPreferencesKey
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import dagger.hilt.android.qualifiers.ApplicationContext
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map
import javax.inject.Inject
import javax.inject.Singleton

private val Context.dataStore: DataStore<Preferences> by preferencesDataStore(name = "cashflow_prefs")

@Singleton
class PreferencesDataStore @Inject constructor(
    @param:ApplicationContext private val context: Context
) {
    private val tokenKey = stringPreferencesKey("access_token")
    private val biometricEnabledKey = booleanPreferencesKey("biometric_enabled")

    val accessToken: Flow<String?> = context.dataStore.data.map { it[tokenKey] }
    val biometricEnabled: Flow<Boolean> = context.dataStore.data.map { it[biometricEnabledKey] == true }

    suspend fun setAccessToken(token: String) {
        context.dataStore.edit { it[tokenKey] = token }
    }

    suspend fun clearAccessToken() {
        context.dataStore.edit { it.remove(tokenKey) }
    }

    suspend fun setBiometricEnabled(enabled: Boolean) {
        context.dataStore.edit { it[biometricEnabledKey] = enabled }
    }
}
