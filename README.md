# GoByCab

BlaBlaCar-style carpooling platform, restricted to **tourist-permit vehicles only**
(no private cars). Web (PHP/MySQL) + a native Android app sharing one backend.

## What's built

- **Single login, dual role, via Google / Facebook** — one account can both
  post a ride and search/book a seat (`public/login.php`,
  `public/complete_profile.php`, `includes/oauth.php`). Mobile+OTP login has
  been removed; a mobile number is still collected once at profile-completion
  (used for ride chat / call, never for login).
- **Tourist vehicle registration** — document upload + admin manual
  verification is currently **OFF** (feature flag
  `vehicle_verification_enabled` in Settings, default `0`): a vehicle is
  auto-approved the moment it's added, no documents needed, so new operators
  can post a ride immediately. Turn the flag back on later (Admin ->
  Settings -> App Settings) once there's enough volume to justify manual
  document review again — the upload fields and admin approval queue both
  come straight back, no code changes needed
  (`public/add_vehicle.php`, `admin/vehicles.php`).
- **Ride posting** — category-bound seat count (4/6/7/8 seater), AC/Non-AC,
  route/date/price (`public/post_ride.php`).
- **Bus-style seat-map booking** — passengers pick individual seats, not just
  a seat count (`public/ride_details.php`).
- **Accept/reject/complete/cancel + reviews** — driver accepts or rejects a
  booking request, marks a ride completed, both sides rate each other
  afterwards (`public/my_bookings.php`).
- **Cancellation penalty rule** — cancelling always requires a reason; 2
  cancellations by the same user on the same calendar day blocks that user
  from posting a ride or making a booking for the rest of that day.
- **₹49-per-seat due + post-lock (admin-toggled, OFF by default)**.
- **Misuse reporting** — vehicle number + photo + description, emailed to the
  admin address in `settings`, logged in `misuse_reports`.

## Security

- **Login**: Google and Facebook OAuth only (`includes/oauth.php`). ID
  tokens / access tokens are verified server-side on every login; the app
  never sees our client secret.
- **Admin panel**: separate email/mobile + password login
  (`admin/login.php`), bcrypt-hashed, with per-IP and per-account rate
  limiting + lockout. One-time setup/reset tool: `admin/set_password.php`
  (gated by `GOBYCAB_ADMIN_SETUP_KEY`, see Setup below).
- **CSRF**: every admin form is auto-protected (`admin/_guard.php` +
  `admin/_layout.php`); every public POST form calls `csrfVerify()` /
  prints `csrfField()` (`includes/security.php`).
- **Rate limiting**: admin login, OAuth callbacks, API login/vehicle-add,
  and misuse reports are all throttled (`rateLimitCheck()` in
  `includes/security.php`, backed by the `rate_limits` table).
- **Sessions**: HttpOnly + Secure + SameSite=Lax cookies, session id
  regenerated on every login.
- **Headers / hosting**: `.htaccess` forces HTTPS, sets CSP/HSTS/X-Frame-
  Options/etc., blocks direct access to `includes/`, `sql/`, `.git`, and
  disables PHP execution inside `uploads/` (so an uploaded file can never
  run as a script).
- **Uploads** (still used for misuse-report photos, and for vehicle docs if
  the verification flag is switched back on): validated by real MIME type,
  saved under random filenames, never the original name.

## Not decided yet

- Online payment vs cash/offline at booking time.
- Whether misuse reports require login (currently: guest allowed).
- Payment method for clearing dues (UPI/wallet) — `dues.php` has a stub button.

## Setup

1. Create the database: `mysql -u root -p < sql/schema.sql` (fresh install),
   or for an already-live database apply
   `sql/migration_2026_12_oauth_security.sql`.
2. Set DB env vars (or create `includes/db.local.php`, gitignored):
   `GOBYCAB_DB_HOST`, `GOBYCAB_DB_NAME`, `GOBYCAB_DB_USER`, `GOBYCAB_DB_PASS`
3. **OAuth credentials** (required for login to work) — set these env vars,
   or create `includes/oauth.local.php` (gitignored) defining the same
   variable names:
   - `GOBYCAB_GOOGLE_CLIENT_ID`, `GOBYCAB_GOOGLE_CLIENT_SECRET` — from a
     Google Cloud Console project, OAuth 2.0 **Web application** client, with
     authorized redirect URI
     `https://gobycab.in/public/auth_google_callback.php` (and the Android
     app configured to request an ID token for this same Web client ID).
   - `GOBYCAB_FACEBOOK_APP_ID`, `GOBYCAB_FACEBOOK_APP_SECRET` — from a Meta
     for Developers app with Facebook Login enabled, Valid OAuth Redirect
     URI `https://gobycab.in/public/auth_facebook_callback.php`.
   - Until these are set, the login page simply shows "coming soon" instead
     of a broken button.
4. **Admin account**: give an existing user `is_admin = 1` in the database,
   then set `GOBYCAB_ADMIN_SETUP_KEY` (a long random string) as an env var
   and visit `/admin/set_password.php?setup_key=YOUR_KEY` once to set that
   admin's password. Log in at `/admin/login.php`.
5. Point your webserver's document root at this folder. `index.php`
   redirects to `/public/index.php`.
6. `uploads/vehicles/` and `uploads/reports/` must be writable by the
   webserver (their `.htaccess` blocks script execution inside them).

## Android app

In `/android` — a native Kotlin/Compose app calling the same JSON API
(`/api/...`). See `android/README.md`.
