<?php
$storageFile = __DIR__ . '/../../storage/parcels.json';
$parcels = [];

if (file_exists($storageFile)) {
    $decoded = json_decode((string)file_get_contents($storageFile), true);
    if (is_array($decoded)) {
        $parcels = $decoded;
    }
}

$targetId = (string)($_GET['id'] ?? '');
$parcelIndex = -1;

foreach ($parcels as $i => $p) {
    if ((string)($p['id'] ?? $i) === $targetId) {
        $parcelIndex = $i;
        break;
    }
}

$parcel      = $parcelIndex >= 0 ? $parcels[$parcelIndex] : null;
$noticeMsg   = '';
$noticeError = false;
$editing     = $parcel !== null && (($_GET['edit'] ?? '') === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $parcelIndex >= 0) {
    $parcels[$parcelIndex]['recipient_name'] = trim((string)($_POST['recipient_name'] ?? ''));
    $parcels[$parcelIndex]['collector_id']   = trim((string)($_POST['collector_id'] ?? ''));
    $parcels[$parcelIndex]['tracking_no']    = trim((string)($_POST['tracking_no'] ?? ''));
    $parcels[$parcelIndex]['status']         = strtoupper(trim((string)($_POST['status'] ?? 'NOT COLLECTED'))) === 'COLLECTED'
        ? 'COLLECTED'
        : 'NOT COLLECTED';
    $parcels[$parcelIndex]['package_no']     = trim((string)($_POST['package_no'] ?? ''));
    $parcels[$parcelIndex]['shelf_no']       = trim((string)($_POST['shelf_no'] ?? ''));
    $parcels[$parcelIndex]['layer_no']       = trim((string)($_POST['layer_no'] ?? ''));
    $parcels[$parcelIndex]['color']          = trim((string)($_POST['color'] ?? ''));
    $parcels[$parcelIndex]['size']           = trim((string)($_POST['size'] ?? 'M'));
    $parcels[$parcelIndex]['arrival_date']   = trim((string)($_POST['arrival_date'] ?? ''));

    $dir = dirname($storageFile);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    file_put_contents(
        $storageFile,
        json_encode($parcels, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );

    $parcel      = $parcels[$parcelIndex];
    $editing     = false;
    $noticeMsg   = 'Changes saved! Parcel List and Collection status have been updated.';
} elseif ($parcel === null) {
    $noticeMsg   = 'Parcel record not found. Please search again from Parcel Collection.';
    $noticeError = true;
}

$pageTitle   = 'ParcelGO - Parcel Details';
$activePage  = 'collection';
$homeHref    = '../index.html';
$assetPrefix = '../../';

$disabledAttr  = $editing ? '' : 'disabled';
$currentStatus = strtoupper((string)($parcel['status'] ?? 'NOT COLLECTED')) === 'COLLECTED' ? 'COLLECTED' : 'NOT COLLECTED';
$currentSize   = (string)($parcel['size'] ?? 'M');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">
</head>

<body>

    <?php require __DIR__ . '/../../views/admin/header.php'; ?>

    <main class="parcel-page-bg">
        <section class="details-card" aria-label="Parcel details">
            <div class="details-header">
                <h1 class="details-title">PARCEL DETAILS</h1>
                <div class="details-actions">
                    <?php if ($parcel !== null): ?>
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
                    <?php else: ?>
                        <button type="button" id="editBtn" class="details-btn-secondary" disabled>EDIT</button>
                        <button type="button" id="saveBtn" class="details-btn-primary" disabled>SAVE CHANGES</button>
                    <?php endif; ?>
                </div>
            </div>

            <p
                id="detailsNotice"
                class="details-notice <?= $noticeError ? 'is-error' : 'is-success' ?>"
                <?= $noticeMsg !== '' ? '' : 'hidden' ?>><?= htmlspecialchars($noticeMsg) ?></p>

            <form
                id="detailsForm"
                method="POST"
                action="details.php?id=<?= urlencode($targetId) ?>"
                class="details-grid">
                <div class="details-field">
                    <label for="detailName" class="details-label">&#128100; Name</label>
                    <input
                        type="text"
                        id="detailName"
                        name="recipient_name"
                        class="pill-input"
                        value="<?= htmlspecialchars((string)($parcel['recipient_name'] ?? '')) ?>"
                        <?= $disabledAttr ?>>
                </div>

                <div class="details-field">
                    <label for="detailCollectorId" class="details-label">&#128179; Collector ID :</label>
                    <input
                        type="text"
                        id="detailCollectorId"
                        name="collector_id"
                        class="pill-input"
                        placeholder="e.g. D032510609"
                        value="<?= htmlspecialchars((string)($parcel['collector_id'] ?? '')) ?>"
                        <?= $disabledAttr ?>>
                </div>

                <div class="details-field">
                    <label for="detailTracking" class="details-label">&#128230; Tracking No. :</label>
                    <input
                        type="text"
                        id="detailTracking"
                        name="tracking_no"
                        class="pill-input"
                        value="<?= htmlspecialchars((string)($parcel['tracking_no'] ?? '')) ?>"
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
                        name="package_no"
                        class="pill-input"
                        value="<?= htmlspecialchars((string)($parcel['package_no'] ?? '')) ?>"
                        <?= $disabledAttr ?>
                        required>
                </div>

                <div class="details-field"></div>

                <div class="details-field">
                    <label for="detailRackNo" class="details-label">&#128451; Rack No.</label>
                    <input
                        type="text"
                        id="detailRackNo"
                        name="shelf_no"
                        class="pill-input"
                        value="<?= htmlspecialchars((string)($parcel['shelf_no'] ?? '')) ?>"
                        <?= $disabledAttr ?>>
                </div>

                <div class="details-field">
                    <label for="detailShelf" class="details-label">&#128218; Shelf :</label>
                    <input
                        type="text"
                        id="detailShelf"
                        name="layer_no"
                        class="pill-input"
                        value="<?= htmlspecialchars((string)($parcel['layer_no'] ?? '')) ?>"
                        <?= $disabledAttr ?>>
                </div>

                <div class="details-field">
                    <label for="detailColor" class="details-label">&#127912; Color</label>
                    <input
                        type="text"
                        id="detailColor"
                        name="color"
                        class="pill-input"
                        value="<?= htmlspecialchars((string)($parcel['color'] ?? '')) ?>"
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
                        type="text"
                        id="detailArrival"
                        name="arrival_date"
                        class="pill-input"
                        value="<?= htmlspecialchars((string)($parcel['arrival_date'] ?? '')) ?>"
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