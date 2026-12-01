# GoByCab

BlaBlaCar-style carpooling platform, restricted to **tourist-permit vehicles only**
(no private cars). Web (PHP/MySQL) first; the Android app will call the same
backend once the web MVP is confirmed working. Full spec/workflow is in the
`GoByCab – App Workflow` doc (shared separately) — this repo implements v1 of it.

## What's built (v1 MVP)

- **Single login, dual role** — mobile OTP login; one account can both post a
  ride and search/book a seat (`public/login.php`, `public/complete_profile.php`).
- **Tourist vehicle registration + admin verification** — permit/RC/DL/photo
  upload, locked out of "Post a Ride" until an admin approves
  (`public/add_vehicle.php`, `admin/verifications.php`).
- **Ride posting** — category-bound seat count (4/6/7/8 seater), AC/Non-AC,
  route/date/price (`public/post_ride.php`).
- **Bus-style seat-map booking** — passengers pick individual seats, not just
  a seat count (`public/ride_details.php`).
- **Accept/reject/complete/cancel + reviews** — driver accepts or rejects a
  booking request, marks a ride completed, both sides rate each other
  afterwards (`public/my_bookings.php`).
- **Cancellation penalty rule** — cancelling always requires a reason; 2
  cancellations by the same user on the same calendar day blocks that user
  from posting a ride or making a booking for the rest of that day
  (`includes/functions.php: isBlockedForCancellationsToday`).
- **₹49-per-seat due + post-lock (admin-toggled, OFF by default)** — the whole
  ledger is built and wired in, but the admin switch in
  `admin/settings.php` is OFF, so nothing is charged until it's turned on.
- **Misuse reporting** — vehicle number + photo + description, emailed to the
  admin address in `settings`, logged in `misuse_reports`
  (`public/report.php`, `admin/reports.php`).

## Not decided yet (see the workflow doc, section 12)

- Online payment vs cash/offline at booking time.
- Whether misuse reports require login (currently: guest allowed).
- Payment method for clearing dues (UPI/wallet) — `dues.php` has a stub button.

## Setup

1. Create the database: `mysql -u root -p < sql/schema.sql`
2. Set DB env vars (or edit `includes/db.php` directly for local testing):
   `GOBYCAB_DB_HOST`, `GOBYCAB_DB_NAME`, `GOBYCAB_DB_USER`, `GOBYCAB_DB_PASS`
3. Point your webserver's document root at this folder. `index.php` redirects
   to `/public/index.php`.
4. Make yourself an admin after your first login:
   `UPDATE users SET is_admin = 1 WHERE mobile = 'YOUR_MOBILE';`
5. OTP login is in **dev mode** — there's no SMS gateway wired up yet, so the
   OTP is shown on-screen after "Send OTP". Swap in a real provider
   (MSG91/Twilio/etc.) in `public/login.php` before going live.
6. `uploads/vehicles/` and `uploads/reports/` must be writable by the webserver.

## Android app

In `/android` — a WebView wrapper around this same website (decided over
native, to keep one backend/codebase). See `android/README.md` for what's
there and what's still needed (launcher icon, real domain, build-testing in
Android Studio — this environment has no Android SDK to verify it with).
