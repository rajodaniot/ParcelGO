<?php
session_start();

if (empty($_SESSION['user_id'])) {
    $_SESSION['flash_error'] = 'Please sign in first to access the system.';
    header('Location: ../signin.php');
    exit;
}

require_once __DIR__ . '/../../app/config/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$userId = (int)$_SESSION['user_id'];
$input = $_GET['tracking_no'] ?? '';
$trackingNo = is_string($input) ? trim($input) : '';
$parcel = null;
$lookupError = '';

if ($trackingNo !== '') {
    $stmt = null;

    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT p.tracking_no, p.arrival_date, p.status,
                    COALESCE(pay.amount, 1.00) AS amount
             FROM parcel p
             LEFT JOIN payment pay ON pay.parcel_no = p.parcel_no
             WHERE p.tracking_no = ? AND p.user_id = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, 'si', $trackingNo, $userId);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $parcel = mysqli_fetch_assoc($result) ?: null;
        mysqli_stmt_close($stmt);

        if ($parcel === null) {
            $lookupError = 'No parcel found under that tracking number.';
        }
    } catch (mysqli_sql_exception $e) {
        if ($stmt instanceof mysqli_stmt) {
            mysqli_stmt_close($stmt);
        }

        error_log('Parcel tracking lookup failed: ' . $e->getMessage());
        $lookupError = 'Unable to search for the parcel right now.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php require __DIR__ . '/../../views/user/header.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParcelGO - Track Parcel</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>
    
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
            <h1 class="hero-title">TRACK YOUR PARCEL NOW!</h1>

            <form action="tracklist.php" method="GET" class="search-bar">
                <span class="search-icon" aria-hidden="true">&#128269;</span>
                <input type="text" name="tracking_no" class="search-input"
                    placeholder="Paste tracking number here...." required>
                <span class="search-divider" aria-hidden="true"></span>
                <button type="submit" class="search-btn">Search</button>
            </form>
            <p class="reminder-text">Reminder your parcel will appear once it is registered into the system.</p>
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