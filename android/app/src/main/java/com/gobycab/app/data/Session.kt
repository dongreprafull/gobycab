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
        val SEARCH_HISTORY = stringPreferencesKey("search_history")
    }

    val tokenFlow: Flow<String?> = context.dataStore.data.map { it[Keys.TOKEN] }
    val userNameFlow: Flow<String?> = context.dataStore.data.map { it[Keys.USER_NAME] }
    val userMobileFlow: Flow<String?> = context.dataStore.data.map { it[Keys.USER_MOBILE] }
    val isAdminFlow: Flow<Boolean> = context.dataStore.data.map { it[Keys.IS_ADMIN] ?: false }

    /** Recent ride searches, newest first, as (from, to) pairs. Capped at 8 entries. */
    val searchHistoryFlow: Flow<List<Pair<String, String>>> = context.dataStore.data.map { prefs ->
        val raw = prefs[Keys.SEARCH_HISTORY] ?: ""
        if (raw.isBlank()) emptyList()
        else raw.split(";").mapNotNull { entry ->
            val parts = entry.split("~")
            if (parts.size == 2 && (parts[0].isNotBlank() || parts[1].isNotBlank())) parts[0] to parts[1] else null
        }
    }

    suspend fun addSearchHistory(from: String, to: String) {
        if (from.isBlank() && to.isBlank()) return
        context.dataStore.edit { prefs ->
            val raw = prefs[Keys.SEARCH_HISTORY] ?: ""
            val existing = if (raw.isBlank()) emptyList() else raw.split(";")
            val entry = "${from.trim()}~${to.trim()}"
            val updated = (listOf(entry) + existing.filterNot { it == entry }).take(8)
            prefs[Keys.SEARCH_HISTORY] = updated.joinToString(";")
        }
    }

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
