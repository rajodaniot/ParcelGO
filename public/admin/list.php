<?php
$storageFile = __DIR__ . '/../../storage/parcels.json';
$parcels = [];

if (file_exists($storageFile)) {
    $decoded = json_decode((string) file_get_contents($storageFile), true);
    if (is_array($decoded)) {
        $parcels = $decoded;
    }
}

$query  = trim((string) ($_GET['q'] ?? ''));
$sortBy = (string) ($_GET['sort'] ?? 'recent');

$filtered = array_filter($parcels, function ($item) use ($query) {
    if ($query === '') {
        return true;
    }
    $q     = mb_strtolower($query);
    $pkg   = mb_strtolower((string) ($item['package_no'] ?? ''));
    $track = mb_strtolower((string) ($item['tracking_no'] ?? ''));
    $rack  = mb_strtolower((string) ($item['shelf_no'] ?? ''));

    return str_contains($pkg, $q) || str_contains($track, $q) || str_contains($rack, $q);
});

$filtered = array_values($filtered);

usort($filtered, function ($a, $b) use ($sortBy) {
    if ($sortBy === 'parcel_no') {
        return strnatcasecmp((string) ($a['package_no'] ?? ''), (string) ($b['package_no'] ?? ''));
    }
    if ($sortBy === 'rack_no') {
        return ((int) ($a['shelf_no'] ?? 0)) <=> ((int) ($b['shelf_no'] ?? 0));
    }
    return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
});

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
</head>

<body>

    <?php require __DIR__ . '/../../views/admin/header.php'; ?>

    <main class="parcel-page-bg">
        <div class="list-page-shell">

            <!-- 1. KEADAAN KOSONG (Bila tiada rekod lagi) -->
            <section id="emptyStateCard" class="empty-records-card" aria-label="No parcel records" <?= empty($parcels) ? '' : 'hidden' ?>>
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
            <div id="parcelListContent" <?= empty($parcels) ? 'hidden' : '' ?>>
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
                                    <th>RACK NO.</th>
                                    <th>SHELF</th>
                                    <th>COLOR</th>
                                    <th>SIZE</th>
                                    <th>ARRIVAL DATE</th>
                                    <th>STATUS</th>
                                </tr>
                            </thead>
                            <tbody id="parcelListBody">
                                <?php if (empty($filtered)): ?>
                                    <tr>
                                        <td colspan="8" class="list-empty-cell">No matching parcel found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($filtered as $item): ?>
                                        <?php
                                        $isCollected = strtoupper((string) ($item['status'] ?? '')) === 'COLLECTED';
                                        $swatchRaw   = (string) ($item['swatch'] ?? '');
                                        $safeSwatch  = preg_match('/^#[0-9a-fA-F]{6}$/', $swatchRaw) ? $swatchRaw : '';
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="details.php?id=<?= urlencode((string) ($item['id'] ?? '')) ?>">
                                                    <?= htmlspecialchars((string) ($item['tracking_no'] ?? '-')) ?>
                                                </a>
                                            </td>
                                            <td><?= htmlspecialchars((string) ($item['package_no'] ?? '-')) ?></td>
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
                                                <span class="status-pill <?= $isCollected ? 'is-collected' : 'is-pending' ?>">
                                                    <?= $isCollected ? 'COLLECTED' : 'NOT COLLECTED' ?>
                                                </span>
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