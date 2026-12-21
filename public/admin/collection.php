<?php
$storageFile = __DIR__ . '/../../storage/parcels.json';
$parcels = [];

if (file_exists($storageFile)) {
    $decoded = json_decode((string)file_get_contents($storageFile), true);
    if (is_array($decoded)) {
        $parcels = $decoded;
    }
}

$searched = isset($_GET['q']);
$query    = trim((string)($_GET['q'] ?? ''));
$matches  = [];

if ($searched && $query !== '') {
    $q = mb_strtolower($query);
    foreach ($parcels as $idx => $p) {
        $pkg   = mb_strtolower((string)($p['package_no'] ?? ''));
        $pCode = 'p' . $pkg;
        $track = mb_strtolower((string)($p['tracking_no'] ?? ''));
        $name  = mb_strtolower((string)($p['recipient_name'] ?? ''));

        if (
            str_contains($pkg, $q)
            || str_contains($pCode, $q)
            || str_contains($track, $q)
            || str_contains($name, $q)
        ) {
            $rawPkg = trim((string)($p['package_no'] ?? ''));
            $p['display_code'] = $rawPkg === ''
                ? 'P' . ($idx + 1)
                : (str_starts_with(strtoupper($rawPkg), 'P') ? strtoupper($rawPkg) : 'P' . $rawPkg);
            $p['item_id'] = $p['id'] ?? $idx;
            $matches[] = $p;
        }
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
                        value="<?= htmlspecialchars($query) ?>"
                        class="collection-search-input"
                        placeholder="Enter Tracking No. / Parcel No."
                        aria-label="Enter Tracking No. or Parcel No.">
                    <button type="submit" class="collection-search-btn">Search</button>
                </form>

                <div id="searchResultsSection" class="search-results-wrap" <?= $searched ? '' : 'hidden' ?>>
                    <p class="search-results-label">Search Results</p>
                    <div id="searchResultsList" class="search-results-list">
                        <?php if ($searched && $query === ''): ?>
                            <p class="search-empty-msg">Please enter a Tracking No. or Parcel No. to search.</p>
                        <?php elseif ($searched && empty($matches)): ?>
                            <p class="search-empty-msg">No matching parcel found.</p>
                        <?php elseif ($searched): ?>
                            <?php foreach ($matches as $m): ?>
                                <?php $isCollected = strtoupper((string)($m['status'] ?? '')) === 'COLLECTED'; ?>
                                <a href="details.php?id=<?= urlencode((string)$m['item_id']) ?>" class="search-result-row">
                                    <div class="result-main-group">
                                        <strong class="result-parcel-no"><?= htmlspecialchars((string)$m['display_code']) ?></strong>
                                        <span class="result-tracking-no"><?= htmlspecialchars((string)($m['tracking_no'] ?? '-')) ?></span>
                                    </div>
                                    <span class="status-pill <?= $isCollected ? 'is-collected' : 'is-pending' ?>">
                                        <?= $isCollected ? 'COLLECTED' : 'NOT COLLECTED' ?>
                                    </span>
                                </a>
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