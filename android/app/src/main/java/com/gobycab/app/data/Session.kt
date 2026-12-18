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
        val SEEN_CHAT = stringPreferencesKey("seen_chat") // "bookingId~lastAt;..."
        val SEEN_BOOKING_STATUS = stringPreferencesKey("seen_booking_status") // "bookingId~status;..."
        val REGISTERED_FCM_TOKEN = stringPreferencesKey("registered_fcm_token")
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

    /**
     * In-app notification support: returns the chat threads/bookings whose state is new since
     * the last check, then remembers the new state. Used to beep/notify only once per change
     * while the app is running (we don't have a push server, so this is a foreground poll).
     */
    suspend fun diffAndRememberChat(threads: List<ChatThread>): List<ChatThread> {
        val raw = context.dataStore.data.first()[Keys.SEEN_CHAT] ?: ""
        val firstEverPoll = raw.isBlank()
        val seen = raw.split(";").filter { it.isNotBlank() }.associate { entry ->
            val p = entry.split("~", limit = 2)
            (p.getOrNull(0) ?: "") to (p.getOrNull(1) ?: "")
        }
        val changed = if (firstEverPoll) {
            // Nothing to compare against yet (first poll after install/login) -- just baseline
            // the current state silently instead of beeping for every existing thread at once.
            emptyList()
        } else {
            threads.filter { t ->
                val key = t.booking_id.toString()
                val lastAt = t.last_at ?: ""
                // Either a brand-new thread (new booking/chat) or an existing one with new activity.
                lastAt.isNotBlank() && seen[key] != lastAt
            }
        }
        context.dataStore.edit { prefs ->
            prefs[Keys.SEEN_CHAT] = threads.joinToString(";") { "${it.booking_id}~${it.last_at ?: ""}" }
        }
        return changed
    }

    suspend fun diffAndRememberBookingStatus(items: List<Pair<Int, String>>): List<Pair<Int, String>> {
        val raw = context.dataStore.data.first()[Keys.SEEN_BOOKING_STATUS] ?: ""
        val firstEverPoll = raw.isBlank()
        val seen = raw.split(";").filter { it.isNotBlank() }.associate { entry ->
            val p = entry.split("~", limit = 2)
            (p.getOrNull(0) ?: "") to (p.getOrNull(1) ?: "")
        }
        // Either a brand-new booking (new request) or an existing one whose status changed.
        val changed = if (firstEverPoll) emptyList() else items.filter { (id, status) -> seen[id.toString()] != status }
        context.dataStore.edit { prefs ->
            prefs[Keys.SEEN_BOOKING_STATUS] = items.joinToString(";") { "${it.first}~${it.second}" }
        }
        return changed
    }

    suspend fun save(token: String, user: User) {
        context.dataStore.edit {
            it[Keys.TOKEN] = token
            it[Keys.USER_ID] = user.id
            it[Keys.USER_NAME] = user.name
            it[Keys.USER_MOBILE] = user.mobile ?: ""
            it[Keys.IS_ADMIN] = user.is_admin
        }
    }

    suspend fun updateUser(user: User) {
        context.dataStore.edit {
            it[Keys.USER_NAME] = user.name
            it[Keys.USER_MOBILE] = user.mobile ?: ""
            it[Keys.IS_ADMIN] = user.is_admin
        }
    }

    suspend fun clear() {
        context.dataStore.edit { it.clear() }
    }

    suspend fun currentToken(): String? = tokenFlow.first()

    /** The FCM token we last successfully registered with the backend, or null if none yet. */
    suspend fun lastRegisteredFcmToken(): String? = context.dataStore.data.first()[Keys.REGISTERED_FCM_TOKEN]

    suspend fun rememberRegisteredFcmToken(token: String) {
        context.dataStore.edit { it[Keys.REGISTERED_FCM_TOKEN] = token }
    }
}
