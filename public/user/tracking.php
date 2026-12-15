<?php
declare(strict_types=1);

$pageTitle = 'ParcelGO — Track Parcel';
$activeNav = 'track';

// Demo parcel lookup array (replace with database query from app/modules/parcels/)
$parcels = [
    'SPXMY059446555216' => [
        'tracking_number' => 'SPXMY059446555216',
        'date_arrival'    => '25/10/26',
        'service_fee'     => '1.00',
    ],
];

$trackingNumber = '';
$foundParcel = null;
$errorMsg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $trackingNumber = strtoupper(trim((string) ($_POST['tracking_number'] ?? '')));

    if ($trackingNumber === '') {
        $errorMsg = 'Please paste a tracking number first.';
    } elseif (isset($parcels[$trackingNumber])) {
        $foundParcel = $parcels[$trackingNumber];
    } else {
        $errorMsg = 'No registered parcel found for "' . htmlspecialchars($trackingNumber, ENT_QUOTES, 'UTF-8') . '".';
    }
}

require_once __DIR__ . '/../../views/user/header.php';
?>

<main class="pg-track-main">
  <?php if ($foundParcel !== null): ?>
    <section class="pg-result-card" aria-labelledby="parcel-found-heading">
      <h1 id="parcel-found-heading" class="pg-found-heading">PARCEL FOUND!</h1>

      <div class="pg-table-wrap">
        <table class="pg-parcel-table">
          <thead>
            <tr>
              <th>TRACKING NUMBER</th>
              <th>DATE ARRIVAL</th>
              <th>SERVICE FEE (RM)</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td data-label="TRACKING NUMBER"><?= htmlspecialchars($foundParcel['tracking_number'], ENT_QUOTES, 'UTF-8') ?></td>
              <td data-label="DATE ARRIVAL"><?= htmlspecialchars($foundParcel['date_arrival'], ENT_QUOTES, 'UTF-8') ?></td>
              <td data-label="SERVICE FEE (RM)"><?= htmlspecialchars($foundParcel['service_fee'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="pg-back-search">
        <a href="track.php" class="pg-link-muted">Track another parcel</a>
      </div>
    </section>
  <?php else: ?>
    <section class="pg-search-section">
      <h1 class="pg-track-title">TRACK YOUR PARCEL NOW!</h1>

      <form method="POST" action="" class="pg-search-pill" novalidate>
        <span class="pg-search-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="7"/>
            <line x1="16.5" y1="16.5" x2="21" y2="21"/>
          </svg>
        </span>
        <span class="pg-search-divider" aria-hidden="true"></span>
        <input
          type="text"
          name="tracking_number"
          value="<?= htmlspecialchars($trackingNumber, ENT_QUOTES, 'UTF-8') ?>"
          placeholder="Paste tracking number here...."
          aria-label="Paste tracking number here"
        />
        <button type="submit" class="pg-search-btn">Search</button>
      </form>

      <p class="pg-reminder">Reminder your parcel will appear once it is registered into the system.</p>

      <?php if ($errorMsg !== null): ?>
        <div class="pg-alert pg-alert-error" role="status"><?= $errorMsg ?></div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../views/user/footer.php'; ?>