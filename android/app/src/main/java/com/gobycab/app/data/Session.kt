package com.gobycab.app.data

import android.content.Context
import androidx.datastore.preferences.core.booleanPreferencesKey
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.intPreferencesKey
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map

private val Context.dataStore by preferencesDataStore(name = "gobycab_session")

/** Holds the bearer token + a light cache of the logged-in user, across app restarts. */
class Session(private val context: Context) {
    private object Keys {
        val TOKEN = stringPreferencesKey("token")
        val USER_ID = intPreferencesKey("user_id")
        val USER_NAME = stringPreferencesKey("user_name")
        val USER_MOBILE = stringPreferencesKey("user_mobile")
        val IS_ADMIN = booleanPreferencesKey("is_admin")
    }

    val tokenFlow: Flow<String?> = context.dataStore.data.map { it[Keys.TOKEN] }
    val userNameFlow: Flow<String?> = context.dataStore.data.map { it[Keys.USER_NAME] }
    val userMobileFlow: Flow<String?> = context.dataStore.data.map { it[Keys.USER_MOBILE] }
    val isAdminFlow: Flow<Boolean> = context.dataStore.data.map { it[Keys.IS_ADMIN] ?: false }

    suspend fun save(token: String, user: User) {
        context.dataStore.edit {
            it[Keys.TOKEN] = token
            it[Keys.USER_ID] = user.id
            it[Keys.USER_NAME] = user.name
            it[Keys.USER_MOBILE] = user.mobile
            it[Keys.IS_ADMIN] = user.is_admin
        }
    }

    suspend fun updateUser(user: User) {
        context.dataStore.edit {
            it[Keys.USER_NAME] = user.name
            it[Keys.USER_MOBILE] = user.mobile
            it[Keys.IS_ADMIN] = user.is_admin
        }
    }

    suspend fun clear() {
        context.dataStore.edit { it.clear() }
    }

    suspend fun currentToken(): String? = tokenFlow.first()
}
