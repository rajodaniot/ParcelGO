<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../app/config/db.php';
$errorMsg = '';
$successMsg = '';

if (!empty($_SESSION['flash_success'])) {
    $successMsg = (string)$_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    try {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT user_id, username, password, fullname, role
             FROM `user`
             WHERE username = ?
             LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $matchedUser = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
        mysqli_stmt_close($stmt);

        if ($matchedUser && password_verify($password, (string)$matchedUser['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$matchedUser['user_id'];
            $_SESSION['user'] = (string)$matchedUser['username'];
            $_SESSION['role'] = (string)$matchedUser['role'];
            $_SESSION['fullname'] = (string)$matchedUser['fullname'];

            if ($matchedUser['role'] === 'admin') {
                header('Location: admin/list.php');
            } else {
                header('Location: user/homepageUser.php');
            }
            exit;
        }

        $errorMsg = 'Invalid username or password.';
    } catch (mysqli_sql_exception $e) {
        error_log('Sign-in database query failed: ' . $e->getMessage());
        $errorMsg = 'Unable to sign in right now. Please try again later.';
    }
}

$copyrightYear = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParcelGO - Sign In</title>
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
        <section class="form-card signin-card">
            <h1 class="form-title">SIGN IN</h1>

            <?php if ($successMsg !== ''): ?>
                <p class="details-notice is-success"><?= htmlspecialchars($successMsg) ?></p>
            <?php endif; ?>

            <?php if ($errorMsg !== ''): ?>
                <p class="details-notice is-error"><?= htmlspecialchars($errorMsg) ?></p>
            <?php endif; ?>

            <form action="signin.php" method="POST">
                <div class="form-group">
                    <label for="username">&#128100; Username:</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">&#128273; Password:</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        required
                    >
                </div>

                <button type="submit" name="login" class="btn-submit">Sign In</button>
            </form>

            <a href="register.php" class="register-link">Don't have an account yet? Register Now!</a>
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
        </script>
    </footer>
</body>
</html>