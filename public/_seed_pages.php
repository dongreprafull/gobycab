<?php
// One-off script to seed content_pages with initial legal/info content.
// Protected by a secret token so it can't be run by randoms hitting the URL.
// Delete this file after running it once.

require_once __DIR__ . '/../includes/functions.php';

$token = $_GET['token'] ?? '';
if ($token !== 'gbc_seed_2026_once') {
    http_response_code(403);
    echo 'forbidden';
    exit;
}

$pages = [
    'about' => <<<'HTML'
<p>GoByCab is a carpooling platform that connects travellers with verified tourist-permit vehicle owners, so empty seats on a planned trip can be shared instead of wasted.</p>
<p>Unlike app-based taxi services, GoByCab is not a cab company and does not own or operate any vehicles. We are a platform where tourist-permit vehicle owners who are already travelling a particular route can offer their spare seats, and travellers heading the same way can book them.</p>
<h2>Why tourist-permit vehicles only?</h2>
<p>Every vehicle listed on GoByCab must hold a valid tourist permit, along with a verified RC, driving licence and vehicle photo, reviewed by our team before the owner can post a single ride. We do not allow private (non-commercial) vehicles to post rides, which keeps every trip on the platform within a properly licensed, insured commercial category.</p>
<h2>How it works</h2>
<ul>
<li>Vehicle owners get their documents verified once, then can post upcoming trips with available seats.</li>
<li>Travellers search by route and date, and book a seat directly.</li>
<li>Both sides can rate each other after the trip, building trust over time.</li>
</ul>
<p>GoByCab is built and operated by My Brandshop LLP.</p>
HTML,

    'safety' => <<<'HTML'
<p>Safety is the foundation GoByCab is built on. Here is what we do, and what we expect from everyone using the platform.</p>
<h2>Vehicle and document verification</h2>
<ul>
<li>Every vehicle owner must submit their tourist permit certificate, RC, driving licence and a vehicle photo.</li>
<li>Our team manually reviews these documents before a vehicle is approved to post rides. A vehicle stays blocked from posting until it is approved.</li>
<li>Only tourist-permit (commercial) vehicles are accepted — private vehicles cannot list rides on GoByCab.</li>
</ul>
<h2>Ratings and reviews</h2>
<p>After every completed trip, both the traveller and the vehicle owner can rate and review each other. Consistently poor ratings are reviewed by our team and can lead to an account being suspended.</p>
<h2>In-app chat before sharing contact details</h2>
<p>Travellers and vehicle owners can message each other in-app to confirm trip details. Phone numbers are only shared when a user chooses to request or respond with their number — we don't expose it automatically to everyone.</p>
<h2>Cancellation limits</h2>
<p>To discourage last-minute no-shows and fake bookings, an account that cancels twice in the same calendar day is temporarily blocked from posting or booking again until the next day.</p>
<h2>Reporting a problem</h2>
<p>If something feels wrong before, during or after a trip, use the "Report" option from the ride or booking screen, or contact our support team. We take every report seriously and review it manually.</p>
<h2>Travelling safely</h2>
<ul>
<li>Check the vehicle number, driver name and rating before confirming a booking.</li>
<li>Share your trip details with a friend or family member.</li>
<li>Always verify the vehicle number plate matches what's shown in the app before boarding.</li>
</ul>
HTML,

    'cancellation' => <<<'HTML'
<p>We understand plans change, but frequent last-minute cancellations affect other travellers and vehicle owners relying on a confirmed seat. These rules keep the platform fair for everyone.</p>
<h2>Cancelling a booking (traveller)</h2>
<p>You can cancel a booking from the "My Bookings" section at any time before the trip. Please cancel as early as possible so the seat can be offered to someone else.</p>
<h2>Cancelling a ride (vehicle owner)</h2>
<p>If you posted a ride and can no longer make the trip, cancel it as early as possible so travellers who booked a seat can make other arrangements.</p>
<h2>Daily cancellation limit</h2>
<p>If an account (traveller or vehicle owner) cancels <strong>twice within the same calendar day</strong>, that account is temporarily blocked from posting new rides or making new bookings for the rest of that day. The block lifts automatically at the start of the next day.</p>
<h2>Repeated cancellations</h2>
<p>An account with a pattern of frequent cancellations may be reviewed by our support team and, in serious or repeated cases, suspended.</p>
<h2>Refunds</h2>
<p>GoByCab does not process any seat payment online at this time — fare is settled directly between the traveller and the vehicle owner. As this changes, this policy will be updated to reflect how cancellations affect any amount already paid through the platform.</p>
HTML,

    'terms' => <<<'HTML'
<p>These Terms & Conditions govern your use of the GoByCab website and mobile app ("GoByCab", "we", "us"), operated by My Brandshop LLP. By creating an account or using GoByCab, you agree to these terms.</p>
<h2>1. What GoByCab is</h2>
<p>GoByCab is a carpooling platform connecting travellers with owners of verified tourist-permit vehicles who have spare seats on a planned trip. GoByCab does not own, operate, or provide any vehicle, and is not a party to the transportation agreement between a traveller and a vehicle owner.</p>
<h2>2. Eligibility to post rides</h2>
<p>Only vehicles holding a valid tourist permit may be listed on GoByCab. A vehicle owner must submit their permit, RC, driving licence and a vehicle photo for review, and may only post rides once their vehicle is approved by our team. We may reject or remove any vehicle or ride at our discretion.</p>
<h2>3. Account responsibilities</h2>
<ul>
<li>You must provide accurate information when creating your account and when posting or booking a ride.</li>
<li>You are responsible for all activity under your account and for keeping your login secure.</li>
<li>You must not use GoByCab for any unlawful purpose, to harass other users, or to post false or misleading ride information.</li>
</ul>
<h2>4. Bookings, cancellations and fares</h2>
<p>Fares and any applicable charges are shown at the time of booking and are settled directly between the traveller and the vehicle owner unless stated otherwise. Our <a href="/public/page.php?slug=cancellation">Cancellation Policy</a> applies to all bookings and ride postings.</p>
<h2>5. Conduct and reviews</h2>
<p>Travellers and vehicle owners may rate and review each other after a trip. Reviews must be honest and must not contain abusive, defamatory or false content. We may remove reviews or suspend accounts that violate this.</p>
<h2>6. Limitation of liability</h2>
<p>GoByCab is a platform connecting independent travellers and vehicle owners. To the maximum extent permitted by law, GoByCab and My Brandshop LLP are not liable for any loss, injury, delay or dispute arising from a trip arranged through the platform. Users are responsible for their own safety and conduct during a trip.</p>
<h2>7. Suspension and termination</h2>
<p>We may suspend or terminate any account that violates these terms, repeatedly cancels bookings, submits fraudulent documents, or otherwise misuses the platform.</p>
<h2>8. Changes to these terms</h2>
<p>We may update these terms from time to time. Continued use of GoByCab after an update means you accept the revised terms.</p>
<h2>9. Contact</h2>
<p>For any questions about these terms, please contact us through the support option in the app.</p>
HTML,

    'privacy' => <<<'HTML'
<p>This Privacy Policy explains what information GoByCab (operated by My Brandshop LLP) collects when you use our website and mobile app, and how we use it.</p>
<h2>Information we collect</h2>
<ul>
<li><strong>Account details:</strong> name, mobile number, and optionally email, collected when you sign up and verified via OTP.</li>
<li><strong>Profile photo:</strong> if you choose to add one.</li>
<li><strong>Vehicle and document details (vehicle owners only):</strong> vehicle number, tourist permit certificate, RC, driving licence and a vehicle photo, used solely to verify eligibility to post rides.</li>
<li><strong>Ride and booking information:</strong> routes, dates, seats booked or offered, and related trip details.</li>
<li><strong>Location:</strong> used to help you search for and match nearby rides.</li>
<li><strong>In-app messages:</strong> chat messages exchanged between a traveller and a vehicle owner to coordinate a trip.</li>
<li><strong>Ratings and reviews</strong> you give or receive after a trip.</li>
</ul>
<h2>How we use this information</h2>
<ul>
<li>To create and manage your account, and verify vehicle owners before they can post rides.</li>
<li>To match travellers with relevant rides and process bookings.</li>
<li>To enable in-app chat between a traveller and a vehicle owner.</li>
<li>To maintain safety — reviewing reports, ratings, and cancellation patterns.</li>
<li>To send OTPs and important notifications about your bookings or rides.</li>
</ul>
<h2>What we don't do</h2>
<ul>
<li>We do not sell your personal information to third parties.</li>
<li>We do not share your phone number with other users automatically — it is shared only when you or the other party choose to request/share it within a trip chat.</li>
</ul>
<h2>Data retention</h2>
<p>We retain your account, vehicle verification and trip data for as long as your account is active, and as needed to resolve disputes, enforce our terms, or comply with legal obligations.</p>
<h2>Your choices</h2>
<p>You can update your profile information from within the app. To request deletion of your account and associated data, contact us through the support option in the app.</p>
<h2>Children's privacy</h2>
<p>GoByCab is not intended for use by children, and we do not knowingly collect information from children.</p>
<h2>Changes to this policy</h2>
<p>We may update this Privacy Policy from time to time. Continued use of GoByCab after an update means you accept the revised policy.</p>
<h2>Contact</h2>
<p>For any privacy-related questions, please contact us through the support option in the app, or reach My Brandshop LLP directly.</p>
HTML,
];

$stmt = $pdo->prepare('UPDATE content_pages SET body = ? WHERE slug = ?');
$results = [];
foreach ($pages as $slug => $body) {
    $stmt->execute([$body, $slug]);
    $results[$slug] = $stmt->rowCount();
}

header('Content-Type: text/plain');
echo "Seed complete.\n";
foreach ($results as $slug => $count) {
    echo "$slug: $count row(s) updated\n";
}
