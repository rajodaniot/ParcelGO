<?php
session_start();
require_once __DIR__ . '/../../app/config/db.php';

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

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Parcel | ParcelGO</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <?php 
    $activePage = 'home';   
    require __DIR__ . '/../../views/user/header.php'; 
?>  

    <main class="hero-section">
        <div class="top-right-auth">
            <a href="profile.php" class="profile-icon-btn" aria-label="User Profile">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="8" r="4"></circle>
                    <path d="M4.5 20a7.5 7.5 0 0 1 15 0"></path>
                </svg>
            </a>
        </div>

        <section id="track-section" class="hero-content">
            <h1 class="hero-title">TRACK YOUR PARCEL NOW!</h1>

        <form action="tracklist.php" method="GET" class="search-bar">
                <span class="search-icon" aria-hidden="true">&#128269;</span>
            <input
                type="text"
                name="tracking_no"
                class="search-input"
                value="<?= htmlspecialchars($trackingNo, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Paste tracking number here...."
                required
            >
            <button type="submit" class="search-btn">Search</button>
        </form>
            <?php if ($lookupError !== ''): ?>
    <p class="reminder-text"><?= htmlspecialchars($lookupError, ENT_QUOTES, 'UTF-8') ?></p>
<?php elseif ($parcel !== null): ?>
    <div class="result-card">
        <h2 class="result-title">Parcel found</h2>
        <div class="table-wrap">
            <table class="result-table">
                <thead>
                    <tr>
                        <th>Tracking Number</th>
                        <th>Date Arrival</th>
                        <th>Status</th>
                        <th>Service Fee (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?= htmlspecialchars($parcel['tracking_no'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($parcel['arrival_date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($parcel['status'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((float)$parcel['amount'], 2) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

            <p class="reminder-text">Reminder your parcel will appear once it is registered into the system.</p>

            <div class="user-id-box-wrap">
                <div class="user-id-card">
                    <span class="user-id-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="5" width="18" height="14" rx="3" />
                            <circle cx="9" cy="11" r="2" />
                            <path d="M6.5 16a3 3 0 0 1 5 0M14 10h4m-4 4h4" />
                        </svg>
                    </span>
                    <span class="user-id-copy">
                        <span class="user-id-caption">Your user ID</span>
                        <span class="user-id-instruction">Show it at the counter</span>
                    </span>
                    <output class="user-id-value" aria-label="User ID">
                        <?= htmlspecialchars((string)($userId ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?>
                    </output>
                </div>
            </div>
            <div id="result-card" class="result-card" aria-live="polite" hidden>
                <h2 id="result-title" class="result-title"></h2>
                <p id="result-message"></p>
                <div id="result-table" class="table-wrap">
                    <table class="result-table">
                        <thead>
                            <tr><th>Tracking Number</th><th>Date Arrival</th><th>Service Fee (RM)</th></tr>
                        </thead>
                        <tbody>
                          <tr><td id="out-number"></td><td id="out-date"></td><td id="out-fee"></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <div id="chat-bubble" class="chat-bubble" hidden>
            <strong>Parcel Support</strong>
            <p>Hi! Need help finding your parcel? Paste your tracking number above to see parcel information.</p>
        </div>
        <button type="button" id="chat-btn" class="chatbot-btn" aria-label="Parcel Support"
                aria-controls="chat-bubble" aria-expanded="false">&#127911;</button>
    </main>

    <script src="tracking.js"></script>
    <?php require __DIR__ . '/../../views/user/footer.php'; ?>
</body>
</html>