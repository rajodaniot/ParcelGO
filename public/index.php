<?php
$storageFile = __DIR__ . '/../storage/parcels.json';
$parcels = [];

if (file_exists($storageFile)) {
    $decoded = json_decode((string)file_get_contents($storageFile), true);
    if (is_array($decoded)) {
        $parcels = $decoded;
    }
}

$trackingQuery = trim((string)($_GET['tracking_no'] ?? ''));
$searched = isset($_GET['tracking_no']);
$matches = [];

if ($searched && $trackingQuery !== '') {
    $q = mb_strtolower($trackingQuery);
    foreach ($parcels as $p) {
        $track = mb_strtolower((string)($p['tracking_no'] ?? ''));
        $pkg   = mb_strtolower((string)($p['package_no'] ?? ''));
        if (str_contains($track, $q) || str_contains($pkg, $q)) {
            $matches[] = $p;
        }
    }
}

$copyrightYear = date('Y');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParcelGO - Home</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <header class="navbar">
        <a href="index.php" class="postuah-logo" aria-label="POS TUAH Home">
            <img src="../assets/img/logo.png" alt="POS TUAH - ParcelGO" class="postuah-logo-img">
            <span class="brand-logo-text">
                <span class="brand-logo-name">PARCEL<span class="brand-logo-go">GO</span></span>
                <span class="brand-logo-tagline">CAMPUS PARCEL SYSTEM</span>
            </span>
        </a>
        <nav>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php#track-section">Track</a></li>
                <li><a href="#">History</a></li>
                <li><a href="#">About</a></li>
            </ul>
        </nav>
    </header>

    <main class="hero-section">
        <div class="top-right-auth">
            <a href="signin.html" class="sign-in-top">Sign In</a>
        </div>

        <section id="track-section" class="hero-content">
            <h1 class="hero-title">TRACK YOUR PARCEL NOW!</h1>

            <form action="index.php#track-section" method="GET" class="search-bar">
                <span class="search-icon">&#128269;</span>
                <input
                    type="text"
                    name="tracking_no"
                    value="<?= htmlspecialchars($trackingQuery) ?>"
                    class="search-input"
                    placeholder="Paste tracking number here...."
                    required>
                <button type="submit" class="search-btn">Search</button>
            </form>

            <?php if ($searched): ?>
                <div class="track-result-box">
                    <?php if (empty($matches)): ?>
                        <p class="reminder-text">No parcel found for "<?= htmlspecialchars($trackingQuery) ?>".</p>
                    <?php else: ?>
                        <?php foreach ($matches as $item): ?>
                            <?php $isCollected = strtoupper((string)($item['status'] ?? '')) === 'COLLECTED'; ?>
                            <div class="track-result-card">
                                <strong><?= htmlspecialchars((string)($item['tracking_no'] ?? '-')) ?></strong>
                                <span>Parcel No: <?= htmlspecialchars((string)($item['package_no'] ?? '-')) ?></span>
                                <span>Shelf: <?= htmlspecialchars((string)($item['shelf_no'] ?? '-')) ?> / Layer: <?= htmlspecialchars((string)($item['layer_no'] ?? '-')) ?></span>
                                <span class="status-pill <?= $isCollected ? 'is-collected' : 'is-pending' ?>">
                                    <?= $isCollected ? 'COLLECTED' : 'NOT COLLECTED' ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <p class="reminder-text">Reminder your parcel will appear once it is registered into the system.</p>

            <a href="signin.php" class="cta-signin-box">
                <span class="cta-text">Sign in into your account</span>
                <span class="cta-arrow">&rarr;</span>
            </a>
        </section>
    </main>

    <button type="button" class="chatbot-btn" title="Help">&#127911;</button>

    <footer class="footer">
        <img src="../assets/img/footer.jpg" alt="POS TUAH - ParcelGO" class="postuah-logo-img">

        <div class="footer-container">
            <div class="footer-brand">
                <a href="index.php" class="footer-logo">PARCELGO</a>
                <p class="footer-desc">
                    Smart Campus Parcel Tracking &amp; Management System. Track your deliveries easily and securely.
                </p>
                <p id="visits" class="footer-visits"></p>
            </div>

            <div class="map-container">
                <h4>&#128205; Our location: Pusat Persatuan Pelajar, UTeM</h4>
                <iframe
                    title="Map showing the location of Pusat Persatuan Pelajar, UTeM"
                    class="footer-map"
                    loading="lazy"
                    src="https://www.openstreetmap.org/export/embed?bbox=102.31719732284547%2C2.3090704759438596%2C102.32064664363863%2C2.3111367784498515&amp;layer=mapnik&amp;marker=2.3101050218366495%2C102.31892198324203">
                </iframe>
                <p class="map-address">
                    Universiti Teknikal Malaysia Melaka,<br>
                    Pusat Persatuan Pelajar UTeM ,<br>
                    Hang Tuah Jaya, 76100 Durian Tunggal, Melaka.
                </p>
                <a
                    target="_blank"
                    rel="noopener"
                    class="map-link"
                    href="https://www.openstreetmap.org/?mlat=2.310105&amp;mlon=102.318922#map=19/2.310104/102.318922">
                    View larger map &rarr;
                </a>
            </div>

            <div class="footer-contact">
                <h3>&#128338; Latest Operating Hours</h3>
                <ul class="footer-list">
                    <li>Monday – Friday: 9:00 AM – 9:00 PM</li>
                    <li>Saturday &amp; Sunday: 2:00 PM – 6:00 PM</li>
                    <li>Public Holidays / University Holidays: Closed</li>
                </ul>

                <h3 class="footer-subheading">&#128179; Service Charge</h3>
                <ul class="footer-list">
                    <li>Only RM1 per parcel (flat rate).</li>
                    <li>Cashless payment only (DuitNow / eWallet).</li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?= htmlspecialchars($copyrightYear) ?> ParcelGO. All rights reserved.</p>
        </div>

        <script>
            const visitsEl = document.getElementById("visits");
            if (visitsEl) {
                const count = (Number(localStorage.getItem("visitCount")) || 0) + 1;
                localStorage.setItem("visitCount", count);
                visitsEl.textContent = "You have opened this page " + count + " time(s) in this browser.";
            }

            const registerForm = document.getElementById("registerForm");
            if (registerForm) {
                registerForm.addEventListener("submit", function(e) {
                    e.preventDefault();
                    window.location.href = "signin.html";
                });
            }
        </script>
    </footer>
</body>

</html>