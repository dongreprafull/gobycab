plugins {
    id("com.android.application") version "8.7.3" apply false
    id("org.jetbrains.kotlin.android") version "1.9.24" apply false
    // Reads app/google-services.json and wires Firebase config into the app build --
    // needed for FCM (chat push notifications).
    id("com.google.gms.google-services") version "4.6.0" apply false
}
