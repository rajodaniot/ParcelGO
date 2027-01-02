<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../app/config/db.php';
mysqli_set_charset($conn, 'utf8mb4');

$csrfToken = (string) ($_SESSION['list_csrf_token'] ?? '');
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['list_csrf_token'] = $csrfToken;
}
$isAdmin = (string) ($_SESSION['user']['role'] ?? '') === 'admin';

$query = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
$requestedSort = (string) ($_GET['sort'] ?? $_POST['sort'] ?? 'recent');
$sortBy = in_array($requestedSort, ['recent', 'parcel_no', 'rack_no'], true)
    ? $requestedSort
    : 'recent';
$parcels = [];
$totalParcelCount = 0;
$errorMsg = '';
$noticeMsg = (string) ($_SESSION['list_notice'] ?? '');
unset($_SESSION['list_notice']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!$isAdmin) {
        header('Location: ../signin.php');
        exit;
    }

    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    $postedParcelNo = $_POST['parcel_no'] ?? '';
    $parcelNo = filter_var(
        is_scalar($postedParcelNo) ? (string) $postedParcelNo : '',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!hash_equals($csrfToken, $postedToken)) {
        $errorMsg = 'Your request could not be verified. Please try again.';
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
                $_SESSION['list_notice'] = 'Parcel marked as collected.';
            } else {
                $statusStmt = $conn->prepare('SELECT status FROM parcel WHERE parcel_no = ?');
                $statusStmt->bind_param('i', $parcelNo);
                $statusStmt->execute();
                $parcelStatus = $statusStmt->get_result()->fetch_assoc();
                $statusStmt->close();

                if ($parcelStatus && strtoupper((string) $parcelStatus['status']) === 'COLLECTED') {
                    $_SESSION['list_notice'] = 'This parcel is already marked as collected.';
                } else {
                    $errorMsg = 'Parcel not found. Please try again.';
                }
            }

            if ($errorMsg === '') {
                header(
                    'Location: list.php?q=' . rawurlencode($query)
                    . '&sort=' . rawurlencode($sortBy)
                );
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            error_log('Parcel list status update failed: ' . $e->getMessage());
            $errorMsg = 'Unable to update the parcel status right now.';
        }
    }
}

try {
    $countResult = $conn->query('SELECT COUNT(*) AS total FROM parcel');
    $totalParcelCount = (int) $countResult->fetch_assoc()['total'];

    $whereSql = '';
    if ($query !== '') {
        $whereSql = "WHERE p.tracking_no LIKE ?
                     OR CONCAT('PKG-', LPAD(p.parcel_no, 6, '0')) LIKE ?
                     OR sl.rack_no LIKE ?
                     OR p.recipient_name LIKE ?";
    }

    if ($sortBy === 'parcel_no') {
        $orderSql = 'p.parcel_no ASC';
    } elseif ($sortBy === 'rack_no') {
        $orderSql = 'sl.rack_no ASC, sl.layer ASC, p.parcel_no DESC';
    } else {
        $orderSql = 'p.parcel_no DESC';
    }

    $sql = "SELECT
                p.parcel_no AS id,
                CONCAT('PKG-', LPAD(p.parcel_no, 6, '0')) AS package_no,
                p.tracking_no,
                p.recipient_name,
                sl.rack_no AS shelf_no,
                CASE
                    WHEN sl.layer IS NULL THEN '-'
                    WHEN sl.layer = 1 THEN 'A'
                    WHEN sl.layer = 2 THEN 'B'
                    WHEN sl.layer = 3 THEN 'C'
                    WHEN sl.layer = 4 THEN 'D'
                    WHEN sl.layer = 5 THEN 'E'
                    ELSE CAST(sl.layer AS CHAR)
                END AS layer_no,
                p.colour AS color,
                p.size,
                p.arrival_date,
                p.status,
                COALESCE(pay.status, 'Unpaid') AS payment_status
            FROM parcel p
            LEFT JOIN storage_location sl ON sl.location_id = p.location_id
            LEFT JOIN payment pay ON pay.parcel_no = p.parcel_no
            $whereSql
            ORDER BY $orderSql";
    $stmt = $conn->prepare($sql);

    if ($query !== '') {
        $searchTerm = '%' . $query . '%';
        $stmt->bind_param('ssss', $searchTerm, $searchTerm, $searchTerm, $searchTerm);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $parcels[] = $row;
    }
    $stmt->close();
    $filtered = $parcels;
} catch (mysqli_sql_exception $e) {
    error_log('Parcel list query failed: ' . $e->getMessage());
    $errorMsg = 'Unable to load parcel records right now.';
    $filtered = [];
}

$showEmptyState = $errorMsg === '' && $totalParcelCount === 0;

$pageTitle   = 'ParcelGO - Parcel List';
$activePage  = 'list';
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
        <div class="list-page-shell">

            <?php if ($errorMsg !== ''): ?>
                <p class="details-notice is-error"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if ($noticeMsg !== ''): ?>
                <p class="details-notice is-success"><?= htmlspecialchars($noticeMsg, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <!-- 1. KEADAAN KOSONG (Bila tiada rekod lagi) -->
            <section id="emptyStateCard" class="empty-records-card" aria-label="No parcel records" <?= $showEmptyState ? '' : 'hidden' ?>>
                <div class="empty-records-header">
                    <h1 class="empty-records-title">Parcel List</h1>
                </div>
                <p class="empty-records-subtitle">
                    These records are loaded from parcels you have registered in ParcelGO.
                </p>

                <h2 class="empty-records-section">Registered parcels</h2>
                <p class="empty-records-text">
                    No record yet.
                    <a href="register.php" class="empty-records-link">Register a parcel</a>.
                </p>
            </section>

            <!-- 2. KEADAAN ADA REKOD (Search + Controls + Table) -->
            <div id="parcelListContent" <?= $showEmptyState || $errorMsg !== '' ? 'hidden' : '' ?>>
                <!-- Luar wrapper box: Tajuk + Search -->
                <div class="list-header-outside">
                    <h1 class="parcel-page-title list-outside-title">PARCEL LIST</h1>

                    <form method="GET" action="list.php" class="list-search-wrap">
                        <span class="list-search-icon" aria-hidden="true">&#128269;</span>
                        <input
                            type="search"
                            id="parcelSearch"
                            name="q"
                            value="<?= htmlspecialchars($query) ?>"
                            class="pill-input list-search-input"
                            placeholder="Enter Parcel No...."
                            aria-label="Search parcel by parcel number or tracking number">
                        <input type="hidden" name="sort" value="<?= htmlspecialchars($sortBy) ?>">
                    </form>
                </div>

                <!-- Luar wrapper box: Showing (kiri) + Sort By (kanan) -->
                <div class="list-controls-outside">
                    <span id="parcelCount" class="list-count-text">Showing <?= count($filtered) ?> parcel(s)</span>

                    <form method="GET" action="list.php" class="list-sort-wrap">
                        <input type="hidden" name="q" value="<?= htmlspecialchars($query) ?>">
                        <label for="sortParcels" class="list-sort-label">Sort By:</label>
                        <select id="sortParcels" name="sort" class="list-sort-select" onchange="this.form.submit()" aria-label="Sort parcels">
                            <option value="recent" <?= $sortBy === 'recent' ? 'selected' : '' ?>>Recently Added</option>
                            <option value="parcel_no" <?= $sortBy === 'parcel_no' ? 'selected' : '' ?>>Parcel No.</option>
                            <option value="rack_no" <?= $sortBy === 'rack_no' ? 'selected' : '' ?>>Rack No.</option>
                        </select>
                    </form>
                </div>

                <!-- Dalam wrapper box: Table data sahaja -->
                <section class="list-table-card" aria-label="Parcel list table">
                    <div class="result-table-wrap list-table-wrap">
                        <table class="tblCenter parcel-list-table">
                            <thead>
                                <tr>
                                    <th>TRACKING NO.</th>
                                    <th>PARCEL NO.</th>
                                    <th>RECIPIENT</th>
                                    <th>RACK NO.</th>
                                    <th>SHELF</th>
                                    <th>COLOR</th>
                                    <th>SIZE</th>
                                    <th>ARRIVAL DATE</th>
                                    <th>PAID</th>
                                    <th>STATUS</th>
                                </tr>
                            </thead>
                            <tbody id="parcelListBody">
                                <?php if (empty($filtered)): ?>
                                    <tr>
                                        <td colspan="10" class="list-empty-cell">No matching parcel found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($filtered as $item): ?>
                                        <?php
                                        $isCollected = strtoupper((string) ($item['status'] ?? '')) === 'COLLECTED';
                                        $isPaid = strtoupper((string) ($item['payment_status'] ?? 'UNPAID')) === 'PAID';
                                        $swatchRaw   = (string) ($item['color'] ?? '');
                                        $safeSwatch  = preg_match('/^#[0-9a-fA-F]{6}$/', $swatchRaw) ? $swatchRaw : '';
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="details.php?id=<?= urlencode((string) ($item['id'] ?? '')) ?>">
                                                    <?= htmlspecialchars((string) ($item['tracking_no'] ?? '-')) ?>
                                                </a>
                                            </td>
                                            <td><?= htmlspecialchars((string) ($item['package_no'] ?? '-')) ?></td>
                                            <td><?= htmlspecialchars((string) ($item['recipient_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) ($item['shelf_no'] ?? '-')) ?></td>
                                            <td><?= htmlspecialchars((string) ($item['layer_no'] ?? '-')) ?></td>
                                            <td>
                                                <?php if ($safeSwatch !== ''): ?>
                                                    <span class="swatch" style="background-color: <?= htmlspecialchars($safeSwatch) ?>;"></span>
                                                <?php endif; ?>
                                                <?= htmlspecialchars((string) ($item['color'] ?? '-')) ?>
                                            </td>
                                            <td><?= htmlspecialchars((string) ($item['size'] ?? '-')) ?></td>
                                            <td><?= htmlspecialchars((string) ($item['arrival_date'] ?? '-')) ?></td>
                                            <td>
                                                <span class="status-pill <?= $isPaid ? 'is-collected' : 'is-pending' ?>">
                                                    <?= $isPaid ? 'PAID' : 'UNPAID' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($isCollected): ?>
                                                    <span class="status-pill is-collected">COLLECTED</span>
                                                <?php elseif ($isAdmin): ?>
                                                    <form method="POST" action="list.php" class="collection-status-form">
                                                        <input type="hidden" name="parcel_no" value="<?= (int) $item['id'] ?>">
                                                        <input type="hidden" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="sort" value="<?= htmlspecialchars($sortBy, ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                        <button type="submit" class="collection-search-btn">Collected</button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="status-pill is-pending">NOT COLLECTED</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

        </div>
    </main>

    <?php require __DIR__ . '/../../views/admin/footer.php'; ?>

    <script src="../../assets/js/list.js" defer></script>
</body>

</html>