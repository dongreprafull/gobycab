# GoByCab Android (WebView wrapper)

Thin native wrapper around the GoByCab website — same PHP backend, no
separate API layer. Chosen so web and Android ship from one codebase while
the business flow is still changing.

## What's here

- `MainActivity.kt` — WebView + file-chooser bridge (so an `<input type="file">`
  on a page, like the vehicle-document or misuse-report upload forms, opens
  the native picker/camera) + pull-to-refresh + WebView back-navigation.
- `BuildConfig.BASE_URL` — single place to point the app at a domain, set in
  `app/build.gradle.kts`. Currently `https://TEMP-DOMAIN-GOES-HERE/` as a
  placeholder.
- `network_security_config.xml` — allows plain HTTP for the temp domain only
  (while SSL isn't set up yet); tighten/remove once the real domain has HTTPS.

## Before this builds

1. **Launcher icon is missing.** Open this folder in Android Studio and use
   *New ▸ Image Asset* to generate `mipmap/ic_launcher` (and
   `ic_launcher_round`) — that wasn't something I could generate here.
2. **Set the real domain** in `app/build.gradle.kts` (`BASE_URL`) and in
   `network_security_config.xml`, once hosting is confirmed.
3. Needs Android Studio / an Android SDK to actually compile — this
   environment has no Android toolchain, so the Kotlin here is written
   carefully but not build-verified. Open it in Android Studio first and fix
   anything Gradle flags before relying on it.

## Open items

- Login is whatever the website's session/cookies do inside the WebView —
  fine for v1, but if push notifications or native camera-to-upload (instead
  of the browser's own file picker) are wanted later, that needs a thin
  JS-bridge addition, not a rewrite.
