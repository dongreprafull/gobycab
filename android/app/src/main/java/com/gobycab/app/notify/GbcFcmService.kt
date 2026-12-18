package com.gobycab.app.notify

import com.gobycab.app.data.ApiClient
import com.gobycab.app.data.RegisterPushTokenRequest
import com.gobycab.app.data.Session
import com.gobycab.app.data.safeApiCall
import com.google.firebase.messaging.FirebaseMessagingService
import com.google.firebase.messaging.RemoteMessage
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

/**
 * Receives chat/booking push notifications from our server via FCM. Messages are sent
 * data-only (see sendPushToUser() in includes/functions.php) rather than as FCM
 * "notification" payloads, so this method -- not the system tray automatically -- always
 * decides whether/how to show a notification, the same way whether the app is foregrounded,
 * backgrounded, or fully closed (Android starts this service to deliver the message either way).
 */
class GbcFcmService : FirebaseMessagingService() {

    override fun onNewToken(token: String) {
        super.onNewToken(token)
        // Fire-and-forget: register the new token with whichever user is logged in on this
        // device right now. If nobody is logged in yet, this silently does nothing -- the
        // login/startup flow (GoByCabNav.kt) registers the current token once a session exists.
        CoroutineScope(Dispatchers.IO).launch {
            val session = Session(applicationContext)
            val authToken = session.currentToken() ?: return@launch
            val api = ApiClient.get(applicationContext, session)
            safeApiCall { api.registerPushToken(RegisterPushTokenRequest(token, "android")) }
                .onSuccess { session.rememberRegisteredFcmToken(token) }
        }
    }

    override fun onMessageReceived(message: RemoteMessage) {
        super.onMessageReceived(message)
        val data = message.data
        val title = data["title"] ?: message.notification?.title ?: "GoByCab"
        val body = data["body"] ?: message.notification?.body ?: ""
        ensureChannel(applicationContext)
        GbcNotifications.show(applicationContext, title, body)
    }

    private fun ensureChannel(context: android.content.Context) {
        GbcNotifications.ensureChannel(context)
    }
}
