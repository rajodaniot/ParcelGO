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
        "SELECT p.tracking_no, p.arrival_date, p.status,
                COALESCE(pay.amount, 1.00) AS service_fee
         FROM parcel p
         LEFT JOIN payment pay ON pay.parcel_no = p.parcel_no
         WHERE UPPER(p.tracking_no) = ? AND p.user_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, 'si', $trackingNo, $userId);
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
            <section class="result-card">
                <?php if ($parcel): ?>
                    <h1 class="result-title">Parcel found!</h1>
                    <div class="table-wrap">
                        <?php if ($lookupError !== ''): ?>
    <h1 class="result-title">Search unavailable</h1>
    <p><?= htmlspecialchars($lookupError, ENT_QUOTES, 'UTF-8') ?></p>
<?php elseif ($parcel): ?>
    <h1 class="result-title">Parcel found!</h1>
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
                    <td><?= number_format((float)$parcel['service_fee'], 2) ?></td>
                </tr>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <h1 class="result-title">Parcel not found</h1>
    <p><?= htmlspecialchars($trackingNo, ENT_QUOTES, 'UTF-8') ?> is not registered for your account.</p>
<?php endif; ?>
                    </div>
                <?php else: ?>
                    <h1 class="result-title">Parcel not found</h1>
                    <p><?= htmlspecialchars($trackingNo) ?> is not registered yet. Check the number and try again.</p>
                <?php endif; ?>
                <p style="margin-top: 20px;"><a href="tracking.php">Track another parcel</a></p>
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