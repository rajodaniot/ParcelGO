<?php
$storageFile = __DIR__ . '/../../storage/parcels.json';

if (!function_exists('load_parcels_list')) {
    function load_parcels_list(string $path): array
    {
        if (!file_exists($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }
}

if (!function_exists('save_parcels_list')) {
    function save_parcels_list(string $path, array $parcels): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents(
            $path,
            json_encode($parcels, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }
}

if (!function_exists('format_date_my')) {
    function format_date_my(string $iso): string
    {
        $dt = DateTime::createFromFormat('Y-m-d', $iso);
        return $dt ? $dt->format('d/m/Y') : ($iso !== '' ? $iso : '-');
    }
}

$submittedRecord = null;
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $packageNo     = trim((string) ($_POST['package_no'] ?? ''));
    $trackingNo    = trim((string) ($_POST['tracking_no'] ?? ''));
    $recipientName = trim((string) ($_POST['recipient_name'] ?? ''));
    $arrivalDate   = trim((string) ($_POST['arrival_date'] ?? ''));
    $shelfNo       = trim((string) ($_POST['shelf_no'] ?? ''));
    $parcelSize    = trim((string) ($_POST['parcel_size'] ?? ''));
    $colorInput    = trim((string) ($_POST['parcel_color'] ?? ''));
    $swatchRaw     = trim((string) ($_POST['color_swatch_picker'] ?? '#5c527f'));
    $swatch        = preg_match('/^#[0-9a-fA-F]{6}$/', $swatchRaw) ? $swatchRaw : '#5c527f';
    $layerNo       = trim((string) ($_POST['layer_no'] ?? ''));

    if (
        $packageNo === ''
        || $trackingNo === ''
        || mb_strlen($recipientName) < 2
        || $arrivalDate === ''
        || $shelfNo === ''
        || $parcelSize === ''
        || $layerNo === ''
    ) {
        $errorMsg = 'Please complete all required (*) fields.';
    } else {
        $parcels = load_parcels_list($storageFile);
        $nextId = 1;
        foreach ($parcels as $p) {
            if (isset($p['id']) && (int) $p['id'] >= $nextId) {
                $nextId = (int) $p['id'] + 1;
            }
        }

        $record = [
            'id'             => $nextId,
            'package_no'     => $packageNo,
            'tracking_no'    => $trackingNo,
            'recipient_name' => $recipientName,
            'collector_id'   => '',
            'arrival_date'   => $arrivalDate,
            'shelf_no'       => $shelfNo,
            'size'           => $parcelSize,
            'color'          => $colorInput !== '' ? $colorInput : $swatch,
            'swatch'         => $swatch,
            'layer_no'       => $layerNo,
            'status'         => 'NOT COLLECTED',
            'submitted_on'   => date('d/m/Y H:i:s'),
        ];

        $parcels[] = $record;
        save_parcels_list($storageFile, $parcels);
        $submittedRecord = $record;
    }
}

$pageTitle   = 'ParcelGO - Register Parcel';
$activePage  = 'register';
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
                    <label for="package_no" class="parcel-label">
                        <strong class="parcel-label-icon" aria-hidden="true">&#128230;</strong>
                        Package Number *
                    </label>
                    <input
                        type="text"
                        id="package_no"
                        name="package_no"
                        class="pill-input"
                        placeholder="Enter package number"
                        required>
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

                <!-- Name -->
                <div class="parcel-field-group">
                    <label for="recipient_name" class="parcel-label">
                        <strong class="parcel-label-icon" aria-hidden="true">&#127380;</strong>
                        Name *
                    </label>
                    <input
                        type="text"
                        id="recipient_name"
                        name="recipient_name"
                        class="pill-input"
                        placeholder="Recipient full name"
                        minlength="2"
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