<?php
// Shared footer. Assumes functions.php (and $pdo) already loaded by the including page.
$footerRoutes = $pdo->query("SELECT from_city, to_city FROM routes WHERE active = 1 ORDER BY id LIMIT 6")->fetchAll();
if (!$footerRoutes) {
    $footerRoutes = [
        ['from_city' => 'Pune', 'to_city' => 'Mumbai'],
        ['from_city' => 'Nashik', 'to_city' => 'Pune'],
        ['from_city' => 'Aurangabad', 'to_city' => 'Pune'],
        ['from_city' => 'Nagpur', 'to_city' => 'Mumbai'],
    ];
}
$footerCities = $pdo->query("SELECT name FROM cities WHERE active = 1 ORDER BY name LIMIT 8")->fetchAll(PDO::FETCH_COLUMN);
if (!$footerCities) {
    $footerCities = ['Pune', 'Mumbai', 'Nashik', 'Aurangabad', 'Nagpur', 'Kolhapur'];
}
?>
<footer class="site-footer">
    <div class="footer-grid">
        <div>
            <h4>Travel With Carpool</h4>
            <ul>
                <?php foreach ($footerRoutes as $r): ?>
                    <li><a href="/public/index.php?from_city=<?= urlencode($r['from_city']) ?>&amp;to_city=<?= urlencode($r['to_city']) ?>"><?= h($r['from_city']) ?> &rarr; <?= h($r['to_city']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h4>Popular Destinations</h4>
            <ul>
                <?php foreach ($footerCities as $c): ?>
                    <li><a href="/public/index.php?to_city=<?= urlencode($c) ?>"><?= h($c) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h4>Find Out More</h4>
            <ul>
                <li><a href="/public/page.php?slug=about">Who We Are</a></li>
                <li><a href="/public/page.php?slug=safety">Safety Information</a></li>
                <li><a href="/public/page.php?slug=cancellation">Cancellation Policy</a></li>
                <li><a href="/public/page.php?slug=terms">Terms &amp; Conditions</a></li>
                <li><a href="/public/page.php?slug=privacy">Privacy Policy</a></li>
                <li><a href="/public/page.php?slug=data-deletion">Data Deletion</a></li>
                <li><a href="/public/report.php">Report a Vehicle</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <span>GoByCab, <?= date('Y') ?> &copy; &mdash; Tourist-permit carpooling, verified.</span>
    </div>
</footer>
