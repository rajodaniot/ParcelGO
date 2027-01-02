<?php
session_start();

if (empty($_SESSION['user_id'])) {
    $_SESSION['flash_error'] = 'Please sign in first to access the system.';
    header('Location: ../signin.php');
    exit;
}

require_once __DIR__ . '/../../app/config/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$input = $_GET['tracking_no'] ?? '';
$trackingNo = is_string($input)
    ? strtoupper(preg_replace('/\s+/', '', trim($input)))
    : '';

$parcel = null;
$lookupError = '';

if ($trackingNo === '') {
    header('Location: tracking.php');
    exit;
}

$stmt = null;

try {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT p.status
         FROM parcel p
         WHERE UPPER(p.tracking_no) = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, 's', $trackingNo);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $parcel = mysqli_fetch_assoc($result) ?: null;
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    if ($stmt instanceof mysqli_stmt) {
        mysqli_stmt_close($stmt);
    }

    error_log('Parcel tracking lookup failed: ' . $e->getMessage());
    $lookupError = 'Unable to search for the parcel right now.';
}

if ($lookupError !== '') {
    $resultState = 'error';
    $resultTitle = 'Search unavailable';
    $resultMessage = $lookupError;
} elseif ($parcel !== null) {
    if (strcasecmp(trim((string)$parcel['status']), 'Collected') === 0) {
        $resultState = 'collected';
        $resultTitle = 'Parcel collected';
        $resultMessage = 'This parcel has already been collected.';
    } else {
        $resultState = 'ready';
        $resultTitle = 'Parcel found!';
        $resultMessage = 'This parcel is ready for pickup.';
    }
} else {
    $resultState = 'missing';
    $resultTitle = 'Parcel not found';
    $resultMessage = 'Check the tracking number and try again.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParcelGO - Tracking Result</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php require __DIR__ . '/../../views/user/header.php'; ?>

    <main class="hero-section">
        <div class="top-right-auth">
            <a href="profile.html" class="profile-icon-btn" aria-label="User Profile">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="8" r="4"></circle>
                    <path d="M4.5 20a7.5 7.5 0 0 1 15 0"></path>
                </svg>
            </a>
        </div>
        <div class="hero-content">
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
                <h1 class="tracking-result-title"><?= htmlspecialchars($resultTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="tracking-result-message"><?= htmlspecialchars($resultMessage, ENT_QUOTES, 'UTF-8') ?></p>
                <a class="tracking-result-action" href="tracking.php">
                    <span>Track another parcel</span>
                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M4 10h12m-5-5 5 5-5 5" />
                    </svg>
                </a>
            </section>
        </div>
        <div id="chat-bubble" class="chat-bubble" hidden>
            <strong>Parcel Support</strong>
            <p>Hi! Need help finding your parcel? Paste your tracking number above to see parcel information.</p>
        </div>
        <button type="button" id="chat-btn" class="chatbot-btn" aria-label="Parcel Support"
                aria-controls="chat-bubble" aria-expanded="false">&#127911;</button>
    </main>

    <?php require __DIR__ . '/../../views/user/footer.php'; ?>
</body>
</html>