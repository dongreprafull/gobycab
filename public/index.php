<?php
require_once __DIR__ . '/../includes/functions.php';

$fromCity = trim($_GET['from_city'] ?? '');
$toCity = trim($_GET['to_city'] ?? '');
$rideDate = $_GET['ride_date'] ?? '';
$acOnly = isset($_GET['ac_only']);
$seats = max(1, (int) ($_GET['seats'] ?? 1));
$isSearch = $fromCity !== '' || $toCity !== '' || $rideDate !== '';

$rides = [];
if ($isSearch) {
    $sql = "SELECT r.*, v.vehicle_number, v.car_name, v.category_seats, v.ac_type, u.name AS driver_name,
                   (SELECT COUNT(*) FROM ride_seats WHERE ride_id = r.id AND status = 'available') AS seats_left
            FROM rides r
            JOIN vehicles v ON v.id = r.vehicle_id
            JOIN users u ON u.id = r.driver_id
            WHERE r.status = 'live'";
    $params = [];
    if ($fromCity !== '') { $sql .= ' AND r.from_city LIKE ?'; $params[] = '%' . resolveCityToken($fromCity) . '%'; }
    if ($toCity !== '') { $sql .= ' AND r.to_city LIKE ?'; $params[] = '%' . resolveCityToken($toCity) . '%'; }
    if ($rideDate !== '') { $sql .= ' AND r.ride_date = ?'; $params[] = $rideDate; }
    if ($acOnly) { $sql .= " AND v.ac_type = 'AC'"; }
    $sql .= ' HAVING seats_left >= ?';
    $params[] = $seats;
    $sql .= ' ORDER BY r.ride_date, r.departure_time';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rides = $stmt->fetchAll();
}

// Popular routes for the marketing homepage -- pulled from admin-managed
// routes if any exist, otherwise a sensible Maharashtra-focused default.
$popularRoutes = $pdo->query("SELECT from_city, to_city FROM routes WHERE active = 1 ORDER BY id LIMIT 3")->fetchAll();
if (!$popularRoutes) {
    $popularRoutes = [
        ['from_city' => 'Pune', 'to_city' => 'Mumbai'],
        ['from_city' => 'Nashik', 'to_city' => 'Pune'],
        ['from_city' => 'Aurangabad', 'to_city' => 'Pune'],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GoByCab - Verified Tourist-Cab Carpooling Across Maharashtra</title>
    <meta name="description" content="GoByCab connects travellers with verified tourist-permit cab operators. Book a seat or share your ride, split the cost, and travel with verified, permitted drivers only.">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>

<div class="hero">
    <div class="hero-inner">
        <div class="hero-text">
            <h1>Travel Together. <span class="accent">Spend Smarter.</span></h1>
            <p>GoByCab connects you with verified tourist-permit cab operators heading your way — share the seat, split the fare, skip the private-car guesswork.</p>
        </div>
        <img class="hero-img" src="https://images.unsplash.com/photo-1475782944331-0ea8c9089a6a?auto=format&amp;fit=crop&amp;w=900&amp;q=80" alt="Travellers sharing a carpool ride" loading="lazy">
    </div>
    <form method="get" class="search-form">
        <div class="search-field">
            <label>From</label>
            <input type="text" name="from_city" placeholder="City or place" value="<?= h($fromCity) ?>">
        </div>
        <div class="search-divider"></div>
        <div class="search-field">
            <label>To</label>
            <input type="text" name="to_city" placeholder="City or place" value="<?= h($toCity) ?>">
        </div>
        <div class="search-divider"></div>
        <div class="search-field">
            <label>Date</label>
            <input type="date" name="ride_date" value="<?= h($rideDate) ?>">
        </div>
        <div class="search-divider"></div>
        <div class="search-field search-field-seats">
            <label>Passengers</label>
            <select name="seats">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                    <option value="<?= $i ?>" <?= $seats === $i ? 'selected' : '' ?>><?= $i ?> seat<?= $i > 1 ? 's' : '' ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <button type="submit" class="search-btn">Search Cabs</button>
    </form>
</div>

<?php if ($isSearch): ?>

<div class="ride-list">
<?php if (!$rides): ?>
    <p class="muted">No rides found for <?= $seats ?> seat<?= $seats > 1 ? 's' : '' ?>. Try again later or post your own ride.</p>
<?php endif; ?>
<?php foreach ($rides as $ride): ?>
    <a class="ride-card" href="/public/ride_details.php?id=<?= $ride['id'] ?>">
        <div class="ride-route"><?= h($ride['from_city']) ?> &rarr; <?= h($ride['to_city']) ?></div>
        <div class="ride-meta">
            <?= h($ride['ride_date']) ?> at <?= h(substr($ride['departure_time'], 0, 5)) ?>
            <?php if ($ride['car_name']): ?>&middot; <?= h($ride['car_name']) ?><?php endif; ?>
            &middot; <?= $ride['category_seats'] ?>-Seater
            &middot; <span class="badge <?= $ride['ac_type'] === 'AC' ? 'badge-ac' : 'badge-nonac' ?>">
                <?= $ride['ac_type'] === 'AC' ? 'AC' : 'Non-AC' ?>
            </span>
            &middot; <?= $ride['seats_left'] ?> seats left
        </div>
        <div class="ride-price">&#8377;<?= number_format($ride['price_per_seat'], 2) ?> / seat</div>
        <div class="ride-driver">Driver: <?= h($ride['driver_name'] ?: 'GoByCab user') ?></div>
    </a>
<?php endforeach; ?>
</div>

<?php else: ?>

<section class="feature-grid">
    <div class="feature-tile">
        <div class="feature-icon">🧭</div>
        <h3>Travel Everywhere</h3>
        <p>From daily office commutes to weekend getaways, find a seat on tourist-permit routes across Maharashtra and beyond.</p>
    </div>
    <div class="feature-tile">
        <div class="feature-icon">💰</div>
        <h3>Prices Like Nowhere</h3>
        <p>Seats are priced to split the actual trip cost — no surge pricing, no hidden booking fee for passengers.</p>
    </div>
    <div class="feature-tile">
        <div class="feature-icon">🛡️</div>
        <h3>Ride With Confidence</h3>
        <p>Every vehicle and driver on GoByCab is verified against RC, permit and licence documents before they can post a ride.</p>
    </div>
</section>

<section class="routes-strip">
    <h2>Top Carpool Routes</h2>
    <div class="route-chips">
        <?php foreach ($popularRoutes as $r): ?>
            <a class="route-chip" href="/public/index.php?from_city=<?= urlencode($r['from_city']) ?>&amp;to_city=<?= urlencode($r['to_city']) ?>">
                <?= h($r['from_city']) ?> &rarr; <?= h($r['to_city']) ?>
            </a>
        <?php endforeach; ?>
        <a class="route-chip route-chip-more" href="/public/index.php">More carpool rides</a>
    </div>
</section>

<section class="content-split">
    <img src="https://images.unsplash.com/photo-1578955684589-23c16c8f80c9?auto=format&amp;fit=crop&amp;w=800&amp;q=80" alt="Checking ride alerts on a phone" loading="lazy">
    <div class="content-text">
        <h2>Never Miss a Ride!</h2>
        <p>Set your route once and GoByCab lets you know the moment a matching ride is posted, so you can grab a seat before it's gone.</p>
        <a class="btn-cta" href="/public/index.php">Find a Ride</a>
    </div>
</section>

<section class="content-split reverse">
    <img src="https://images.unsplash.com/photo-1616431505321-8adf35f76a58?auto=format&amp;fit=crop&amp;w=800&amp;q=80" alt="Verified operator sharing a ride with passengers" loading="lazy">
    <div class="content-text">
        <h2>Share Your Ride. Cut Your Costs.</h2>
        <p>Already driving a tourist-permit vehicle on that route? Post your trip, fill empty seats, and let your passengers share the fuel and toll cost with you.</p>
        <a class="btn-cta" href="/public/post_ride.php">Share Your Ride</a>
    </div>
</section>

<section class="testimonial">
    <p class="quote">&ldquo;Only on GoByCab did I find a verified tourist cab going exactly my route — affordable, comfortable, and I could see the driver's documents before booking.&rdquo;</p>
    <p class="quote-author">— Rahul, Pune <span class="muted">(sample review)</span></p>
</section>

<section class="stats-band">
    <h2>Why Riders and Operators Choose GoByCab</h2>
    <div class="stats-grid">
        <div><strong>100%</strong><span>Tourist-Permit Verified Vehicles</span></div>
        <div><strong>₹0</strong><span>Booking Fee for Passengers</span></div>
        <div><strong>✓</strong><span>Mutual-Approval Phone Reveal</span></div>
        <div><strong>24x7</strong><span>Book or Post a Ride, Anytime</span></div>
    </div>
</section>

<section class="faq-section">
    <h2>Carpool Help Centre</h2>
    <details><summary>How do I book a seat on GoByCab?</summary><p>Search your route, pick a ride that matches your date, and book your seat(s) directly — no sign-up fee, no booking charge.</p></details>
    <details><summary>How do I post a ride as an operator?</summary><p>Add your tourist-permit vehicle with its RC, permit and licence documents. Once our team verifies it, you can post rides and fill your empty seats.</p></details>
    <details><summary>How do I cancel my booking?</summary><p>Open "My Rides" and cancel from there. Please cancel early so the operator and other passengers aren't affected.</p></details>
    <details><summary>What are the benefits of carpooling with GoByCab?</summary><p>Lower per-head travel cost, verified tourist-permit vehicles only, and a direct chat with phone-number sharing once both sides approve.</p></details>
    <details><summary>How much does a seat cost?</summary><p>Each operator sets a per-seat price that reflects the shared trip cost — you only pay for the seat(s) you book.</p></details>
    <details><summary>How do I start carpooling?</summary><p>Log in with your mobile number, then search a ride as a passenger or add your vehicle to start posting rides as an operator.</p></details>
</section>

<section class="app-download">
    <div>
        <h2>Take GoByCab With You</h2>
        <p>Search, book and chat on the go with the GoByCab Android app.</p>
        <a class="btn-cta" href="https://github.com/dongreprafull/gobycab/releases/download/latest-apk/app-debug.apk">Download Android App (Beta)</a>
    </div>
</section>

<?php endif; ?>

<?php include __DIR__ . '/_footer.php'; ?>
</body>
</html>
