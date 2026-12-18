plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
    id("com.google.gms.google-services")
}

android {
    namespace = "com.gobycab.app"
    compileSdk = 36

    defaultConfig {
        applicationId = "com.gobycab.app"
        minSdk = 24
        targetSdk = 36
        versionCode = 4
        versionName = "2.2"
        // Production domain.
        buildConfigField("String", "BASE_URL", "\"https://gobycab.in/\"")

        // Google OAuth "Web application" client ID (NOT the Android client ID).
        // Google's documented pattern: request an ID token for this same Web
        // client ID from the Android app via Credential Manager, and verify
        // it server-side -- that's what includes/oauth.php does. Create one
        // at https://console.cloud.google.com/apis/credentials and paste it
        // here (fine to keep in source -- client IDs aren't secret; only the
        // client SECRET, which lives server-side only, must stay private).
        buildConfigField("String", "GOOGLE_WEB_CLIENT_ID", "\"155358069818-jmq4rtjlmvum4uqucmn8pi69esb2142j.apps.googleusercontent.com\"")
    }

    // Play Store release signing. Reads from environment variables only -- the
    // keystore file itself and its passwords are never committed to this (public)
    // repo. Locally/CI without these env vars set, the release build type simply
    // falls back to unsigned (fine for CI's existing debug-only flow).
    val ksPath = System.getenv("GOBYCAB_KEYSTORE_PATH")
    val ksStorePass = System.getenv("GOBYCAB_KEYSTORE_PASSWORD")
    val ksKeyAlias = System.getenv("GOBYCAB_KEY_ALIAS")
    val ksKeyPass = System.getenv("GOBYCAB_KEY_PASSWORD")
    if (!ksPath.isNullOrBlank()) {
        signingConfigs {
            create("release") {
                storeFile = file(ksPath)
                storePassword = ksStorePass
                keyAlias = ksKeyAlias
                keyPassword = ksKeyPass
            }
        }
    }

    // Fixed debug keystore (committed -- debug keystores aren't secret, this is
    // standard practice). Without this, AGP auto-generates a NEW debug keystore
    // per machine/CI-run, so every CI-built debug APK gets a different signing
    // SHA-1 -- which breaks Google Sign-In: Credential Manager's "Sign in with
    // Google" verifies the calling app's signing cert against an Android OAuth
    // client (package name + SHA-1) registered in Google Cloud Console, and
    // that registration needs one STABLE SHA-1 to point at. This keystore
    // makes every debug build (local or CI) use the same SHA-1, always.
    signingConfigs {
        getByName("debug") {
            storeFile = file("debug.keystore")
            storePassword = "android"
            keyAlias = "androiddebugkey"
            keyPassword = "android"
        }
    }

    buildTypes {
        release {
            isMinifyEnabled = false
            if (!ksPath.isNullOrBlank()) {
                signingConfig = signingConfigs.getByName("release")
            }
        }
    }
    buildFeatures {
        buildConfig = true
        compose = true
    }
    composeOptions {
        kotlinCompilerExtensionVersion = "1.5.14"
    }
    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }
    kotlinOptions {
        jvmTarget = "17"
    }
    packaging {
        resources {
            excludes += "/META-INF/{AL2.0,LGPL2.1}"
        }
    }
}

dependencies {
    implementation("androidx.core:core-ktx:1.13.1")
    implementation("androidx.activity:activity-compose:1.9.0")
    implementation("androidx.lifecycle:lifecycle-runtime-ktx:2.8.1")
    implementation("androidx.lifecycle:lifecycle-viewmodel-compose:2.8.1")

    val composeBom = platform("androidx.compose:compose-bom:2024.06.00")
    implementation(composeBom)
    implementation("androidx.compose.ui:ui")
    implementation("androidx.compose.ui:ui-graphics")
    implementation("androidx.compose.ui:ui-tooling-preview")
    implementation("androidx.compose.material:material-icons-extended")
    implementation("androidx.compose.material3:material3")
    implementation("androidx.navigation:navigation-compose:2.7.7")

    implementation("com.squareup.retrofit2:retrofit:2.11.0")
    implementation("com.squareup.retrofit2:converter-gson:2.11.0")
    implementation("com.squareup.okhttp3:okhttp:4.12.0")
    implementation("com.squareup.okhttp3:logging-interceptor:4.12.0")

    implementation("androidx.datastore:datastore-preferences:1.1.1")

    // Free map rendering (OpenStreetMap tiles) -- no API key needed.
    implementation("org.osmdroid:osmdroid-android:6.1.18")

    // Device GPS location for the "Use current location" buttons.
    implementation("com.google.android.gms:play-services-location:21.3.0")
    implementation("org.jetbrains.kotlinx:kotlinx-coroutines-play-services:1.8.1")

    // Google Sign-In (modern Credential Manager API) -- replaces mobile+OTP login.
    implementation("androidx.credentials:credentials:1.3.0")
    implementation("androidx.credentials:credentials-play-services-auth:1.3.0")
    implementation("com.google.android.libraries.identity.googleid:googleid:1.1.1")

    // Facebook Login SDK.
    implementation("com.facebook.android:facebook-login:17.0.1")

    // Firebase Cloud Messaging -- chat + booking push notifications, including
    // while the app is backgrounded or fully closed.
    // Pinned to a BOM from before Kotlin 2.0 existed (released May 2024), so
    // none of its Kotlin-compiled artifacts can carry newer stdlib metadata
    // than this project's Kotlin 1.9.24 compiler can read (a newer BOM pulls
    // in kotlin-stdlib 2.1.x and fails compileDebugKotlin with "compiled
    // with an incompatible version of Kotlin").
    implementation(platform("com.google.firebase:firebase-bom:32.8.1"))
    implementation("com.google.firebase:firebase-messaging")
}
