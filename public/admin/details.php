<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../app/config/db.php';
mysqli_set_charset($conn, 'utf8mb4');

$isAdmin = (string) ($_SESSION['user']['role'] ?? '') === 'admin';
$csrfToken = (string) ($_SESSION['details_csrf_token'] ?? '');
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['details_csrf_token'] = $csrfToken;
}

$rawId = $_GET['id'] ?? '';
$targetId = is_scalar($rawId) ? (string) $rawId : '';
$parcelId = filter_var($targetId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$parcel = null;
$noticeMsg = (string) ($_SESSION['details_notice'] ?? '');
$noticeError = false;
unset($_SESSION['details_notice']);

if ($parcelId === false) {
    $noticeMsg = 'Parcel record not found. Please search again from Parcel Collection.';
    $noticeError = true;
} else {
    try {
        $parcelStmt = $conn->prepare(
            "SELECT
                p.parcel_no AS id,
                CONCAT('PKG-', LPAD(p.parcel_no, 6, '0')) AS package_no,
                p.tracking_no,
                p.recipient_name,
                p.status,
                p.size,
                p.colour AS color,
                p.arrival_date,
                sl.rack_no AS shelf_no,
                CASE
                    WHEN sl.layer IS NULL THEN ''
                    WHEN sl.layer = 1 THEN 'A'
                    WHEN sl.layer = 2 THEN 'B'
                    WHEN sl.layer = 3 THEN 'C'
                    WHEN sl.layer = 4 THEN 'D'
                    WHEN sl.layer = 5 THEN 'E'
                    ELSE CAST(sl.layer AS CHAR)
                END AS layer_no,
                CASE WHEN UPPER(p.status) = 'COLLECTED' THEN c.user_id ELSE NULL END AS collector_id,
                CASE WHEN UPPER(p.status) = 'COLLECTED' THEN collector.fullname ELSE NULL END AS collector_name
            FROM parcel p
            LEFT JOIN storage_location sl ON sl.location_id = p.location_id
            LEFT JOIN `collection` c ON c.parcel_no = p.parcel_no
            LEFT JOIN `user` collector ON collector.user_id = c.user_id
            WHERE p.parcel_no = ?
            LIMIT 1"
        );
        $parcelStmt->bind_param('i', $parcelId);
        $parcelStmt->execute();
        $parcel = $parcelStmt->get_result()->fetch_assoc() ?: null;
        $parcelStmt->close();

        if ($parcel === null) {
            $noticeMsg = 'Parcel record not found. Please search again from Parcel Collection.';
            $noticeError = true;
        } elseif (!$isAdmin && $noticeMsg === '') {
            $noticeMsg = 'Sign in as an admin to edit parcel details.';
            $noticeError = true;
        }
    } catch (mysqli_sql_exception $e) {
        error_log('Parcel detail lookup failed: ' . $e->getMessage());
        $noticeMsg = 'Unable to load parcel details right now.';
        $noticeError = true;
    }
}

$isPost = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST');
$editing = $isAdmin && (($isPost) || (($_GET['edit'] ?? '') === '1'));
$layerNumbers = ['A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'E' => 5];

if ($isPost) {
    if (!$isAdmin) {
        header('Location: ../signin.php');
        exit;
    }

    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $postedToken)) {
        $noticeMsg = 'Your request could not be verified. Please edit the parcel again.';
        $noticeError = true;
    } elseif ($parcel === null) {
        $noticeMsg = 'Parcel record not found. Please search again from Parcel Collection.';
        $noticeError = true;
    } else {
        $recipientName = is_string($_POST['recipient_name'] ?? null)
            ? trim($_POST['recipient_name'])
            : '';
        $trackingNo = is_string($_POST['tracking_no'] ?? null)
            ? trim($_POST['tracking_no'])
            : '';
        $status = strtoupper(is_string($_POST['status'] ?? null) ? trim($_POST['status']) : '');
        $rawCollectorId = $_POST['collector_id'] ?? '';
        $collectorIdText = is_scalar($rawCollectorId) ? trim((string) $rawCollectorId) : '';
        $collectorUserId = filter_var(
            $collectorIdText,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $shelfNo = is_string($_POST['shelf_no'] ?? null)
            ? trim($_POST['shelf_no'])
            : '';
        $layerNo = strtoupper(is_string($_POST['layer_no'] ?? null) ? trim($_POST['layer_no']) : '');
        $color = is_string($_POST['color'] ?? null)
            ? trim($_POST['color'])
            : '';
        $size = strtoupper(is_string($_POST['size'] ?? null) ? trim($_POST['size']) : '');
        $arrivalDate = is_string($_POST['arrival_date'] ?? null)
            ? trim($_POST['arrival_date'])
            : '';

        $arrivalDateValue = DateTime::createFromFormat('!Y-m-d', $arrivalDate);
        $dateErrors = DateTime::getLastErrors();
        $validArrivalDate = $arrivalDateValue
            && $arrivalDateValue->format('Y-m-d') === $arrivalDate
            && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0));

        $parcel = array_merge($parcel, [
            'recipient_name' => $recipientName,
            'tracking_no' => $trackingNo,
            'status' => $status,
            'collector_id' => $collectorIdText,
            'collector_name' => '',
            'shelf_no' => $shelfNo,
            'layer_no' => $layerNo,
            'color' => $color,
            'size' => $size,
            'arrival_date' => $arrivalDate,
        ]);

        $validationError = '';
        if (mb_strlen($recipientName) < 2 || mb_strlen($recipientName) > 100) {
            $validationError = 'Recipient name must be between 2 and 100 characters.';
        } elseif ($trackingNo === '' || mb_strlen($trackingNo) > 50) {
            $validationError = 'Tracking number is required and must be 50 characters or fewer.';
        } elseif (!in_array($status, ['COLLECTED', 'NOT COLLECTED'], true)) {
            $validationError = 'Choose a valid parcel status.';
        } elseif (!in_array($size, ['S', 'M', 'L'], true)) {
            $validationError = 'Choose a valid parcel size.';
        } elseif (mb_strlen($color) > 30) {
            $validationError = 'Color must be 30 characters or fewer.';
        } elseif (!$validArrivalDate) {
            $validationError = 'Enter a valid arrival date.';
        } elseif (($shelfNo === '') !== ($layerNo === '')) {
            $validationError = 'Enter both the rack number and shelf, or leave both blank.';
        } elseif (mb_strlen($shelfNo) > 10 || ($layerNo !== '' && !isset($layerNumbers[$layerNo]))) {
            $validationError = 'Enter a valid rack number and shelf (A-E).';
        }

        if ($validationError === '' && $status === 'COLLECTED') {
            if ($collectorUserId === false) {
                $validationError = 'Enter a valid user ID for the collector.';
            } else {
                try {
                    $collectorStmt = $conn->prepare(
                        'SELECT user_id, fullname FROM `user` WHERE user_id = ? LIMIT 1'
                    );
                    $collectorStmt->bind_param('i', $collectorUserId);
                    $collectorStmt->execute();
                    $collector = $collectorStmt->get_result()->fetch_assoc();
                    $collectorStmt->close();

                    if ($collector === null) {
                        $validationError = 'No user found with that user ID.';
                    } else {
                        $parcel['collector_name'] = (string) $collector['fullname'];
                    }
                } catch (mysqli_sql_exception $e) {
                    error_log('Collector lookup failed: ' . $e->getMessage());
                    $validationError = 'Unable to verify that collector user ID right now.';
                }
            }
        }

        if ($validationError !== '') {
            $noticeMsg = $validationError;
            $noticeError = true;
        } else {
            $transactionStarted = false;
            try {
                $conn->begin_transaction();
                $transactionStarted = true;
                $locationId = null;

                if ($status === 'COLLECTED') {
                    $collectionStmt = $conn->prepare(
                        'INSERT INTO `collection` (parcel_no, user_id, collection_date)
                         VALUES (?, ?, CURRENT_TIMESTAMP)
                         ON DUPLICATE KEY UPDATE
                             user_id = ?, collection_date = CURRENT_TIMESTAMP'
                    );
                    $collectionStmt->bind_param(
                        'iii',
                        $parcelId,
                        $collectorUserId,
                        $collectorUserId
                    );
                    $collectionStmt->execute();
                    $collectionStmt->close();
                }

                if ($shelfNo !== '') {
                    $layerNumber = $layerNumbers[$layerNo];
                    $locationStmt = $conn->prepare(
                        'SELECT location_id
                         FROM storage_location
                         WHERE rack_no = ? AND layer = ?
                         ORDER BY location_id
                         LIMIT 1'
                    );
                    $locationStmt->bind_param('si', $shelfNo, $layerNumber);
                    $locationStmt->execute();
                    $location = $locationStmt->get_result()->fetch_assoc();
                    $locationStmt->close();

                    if ($location) {
                        $locationId = (int) $location['location_id'];
                    } else {
                        $locationInsert = $conn->prepare(
                            'INSERT INTO storage_location (rack_no, layer) VALUES (?, ?)'
                        );
                        $locationInsert->bind_param('si', $shelfNo, $layerNumber);
                        $locationInsert->execute();
                        $locationId = (int) $conn->insert_id;
                        $locationInsert->close();
                    }
                }

                $colorValue = $color !== '' ? $color : null;
                if ($locationId === null) {
                    $updateStmt = $conn->prepare(
                        'UPDATE parcel
                         SET tracking_no = ?, recipient_name = ?, size = ?, colour = ?,
                             arrival_date = ?, status = ?, location_id = NULL
                         WHERE parcel_no = ?'
                    );
                    $updateStmt->bind_param(
                        'ssssssi',
                        $trackingNo,
                        $recipientName,
                        $size,
                        $colorValue,
                        $arrivalDate,
                        $status,
                        $parcelId
                    );
                } else {
                    $updateStmt = $conn->prepare(
                        'UPDATE parcel
                         SET tracking_no = ?, recipient_name = ?, size = ?, colour = ?,
                             arrival_date = ?, status = ?, location_id = ?
                         WHERE parcel_no = ?'
                    );
                    $updateStmt->bind_param(
                        'ssssssii',
                        $trackingNo,
                        $recipientName,
                        $size,
                        $colorValue,
                        $arrivalDate,
                        $status,
                        $locationId,
                        $parcelId
                    );
                }
                $updateStmt->execute();
                $updateStmt->close();

                $conn->commit();
                $transactionStarted = false;
                $_SESSION['details_notice'] = 'Parcel details saved to MySQL.';
                header('Location: details.php?id=' . $parcelId);
                exit;
            } catch (mysqli_sql_exception $e) {
                if ($transactionStarted) {
                    $conn->rollback();
                }

                if ((int) $e->getCode() === 1062) {
                    $noticeMsg = 'That tracking number is already registered.';
                } else {
                    error_log('Parcel detail update failed: ' . $e->getMessage());
                    $noticeMsg = 'Unable to save parcel details right now.';
                }
                $noticeError = true;
            }
        }
    }
}

$pageTitle   = 'ParcelGO - Parcel Details';
$activePage  = 'collection';
$homeHref    = '../index.html';
$assetPrefix = '../../';

$disabledAttr  = $editing && $parcel !== null ? '' : 'disabled';
$currentStatus = strtoupper((string) ($parcel['status'] ?? 'NOT COLLECTED')) === 'COLLECTED'
    ? 'COLLECTED'
    : 'NOT COLLECTED';
$currentSize = (string) ($parcel['size'] ?? 'M');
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
        <section class="details-card" aria-label="Parcel details">
            <div class="details-header">
                <h1 class="details-title">PARCEL DETAILS</h1>
                <div class="details-actions">
                    <?php if ($parcel !== null && $isAdmin): ?>
                        <a
                            href="details.php?id=<?= urlencode($targetId) ?>&amp;edit=1"
                            id="editBtn"
                            class="details-btn-secondary">EDIT</a>
                        <button
                            type="submit"
                            form="detailsForm"
                            id="saveBtn"
                            class="details-btn-primary"
                            <?= $editing ? '' : 'disabled' ?>>SAVE CHANGES</button>
                    <?php elseif ($parcel !== null): ?>
                        <a
                            href="../signin.php?return=<?= rawurlencode('admin/details.php?id=' . $parcelId . '&edit=1') ?>"
                            id="editBtn"
                            class="details-btn-secondary">EDIT</a>
                        <button type="button" id="saveBtn" class="details-btn-primary" disabled>SAVE CHANGES</button>
                    <?php else: ?>
                        <button type="button" id="editBtn" class="details-btn-secondary" disabled>EDIT</button>
                        <button type="button" id="saveBtn" class="details-btn-primary" disabled>SAVE CHANGES</button>
                    <?php endif; ?>
                </div>
            </div>

            <p
                id="detailsNotice"
                class="details-notice <?= $noticeError ? 'is-error' : 'is-success' ?>"
                <?= $noticeMsg !== '' ? '' : 'hidden' ?>><?= htmlspecialchars($noticeMsg, ENT_QUOTES, 'UTF-8') ?></p>

            <form
                id="detailsForm"
                method="POST"
                action="details.php?id=<?= urlencode($targetId) ?>"
                class="details-grid">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="details-field">
                    <label for="detailName" class="details-label">&#128100; Name</label>
                    <input
                        type="text"
                        id="detailName"
                        name="recipient_name"
                        class="pill-input"
                        value="<?= htmlspecialchars((string) ($parcel['recipient_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="100"
                        required
                        <?= $disabledAttr ?>>
                </div>

                <div class="details-field">
                    <label for="detailCollectorId" class="details-label">&#128179; Collector User ID :</label>
                    <input
                        type="text"
                        id="detailCollectorId"
                        name="collector_id"
                        class="pill-input"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="10"
                        placeholder="Enter an existing user ID"
                        value="<?= htmlspecialchars((string) ($parcel['collector_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        <?= $disabledAttr ?>>
                    <?php if (!empty($parcel['collector_name'])): ?>
                        <small>Matched user: <?= htmlspecialchars((string) $parcel['collector_name'], ENT_QUOTES, 'UTF-8') ?></small>
                    <?php else: ?>
                        <small>Required when status is Collected.</small>
                    <?php endif; ?>
                </div>

                <div class="details-field">
                    <label for="detailTracking" class="details-label">&#128230; Tracking No. :</label>
                    <input
                        type="text"
                        id="detailTracking"
                        name="tracking_no"
                        class="pill-input"
                        value="<?= htmlspecialchars((string) ($parcel['tracking_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="50"
                        <?= $disabledAttr ?>
                        required>
                </div>

                <div class="details-field">
                    <label for="detailStatus" class="details-label">&#9989; Status :</label>
                    <select id="detailStatus" name="status" class="pill-select" <?= $disabledAttr ?>>
                        <option value="NOT COLLECTED" <?= $currentStatus === 'NOT COLLECTED' ? 'selected' : '' ?>>Not Collected</option>
                        <option value="COLLECTED" <?= $currentStatus === 'COLLECTED' ? 'selected' : '' ?>>Collected</option>
                    </select>
                </div>

                <div class="details-field">
                    <label for="detailParcelNo" class="details-label">&#128234; Parcel No.</label>
                    <input
                        type="text"
                        id="detailParcelNo"
                        class="pill-input"
                        value="<?= htmlspecialchars((string) ($parcel['package_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        readonly
                        <?= $disabledAttr ?>>
                </div>

                <div class="details-field"></div>

                <div class="details-field">
                    <label for="detailRackNo" class="details-label">&#128451; Rack No.</label>
                    <input
                        type="text"
                        id="detailRackNo"
                        name="shelf_no"
                        class="pill-input"
                        value="<?= htmlspecialchars((string) ($parcel['shelf_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="10"
                        <?= $disabledAttr ?>>
                </div>

                <div class="details-field">
                    <label for="detailShelf" class="details-label">&#128218; Shelf :</label>
                    <input
                        type="text"
                        id="detailShelf"
                        name="layer_no"
                        class="pill-input"
                        value="<?= htmlspecialchars((string) ($parcel['layer_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="1"
                        <?= $disabledAttr ?>>
                </div>

                <div class="details-field">
                    <label for="detailColor" class="details-label">&#127912; Color</label>
                    <input
                        type="text"
                        id="detailColor"
                        name="color"
                        class="pill-input"
                        value="<?= htmlspecialchars((string) ($parcel['color'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="30"
                        <?= $disabledAttr ?>>
                </div>

                <div class="details-field">
                    <label for="detailSize" class="details-label">&#128207; Size :</label>
                    <select id="detailSize" name="size" class="pill-select" <?= $disabledAttr ?>>
                        <option value="S" <?= $currentSize === 'S' ? 'selected' : '' ?>>S</option>
                        <option value="M" <?= $currentSize === 'M' ? 'selected' : '' ?>>M</option>
                        <option value="L" <?= $currentSize === 'L' ? 'selected' : '' ?>>L</option>
                    </select>
                </div>

                <div class="details-field">
                    <label for="detailArrival" class="details-label">&#128197; Arrival Date :</label>
                    <input
                        type="date"
                        id="detailArrival"
                        name="arrival_date"
                        class="pill-input"
                        value="<?= htmlspecialchars((string) ($parcel['arrival_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        required
                        <?= $disabledAttr ?>>
                </div>
            </form>

            <div class="details-footer-nav">
                <a href="collection.php" class="details-back-link">&larr; Back to Collection</a>
                <a href="list.php" class="details-back-link">View Parcel List &rarr;</a>
            </div>
        </section>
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

    <script src="../../assets/js/details.js" defer></script>
</body>

</html>