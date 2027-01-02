<?php
require_once __DIR__ . '/../app/config/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$input = $_GET['tracking_no'] ?? '';
$trackingQuery = is_string($input)
    ? strtoupper(preg_replace('/\s+/', '', trim($input)))
    : '';
$searched = array_key_exists('tracking_no', $_GET);
$parcel = null;
$lookupError = '';

if ($searched && $trackingQuery !== '') {
    $stmt = null;
    try {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT status FROM parcel WHERE UPPER(tracking_no) = ? LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 's', $trackingQuery);
        mysqli_stmt_execute($stmt);
        $parcel = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {
        if ($stmt instanceof mysqli_stmt) {
            mysqli_stmt_close($stmt);
        }
        error_log('Public parcel tracking lookup failed: ' . $e->getMessage());
        $lookupError = 'Unable to search for the parcel right now.';
    }
}

$resultState = '';
$resultTitle = '';
$resultMessage = '';
if ($searched) {
    if ($lookupError !== '') {
        $resultState = 'error';
        $resultTitle = 'Search unavailable';
        $resultMessage = $lookupError;
    } elseif ($trackingQuery === '' || $parcel === null) {
        $resultState = 'missing';
        $resultTitle = 'Parcel not registered yet';
        $resultMessage = $trackingQuery === ''
            ? 'Enter a tracking number and try again.'
            : 'No parcel was found for that tracking number.';
    } elseif (strcasecmp(trim((string)$parcel['status']), 'Collected') === 0) {
        $resultState = 'collected';
        $resultTitle = 'Parcel already collected';
        $resultMessage = 'This parcel has already been collected.';
    } else {
        $resultState = 'ready';
        $resultTitle = 'Parcel found!';
        $resultMessage = 'This parcel is ready for pickup.';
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
                <li><a href="index.php">Track</a></li>
                <li><a href="#">History</a></li>
                <li><a href="#">About</a></li>
            </ul>
        </nav>
    </header>

    <main class="hero-section">
        <div class="top-right-auth">
            <a href="signin.html" class="sign-in-top">Sign In</a>
        </div>

        <section id="track-section" class="hero-content<?= $searched ? ' hero-content--search-result' : '' ?>">
            <h1 class="hero-title">TRACK YOUR PARCEL NOW!</h1>

            <form action="index.php" method="GET" class="search-bar">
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
                <section
                    class="tracking-result-card tracking-result-card--<?= htmlspecialchars($resultState, ENT_QUOTES, 'UTF-8') ?>"
                    aria-live="polite">
                    <div class="tracking-result-icon" aria-hidden="true">
                        <?php if ($resultState === 'ready' || $resultState === 'collected'): ?>
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="m5 12.5 4.5 4.5L19 7" />
                            </svg>
                        <?php else: ?>
                            <svg viewBox="0 0 24 24" fill="none">
                                <circle cx="11" cy="11" r="7" />
                                <path d="m16 16 4 4M11 8v4m0 3h.01" />
                            </svg>
                        <?php endif; ?>
                    </div>
                    <p class="tracking-result-eyebrow">TRACKING RESULT</p>
                    <h2 class="tracking-result-title"><?= htmlspecialchars($resultTitle, ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="tracking-result-message"><?= htmlspecialchars($resultMessage, ENT_QUOTES, 'UTF-8') ?></p>
                    <a class="tracking-result-action" href="index.php">
                        <span>Track another parcel</span>
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M4 10h12m-5-5 5 5-5 5" />
                        </svg>
                    </a>
                </section>
            <?php endif; ?>

            <p class="reminder-text">Reminder your parcel will appear once it is registered into the system.</p>

            <a href="signin.php" class="cta-signin-box">
                <span class="cta-text">Sign in into your account</span>
                <span class="cta-arrow">&rarr;</span>
            </a>
        </section>
    </main>

    <button type="button" class="chatbot-btn" title="Help">&#127911;</button>
    <?php
    include "../views/user/footer.php";?>
</body>

</html>