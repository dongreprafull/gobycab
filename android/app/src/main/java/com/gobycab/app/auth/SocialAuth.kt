package com.gobycab.app.auth

import com.facebook.CallbackManager

/**
 * One shared Facebook CallbackManager for the whole app. MainActivity
 * forwards its onActivityResult to this; LoginScreen registers a
 * FacebookCallback against it right before starting the native Facebook
 * Login flow. Kept as a tiny singleton so MainActivity doesn't need to know
 * about the login screen's internals.
 */
object FacebookAuthManager {
    val callbackManager: CallbackManager = CallbackManager.Factory.create()
}
