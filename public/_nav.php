<?php
// Shared nav bar. Assumes functions.php already loaded by the including page.
$user = currentUser();
?>
<nav class="nav">
    <a href="/public/index.php" class="brand">🚕 GoByCab</a>

    <div class="nav-links">
        <a href="/public/index.php">Find a Ride</a>
        <a href="/public/post_ride.php">Post a Ride</a>
        <a href="/public/my_bookings.php">My Rides</a>
        <?php if ($user): ?>
            <a href="/public/my_bookings.php" id="navChatLink">Messages <span id="navChatBadge" class="chat-badge" style="display:none"></span></a>
        <?php endif; ?>
        <a href="/public/report.php">Report a Vehicle</a>
        <?php if ($user): ?><a href="/public/profile.php">My Profile</a><?php endif; ?>
        <?php if ($user && !empty($user['is_admin'])): ?>
            <a href="/admin/index.php" class="nav-admin">Admin Panel</a>
        <?php endif; ?>
    </div>

    <div class="nav-auth">
        <?php if ($user): ?>
            <a href="/public/profile.php" class="nav-user">Hi, <?= h($user['name'] ?: ($user['mobile'] ?: ($user['email'] ?: 'there'))) ?></a>
            <a href="/public/logout.php" class="nav-btn nav-btn-ghost">Logout</a>
        <?php else: ?>
            <a href="/public/login.php" class="nav-btn nav-btn-login">
                <span class="nav-btn-icon">👤</span> Login
            </a>
        <?php endif; ?>
    </div>
</nav>
<?php if ($user): ?>
<style>
.chat-badge {
    display: inline-block;
    background: #e63946;
    color: #fff;
    border-radius: 999px;
    font-size: 11px;
    line-height: 1;
    padding: 3px 6px;
    margin-left: 4px;
    font-weight: bold;
}
</style>
<script>
(function () {
    var badge = document.getElementById('navChatBadge');
    if (!badge) return;
    var lastCount = null;

    function playPing() {
        try {
            var ctx = new (window.AudioContext || window.webkitAudioContext)();
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = 1046;
            gain.gain.setValueAtTime(0.0001, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.22, ctx.currentTime + 0.01);
            gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.3);
            osc.connect(gain).connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.3);
        } catch (e) { /* ignore */ }
    }

    function poll() {
        fetch('/public/unread_poll.php')
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.ok) return;
                var count = data.count || 0;
                if (count > 0) {
                    badge.textContent = count > 99 ? '99+' : String(count);
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
                // Only ping on a rise after the baseline read, and never on a page
                // that's actively polling its own chat thread (chat.php handles that itself).
                if (lastCount !== null && count > lastCount && !/\/chat\.php/.test(location.pathname)) {
                    playPing();
                }
                lastCount = count;
            })
            .catch(function () { /* ignore transient network errors */ });
    }

    poll();
    setInterval(poll, 15000);
})();
</script>
<?php endif; ?>
