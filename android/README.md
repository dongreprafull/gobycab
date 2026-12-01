# GoByCab Android (native, Jetpack Compose)

Fully native app — Kotlin + Jetpack Compose + Material3, talking to the
PHP/MySQL backend over a JSON REST API (`/api/...` on the same server,
see `includes/api.php` and `api/` at the repo root) instead of loading web
pages in a WebView. Built this way for a polished, Play-Store-ready UI
matching the reference mockups (black + yellow theme).

## What's here

- `data/Api.kt`, `data/Models.kt` — Retrofit interface + request/response
  models for every backend endpoint (OTP login, ride search/detail/create,
  seat booking + accept/reject/cancel/complete/review, vehicle registration,
  dues, misuse reporting).
- `data/Session.kt` — DataStore-backed session: stores the bearer token and
  a light cache of the logged-in user across app restarts.
- `ui/theme/Theme.kt` — black + yellow Material3 color scheme.
- `ui/screens/` — every screen (splash, onboarding, role picker, login/OTP,
  home/search, search results, trip details, seat selection, booking
  confirmation, my bookings, vehicle registration, misuse report, profile,
  operator dashboard, add trip, platform balance / dues).
- `ui/nav/GoByCabNav.kt` — navigation graph + the bottom-tab shell (Home,
  My Rides, Dashboard, Profile).
- `BuildConfig.BASE_URL` — single place the app points at a domain, set in
  `app/build.gradle.kts`. Currently `https://gobycab.dailysocially.com/`
  (Prafull's own domain). Swap later for the final production domain — no
  other code change needed.

## Before this builds

Needs Android Studio / an Android SDK to actually compile and run — this
environment has no Android toolchain, so the Kotlin here is written
carefully but relies on the GitHub Actions workflow (`.github/workflows/
build-apk.yml`) to build and catch any compile errors on push. Launcher
icons are already generated (`mipmap/ic_launcher*`).

## Open items

- OTP is dev-mode (no SMS gateway wired up yet) — the API returns the OTP
  in its response (`dev_otp`) so the flow can be tested end-to-end; swap in
  a real gateway (MSG91/Twilio/etc.) in `api/auth/send_otp.php` later.
- Dues "Pay" button is a stub (marks the due cleared) until a real payment
  method (UPI/wallet) is decided — see `api/dues/pay_stub.php`.
- No push notifications yet (driver accept/reject, booking updates) — would
  need FCM wiring, not a rewrite.
