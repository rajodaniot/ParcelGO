<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../app/config/db.php';

function format_date_my(string $iso): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $iso);
    return $dt ? $dt->format('d/m/Y') : ($iso !== '' ? $iso : '-');
}

$submittedRecord = null;
$errorMsg = '';
$old = [
    'tracking_no' => '',
    'recipient_name' => '',
    'arrival_date' => '',
    'shelf_no' => '',
    'parcel_size' => '',
    'parcel_color' => '',
    'layer_no' => '',
];

$autoIncrementResult = $conn->query(
    "SELECT AUTO_INCREMENT
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'parcel'"
);
$autoIncrementRow = $autoIncrementResult->fetch_assoc();
$nextParcelId = (int)($autoIncrementRow['AUTO_INCREMENT'] ?? 0);
if ($nextParcelId < 1) {
    $nextIdResult = $conn->query('SELECT COALESCE(MAX(parcel_no), 0) + 1 AS next_id FROM parcel');
    $nextParcelId = (int)$nextIdResult->fetch_assoc()['next_id'];
}
$nextPackage = [
    'id' => $nextParcelId,
    'package_no' => 'PKG-' . str_pad((string)$nextParcelId, 6, '0', STR_PAD_LEFT),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['tracking_no'] = trim((string)($_POST['tracking_no'] ?? ''));
    $old['recipient_name'] = trim((string)($_POST['recipient_name'] ?? ''));
    $old['arrival_date'] = trim((string)($_POST['arrival_date'] ?? ''));
    $old['shelf_no'] = trim((string)($_POST['shelf_no'] ?? ''));
    $old['parcel_size'] = trim((string)($_POST['parcel_size'] ?? ''));
    $old['parcel_color'] = trim((string)($_POST['parcel_color'] ?? ''));
    $swatchRaw = trim((string)($_POST['color_swatch_picker'] ?? '#5c527f'));
    $swatch = preg_match('/^#[0-9a-fA-F]{6}$/', $swatchRaw) ? $swatchRaw : '#5c527f';
    $old['layer_no'] = trim((string)($_POST['layer_no'] ?? ''));

    if (
        $old['tracking_no'] === ''
        || mb_strlen($old['recipient_name']) < 2
        || $old['arrival_date'] === ''
        || $old['shelf_no'] === ''
        || $old['parcel_size'] === ''
        || $old['layer_no'] === ''
    ) {
        $errorMsg = 'Please complete all required (*) fields.';
    } else {
        $transactionStarted = false;

        try {
            $layerValues = ['A', 'B', 'C', 'D', 'E'];
            $layerIndex = array_search($old['layer_no'], $layerValues, true);

            if ($layerIndex === false) {
                $errorMsg = 'Choose a valid layer.';
            } else {
                $layerNumber = $layerIndex + 1;
                $shelfNo = $old['shelf_no'];
                $parcelSize = $old['parcel_size'];
                $trackingNo = $old['tracking_no'];
                $recipientName = $old['recipient_name'];
                $arrivalDate = $old['arrival_date'];
                $color = $old['parcel_color'] !== '' ? $old['parcel_color'] : $swatch;
                $status = 'NOT COLLECTED';

                $conn->begin_transaction();
                $transactionStarted = true;

                $locationStmt = $conn->prepare(
                    'SELECT location_id
                     FROM storage_location
                     WHERE rack_no = ? AND layer = ?
                     LIMIT 1'
                );
                $locationStmt->bind_param('si', $shelfNo, $layerNumber);
                $locationStmt->execute();
                $location = $locationStmt->get_result()->fetch_assoc();
                $locationStmt->close();

                if ($location) {
                    $locationId = (int)$location['location_id'];
                } else {
                    $locationInsert = $conn->prepare(
                        'INSERT INTO storage_location (rack_no, layer) VALUES (?, ?)'
                    );
                    $locationInsert->bind_param('si', $shelfNo, $layerNumber);
                    $locationInsert->execute();
                    $locationId = (int)$conn->insert_id;
                    $locationInsert->close();
                }

                $parcelStmt = $conn->prepare(
                    'INSERT INTO parcel
                        (tracking_no, recipient_name, size, colour, arrival_date, status, location_id, user_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, NULL)'
                );
                $parcelStmt->bind_param(
                    'ssssssi',
                    $trackingNo,
                    $recipientName,
                    $parcelSize,
                    $color,
                    $arrivalDate,
                    $status,
                    $locationId
                );
                $parcelStmt->execute();
                $parcelId = (int)$conn->insert_id;
                $parcelStmt->close();
                $conn->commit();
                $transactionStarted = false;

                $packageNo = 'PKG-' . str_pad((string)$parcelId, 6, '0', STR_PAD_LEFT);
                $nextPackage = ['id' => $parcelId, 'package_no' => $packageNo];
                $submittedRecord = [
                    'id' => $parcelId,
                    'package_no' => $packageNo,
                    'tracking_no' => $trackingNo,
                    'recipient_name' => $recipientName,
                    'arrival_date' => $arrivalDate,
                    'shelf_no' => $shelfNo,
                    'size' => $parcelSize,
                    'color' => $color,
                    'swatch' => $swatch,
                    'layer_no' => $old['layer_no'],
                    'submitted_on' => date('d/m/Y H:i:s'),
                ];
            }
        } catch (mysqli_sql_exception $e) {
            if ($transactionStarted) {
                $conn->rollback();
            }

            if ((int)$e->getCode() === 1062) {
                $errorMsg = 'That tracking number is already registered.';
            } else {
                error_log('Parcel registration failed: ' . $e->getMessage());
                $errorMsg = 'Unable to register the parcel right now.';
            }
        }
    }
}

$pageTitle = 'ParcelGO - Register Parcel';
$activePage = 'register';
$homeHref = '../index.html';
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
        <section class="register-parcel-card">
            <div class="parcel-card-header">
                <h1 class="parcel-page-title">REGISTER PARCEL</h1>
            </div>

            <p class="form-note">Fields marked <strong>*</strong> are required.</p>

            <?php if ($errorMsg !== ''): ?>
                <p class="details-notice is-error"><?= htmlspecialchars($errorMsg) ?></p>
            <?php endif; ?>

            <form id="registerParcelForm" action="register.php" method="POST" class="parcel-form">
                <!-- Package Number -->
                <div class="parcel-field-group">
                    <label class="parcel-label">
                        <strong class="parcel-label-icon" aria-hidden="true">&#128230;</strong>
                        Package Number
                    </label>
                    <p>Package number: <strong><?= htmlspecialchars($nextPackage['package_no'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                </div>

                <!-- Tracking No. -->
                <div class="parcel-field-group">
                    <label for="tracking_no" class="parcel-label">
                        <strong class="parcel-label-icon" aria-hidden="true">&#128269;</strong>
                        Tracking No. *
                    </label>
                    <input
                        type="text"
                        id="tracking_no"
                        name="tracking_no"
                        class="pill-input"
                        placeholder="Enter or scan tracking number"
                        required>
                </div>

                <!-- Recipient Name -->
                <div class="parcel-field-group">
                    <label for="recipient_name" class="parcel-label">
                        <strong class="parcel-label-icon" aria-hidden="true">&#127380;</strong>
                        Recipient Name *
                    </label>
                    <input
                        type="text"
                        id="recipient_name"
                        name="recipient_name"
                        class="pill-input"
                        placeholder="Recipient full name"
                        minlength="2"
                        value="<?= htmlspecialchars($old['recipient_name'], ENT_QUOTES, 'UTF-8') ?>"
                        required>
                </div>

                <!-- Arrival Date -->
                <div class="parcel-field-group">
                    <label for="arrival_date" class="parcel-label">
                        <strong class="parcel-label-icon" aria-hidden="true">&#128197;</strong>
                        Arrival Date *
                    </label>
                    <input
                        type="date"
                        id="arrival_date"
                        name="arrival_date"
                        class="pill-input pill-date-input"
                        required>
                </div>

                <!-- Shelf No. -->
                <div class="parcel-field-group">
                    <label for="shelf_no" class="parcel-label">
                        <strong class="parcel-label-icon" aria-hidden="true">&#128230;</strong>
                        Shelf No. *
                    </label>
                    <div class="pill-select-wrap">
                        <select id="shelf_no" name="shelf_no" class="pill-select" required>
                            <option value="" disabled selected>1 - 15</option>
                            <?php for ($i = 1; $i <= 15; $i++): ?>
                                <option value="<?= $i ?>"><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <!-- Layer No. -->
                <div class="parcel-field-group">
                                    <label for="layer_no" class="parcel-label">
                                        <strong class="parcel-label-icon" aria-hidden="true">&#128451;</strong>
                                        Layer No. *
                                    </label>
                                    <div class="pill-select-wrap">
                                        <select id="layer_no" name="layer_no" class="pill-select" required>
                                            <option value="" disabled selected>A - E</option>
                                            <?php foreach (['A', 'B', 'C', 'D', 'E'] as $layer): ?>
                                                <option value="<?= $layer ?>"><?= $layer ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                <!-- Size -->
                <div class="parcel-field-group">
                    <label for="parcel_size" class="parcel-label">
                        <strong class="parcel-label-icon" aria-hidden="true">&#128085;</strong>
                        Size *
                    </label>
                    <div class="pill-select-wrap">
                        <select id="parcel_size" name="parcel_size" class="pill-select" required>
                            <option value="" disabled selected>S, M, L</option>
                            <option value="S">S</option>
                            <option value="M">M</option>
                            <option value="L">L</option>
                        </select>
                    </div>
                </div>

                

                <!-- Color + Swatch Picker -->
                <div class="parcel-field-group">
                    <label for="parcel_color" class="parcel-label">
                        <strong class="parcel-label-icon" aria-hidden="true">&#127912;</strong>
                        Color
                    </label>
                    <div class="color-input-row">
                        <input
                            type="text"
                            id="parcel_color"
                            name="parcel_color"
                            class="pill-input"
                            placeholder="e.g. Brown, Black, Silver">
                        <input
                            type="color"
                            id="color_swatch_picker"
                            name="color_swatch_picker"
                            class="color-picker-pill"
                            value="#5c527f"
                            title="Pick packaging color swatch"
                            aria-label="Pick packaging color swatch">
                    </div>
                </div>

                
                <!-- Action Buttons: Forget saved details | Clear Form | Add (+) -->
                <div class="parcel-actions-row">
                    <button type="button" id="clearSaved" class="btn-secondary-pill">
                        Forget saved details
                    </button>
                    <button type="reset" class="btn-secondary-pill">
                        Clear Form
                    </button>
                    <button type="submit" class="btn-add-parcel">
                        <strong class="btn-add-label">Add</strong>
                        <strong class="btn-add-plus" aria-hidden="true">+</strong>
                    </button>
                </div>
            </form>

            <!-- Summary Table After Submit -->
            <div id="formResult" class="result-panel" <?= $submittedRecord !== null ? '' : 'hidden' ?> aria-live="polite">
                <h2 class="result-title">Thank you! This is what you submitted</h2>
                <div class="result-table-wrap">
                    <table class="tblCenter">
                        <thead>
                            <tr>
                                <th>Field</th>
                                <th>Your input</th>
                            </tr>
                        </thead>
                        <tbody id="resultBody">
                            <?php if ($submittedRecord !== null): ?>
                                <tr>
                                    <th>Package Number</th>
                                    <td><?= htmlspecialchars($submittedRecord['package_no']) ?></td>
                                </tr>
                                <tr>
                                    <th>Tracking No.</th>
                                    <td><?= htmlspecialchars($submittedRecord['tracking_no']) ?></td>
                                </tr>
                                <tr>
                                    <th>Name</th>
                                    <td><?= htmlspecialchars($submittedRecord['recipient_name']) ?></td>
                                </tr>
                                <tr>
                                    <th>Arrival Date</th>
                                    <td><?= htmlspecialchars(format_date_my($submittedRecord['arrival_date'])) ?></td>
                                </tr>
                                <tr>
                                    <th>Shelf No.</th>
                                    <td><?= htmlspecialchars($submittedRecord['shelf_no']) ?></td>
                                </tr>
                                <tr>
                                    <th>Size</th>
                                    <td><?= htmlspecialchars($submittedRecord['size']) ?></td>
                                </tr>
                                <tr>
                                    <th>Color</th>
                                    <td>
                                        <span class="swatch" style="background-color: <?= htmlspecialchars($submittedRecord['swatch']) ?>;"></span>
                                        <?= htmlspecialchars($submittedRecord['color']) ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Layer No.</th>
                                    <td><?= htmlspecialchars($submittedRecord['layer_no']) ?></td>
                                </tr>
                                <tr>
                                    <th>Submitted on</th>
                                    <td><?= htmlspecialchars($submittedRecord['submitted_on']) ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <?php require __DIR__ . '/../../views/admin/footer.php'; ?>

    <script src="../../assets/js/register.js" defer></script>
</body>

</html>