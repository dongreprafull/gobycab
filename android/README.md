# GoByCab Android (native, Jetpack Compose)

Fully native app — Kotlin + Jetpack Compose + Material3, talking to the
PHP/MySQL backend over a JSON REST API (`/api/...` on the same server,
see `includes/api.php` and `api/` at the repo root) instead of loading web
pages in a WebView. Built this way for a polished, Play-Store-ready UI
matching the reference mockups (black + yellow theme).

## What's here

- `data/Api.kt`, `data/Models.kt` — Retrofit interface + request/response
  models for every backend endpoint (Google/Facebook login, ride
  search/detail/create, seat booking + accept/reject/cancel/complete/review,
  vehicle registration, dues, misuse reporting).
- `data/Session.kt` — DataStore-backed session: stores the bearer token and
  a light cache of the logged-in user across app restarts.
- `auth/SocialAuth.kt` — shared Facebook `CallbackManager` singleton;
  `MainActivity.onActivityResult` forwards to it.
- `ui/theme/Theme.kt` — black + yellow Material3 color scheme.
- `ui/screens/` — every screen (splash, onboarding, role picker, Google/
  Facebook login, home/search, search results, trip details, seat
  selection, booking confirmation, my bookings, vehicle registration,
  misuse report, profile, operator dashboard, add trip, platform balance /
  dues).
- `ui/nav/GoByCabNav.kt` — navigation graph + the bottom-tab shell (Home,
  My Rides, Dashboard, Profile).
- `BuildConfig.BASE_URL` — single place the app points at a domain, set in
  `app/build.gradle.kts`. Now `https://gobycab.in/`.

## Login (Google / Facebook)

Mobile+OTP login is gone. `ui/screens/AuthScreens.kt` → `LoginScreen` signs
the user in natively:

- **Google**: Credential Manager (`androidx.credentials` +
  `googleid`) requests an ID token for `BuildConfig.GOOGLE_WEB_CLIENT_ID`,
  then POSTs it to `api/auth/google_login.php`, which verifies it
  server-side and returns our own bearer token.
- **Facebook**: the Facebook Login SDK (`com.facebook.android:facebook-login`)
  returns an access token, POSTed to `api/auth/facebook_login.php`.

**Google sign-in is live**: `GOOGLE_WEB_CLIENT_ID` in `app/build.gradle.kts`
is set to the real Web application OAuth client ID, and the matching
client ID + secret are configured server-side (`includes/oauth.local.php`
on the production server).

**Important -- debug signing is now pinned** (`app/debug.keystore`,
committed, password/alias all `android`/`androiddebugkey`): Credential
Manager's "Sign in with Google" cross-checks the calling app's signing
certificate against an **Android** OAuth client (package name + SHA-1)
registered in Google Cloud Console -- separate from the Web client ID
above, which is only for server-side token verification. Without a
pinned debug keystore, every CI build got a fresh random SHA-1 and
Google always failed it with a generic "sign-in was cancelled or
failed" error. Add an Android OAuth client in the *same* Google Cloud
project as the Web client:
  - Package name: `com.gobycab.app`
  - SHA-1: `9E:32:EA:70:92:93:1C:B7:0A:9C:90:26:69:4B:0A:B5:9D:7A:5D:4E`
    (get it again any time with `keytool -list -v -keystore
    app/debug.keystore -storepass android -alias androiddebugkey`)

A **signed Play Store release build** (once `GOBYCAB_KEYSTORE_BASE64` etc.
secrets are set, see root `README.md`) uses a *different* keystore/SHA-1
-- add that SHA-1 too (as a second Android OAuth client, or added to the
same one) once that release keystore exists, or Google sign-in will fail
in the signed release build even though it works in debug.

**Facebook sign-in still needs its placeholders filled in** (already wired
into the code, just empty):

1. `app/src/main/res/values/strings.xml` → `facebook_app_id`,
   `facebook_client_token`, `fb_login_protocol_scheme`: from a Meta for
   Developers app with Facebook Login enabled (backend needs
   `GOBYCAB_FACEBOOK_APP_ID` / `GOBYCAB_FACEBOOK_APP_SECRET` to match).

A mobile number is still collected once, right after first login
(`CompleteProfileScreen`) — used for ride chat/calling, never for signing in.

## Vehicle registration

Document upload (permit/RC/DL/photo) + manual admin verification is
switched off for now (`AddVehicleScreen` only asks for vehicle number,
category, AC/Non-AC — the server auto-approves). If
`vehicleVerificationEnabled()` is ever turned back on server-side, this
screen will need its document pickers restored (see git history / the web
version in `public/add_vehicle.php` for reference).

## Before this builds

Needs Android Studio / an Android SDK to actually compile and run — this
environment has no Android toolchain, so the Kotlin here is written
carefully but relies on the GitHub Actions workflow (`.github/workflows/
build-apk.yml`) to build and catch any compile errors on push. Launcher
icons are already generated (`mipmap/ic_launcher*`).

## Open items

- Dues "Pay" button is a stub (marks the due cleared) until a real payment
  method (UPI/wallet) is decided — see `api/dues/pay_stub.php`.
- No push notifications yet (driver accept/reject, booking updates) — would
  need FCM wiring, not a rewrite.
- Facebook Login needs the app's release/debug signing key hash registered
  in the Meta app's Android settings, or the native flow will fail even
  with correct App ID/secret.
