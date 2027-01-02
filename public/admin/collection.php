<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../app/config/db.php';
mysqli_set_charset($conn, 'utf8mb4');

$csrfToken = (string) ($_SESSION['collection_csrf_token'] ?? '');
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['collection_csrf_token'] = $csrfToken;
}
$isAdmin = (string) ($_SESSION['user']['role'] ?? '') === 'admin';

$searched = array_key_exists('q', $_GET);
$query = trim((string) ($_GET['q'] ?? ''));
$matches = [];
$errorMsg = '';
$noticeMsg = (string) ($_SESSION['collection_notice'] ?? '');
unset($_SESSION['collection_notice']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!$isAdmin) {
        header('Location: ../signin.php');
        exit;
    }

    $query = trim((string) ($_POST['q'] ?? ''));
    $searched = true;
    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    $postedParcelNo = $_POST['parcel_no'] ?? '';
    $parcelNo = filter_var(
        is_scalar($postedParcelNo) ? (string) $postedParcelNo : '',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!hash_equals($csrfToken, $postedToken)) {
        $errorMsg = 'Your request could not be verified. Please search again.';
    } elseif ($parcelNo === false) {
        $errorMsg = 'The selected parcel is invalid.';
    } else {
        try {
            $updateStmt = $conn->prepare(
                "UPDATE parcel SET status = 'COLLECTED' WHERE parcel_no = ?"
            );
            $updateStmt->bind_param('i', $parcelNo);
            $updateStmt->execute();
            $wasUpdated = $updateStmt->affected_rows > 0;
            $updateStmt->close();

            if ($wasUpdated) {
                $_SESSION['collection_notice'] = 'Parcel marked as collected.';
            } else {
                $statusStmt = $conn->prepare('SELECT status FROM parcel WHERE parcel_no = ?');
                $statusStmt->bind_param('i', $parcelNo);
                $statusStmt->execute();
                $parcelStatus = $statusStmt->get_result()->fetch_assoc();
                $statusStmt->close();

                if ($parcelStatus && strtoupper((string) $parcelStatus['status']) === 'COLLECTED') {
                    $_SESSION['collection_notice'] = 'This parcel is already marked as collected.';
                } else {
                    $errorMsg = 'Parcel not found. Please search again.';
                }
            }

            if ($errorMsg === '') {
                header('Location: collection.php?q=' . rawurlencode($query));
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            error_log('Parcel collection status update failed: ' . $e->getMessage());
            $errorMsg = 'Unable to update the parcel status right now.';
        }
    }
}

if ($searched && $query !== '') {
    try {
        $searchTerm = '%' . $query . '%';
        $stmt = $conn->prepare(
            "SELECT
                p.parcel_no AS item_id,
                CONCAT('PKG-', LPAD(p.parcel_no, 6, '0')) AS package_no,
                CONCAT('P', 'PKG-', LPAD(p.parcel_no, 6, '0')) AS display_code,
                p.tracking_no,
                p.recipient_name,
                p.status
            FROM parcel p
            WHERE CONCAT('PKG-', LPAD(p.parcel_no, 6, '0')) LIKE ?
                OR CONCAT('P', 'PKG-', LPAD(p.parcel_no, 6, '0')) LIKE ?
                OR p.tracking_no LIKE ?
                OR p.recipient_name LIKE ?
            ORDER BY p.parcel_no DESC"
        );
        $stmt->bind_param('ssss', $searchTerm, $searchTerm, $searchTerm, $searchTerm);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $matches[] = $row;
        }
        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        error_log('Parcel collection search failed: ' . $e->getMessage());
        $errorMsg = 'Unable to search parcel records right now.';
    }
}

$pageTitle   = 'ParcelGO - Parcel Collection';
$activePage  = 'collection';
$homeHref    = '../index.html';
$assetPrefix = '../../';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">

</head>

<body>

    <?php require __DIR__ . '/../../views/admin/header.php'; ?>

    <main class="parcel-page-bg">
        <div class="collection-page-shell">
            <h1 class="parcel-page-title collection-title">PARCEL COLLECTION</h1>

            <section class="collection-card" aria-label="Find parcel">
                <h2 class="collection-heading">FIND PARCEL</h2>

                <form id="findParcelForm" method="GET" action="collection.php" class="collection-search-box">
                    <span class="collection-search-icon" aria-hidden="true">&#128269;</span>
                    <input
                        type="search"
                        id="collectionSearchInput"
                        name="q"
                        value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"
                        class="collection-search-input"
                        placeholder="Enter Tracking No. / Parcel No."
                        aria-label="Enter Tracking No. or Parcel No.">
                    <button type="submit" class="collection-search-btn">Search</button>
                </form>

                <?php if ($noticeMsg !== ''): ?>
                    <p class="details-notice is-success"><?= htmlspecialchars($noticeMsg, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <div id="searchResultsSection" class="search-results-wrap" <?= $searched ? '' : 'hidden' ?>>
                    <p class="search-results-label">Search Results</p>
                    <div id="searchResultsList" class="search-results-list">
                        <?php if ($errorMsg !== ''): ?>
                            <p class="search-empty-msg"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php elseif ($searched && $query === ''): ?>
                            <p class="search-empty-msg">Please enter a Tracking No. or Parcel No. to search.</p>
                        <?php elseif ($searched && empty($matches)): ?>
                            <p class="search-empty-msg">No matching parcel found.</p>
                        <?php elseif ($searched): ?>
                            <?php foreach ($matches as $m): ?>
                                <?php $isCollected = strtoupper((string)($m['status'] ?? '')) === 'COLLECTED'; ?>
                                <div class="search-result-row">
                                    <div class="result-main-group">
                                        <a href="details.php?id=<?= urlencode((string)$m['item_id']) ?>" class="result-parcel-no">
                                            <?= htmlspecialchars((string)$m['display_code'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <span class="result-tracking-no"><?= htmlspecialchars((string)($m['tracking_no'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <?php if ($isCollected): ?>
                                        <span class="status-pill is-collected">COLLECTED</span>
                                    <?php elseif ($isAdmin): ?>
                                        <form method="POST" action="collection.php" class="collection-status-form">
                                            <input type="hidden" name="parcel_no" value="<?= (int) $m['item_id'] ?>">
                                            <input type="hidden" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="collection-search-btn">Collected</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="status-pill is-pending">NOT COLLECTED</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <button type="button" class="chatbot-btn" title="Help" aria-label="Help">
        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 18v-6a9 9 0 0 1 18 0v6"></path>
            <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path>
            <path d="M21 19a4 4 0 0 1-4 4h-4"></path>
            <circle cx="12" cy="23" r="0.8" fill="#ffffff"></circle>
        </svg>
    </button>

    <?php require __DIR__ . '/../../views/admin/footer.php'; ?>

    <script src="../../assets/js/collection.js" defer></script>
</body>

</html>