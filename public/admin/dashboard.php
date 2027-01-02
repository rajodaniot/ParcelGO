<?php require_once __DIR__ . '/../../app/config/app.php';
require_once ROOT . '/app/modules/parcels.php';
$page = 'dashboard';
$title = 'Dashboard';
$css = ['admin.css', 'dashboard.css'];

$parcels   = load_parcels($conn);
$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$weekStart = date('Y-m-d', strtotime('monday this week'));
$countToday = $countWeek = $countMonth = $collectedToday = $collectedYesterday = 0;

$months = [];   // last 5 months
for ($i = 4; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = 0;

foreach ($parcels as $p) {
    $arrived = $p['arrival_date'];
    $month   = substr($arrived, 0, 7);
    if ($arrived === $today) $countToday++;
    if ($arrived >= $weekStart && $arrived <= $today) $countWeek++;
    if ($month === date('Y-m')) $countMonth++;
    if (isset($months[$month])) $months[$month]++;
    if (substr($p['collected_at'], 0, 10) === $today) $collectedToday++;
    if (substr($p['collected_at'], 0, 10) === $yesterday) $collectedYesterday++;
}
$max = max(10, (int) ceil(max($months) / 10) * 10);

$roles = ['Student' => 0, 'Staff' => 0, 'Admin' => 0];
$result = $conn->query('SELECT role, COUNT(*) AS total FROM user GROUP BY role');
while ($result && $row = $result->fetch_assoc()) $roles[ucfirst(strtolower($row['role']))] = (int) $row['total'];
$users = array_sum($roles);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php require_once ROOT . '/views/shared/head.php';?>
  <script src="<?= BASE_URL ?>/assets/js/dashboard.js" defer></script>
</head>

<body>
<?php require_once ROOT . '/views/admin/header.php';?>

<main class="page dashboard">
  <h1 class="dash-title">DASHBOARD</h1>

  <section class="card chart-card pie-card" aria-labelledby="pie-title">
    <h3 id="pie-title">USERS BY ROLE</h3>
    <div class="pie-wrap">
      <div class="pie <?= $users ? '' : 'is-empty' ?>"
           style="width:185px; height:185px; border-radius:50%; background-color:#dde2f0; background-image:<?= $users ? "conic-gradient(#ff5fb0 0 $a%, #35539f $a% $s%, #b48fe0 $s% 100%)" : 'none' ?>;"
           role="img" aria-label="Pie chart of users by role"></div>
      <span class="pill staff">Staff = <?= $roles['Staff'] ?></span>
      <span class="pill admin">Admin = <?= $roles['Admin'] ?></span>
      <span class="pill student">Student = <?= $roles['Student'] ?></span>
      <p class="user-count">USER COUNT : <?= $users ?></p>
    </div>
  </section>

  <section class="card chart-card bar-card" aria-labelledby="bar-title">
    <h3 id="bar-title">MONTHLY STATISTICS</h3>
    <svg class="bar-chart" viewBox="0 0 300 190" role="img" aria-label="Bar chart of parcels for the last five months">
      <text x="4" y="12" class="tick">Parcel Count</text>
      <line class="axis" x1="40" y1="160" x2="40" y2="26"/>
      <polygon class="arrow" points="36,31 40,22 44,31"/>
      <line class="axis" x1="40" y1="160" x2="280" y2="160"/>
      <polygon class="arrow" points="274,156 284,160 274,164"/>
      <text class="tick" x="34" y="63" text-anchor="end"><?= $max ?></text>
      <text class="tick" x="34" y="113" text-anchor="end"><?= $max / 2 ?></text>
      <?php $x = 66; foreach ($months as $month => $total): $h = $total / $max * 100; ?>
        <rect x="<?= $x - 12 ?>" y="<?= 160 - $h ?>" width="24" height="<?= $h ?>" fill="#6b7bb5"/>
        <text class="tick" x="<?= $x ?>" y="174" text-anchor="middle"><?= date('M', strtotime($month . '-01')) ?></text>
      <?php $x += 45; endforeach; ?>
      <?php if (!array_sum($months)): ?><text class="empty-text" x="165" y="100" text-anchor="middle">No parcel data yet</text><?php endif; ?>
      <text class="tick" x="298" y="176" text-anchor="end">Month</text>
    </svg>
  </section>

  <div class="side-cards">
    <section class="card collected" aria-label="Collected today">
      <h3>COLLECTED TODAY</h3>
      <p class="big" id="collected-today"><?= $collectedToday ?></p>
      <p class="yesterday">Yesterday : <span id="collected-yesterday"><?= $collectedYesterday ?></span></p>
    </section>
    <section class="card report" aria-label="Generate report">
      <h3>GENERATE<br>REPORT</h3>
      <button type="button" class="report-btn" id="export-report">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>
        EXPORT
      </button>
    </section>
  </div>

  <div class="counts" aria-label="Parcel counts">
    <section class="card count-card"><h3>PARCEL COUNT</h3><p class="count-num" id="count-total"><?= count($parcels) ?></p></section>
    <section class="card count-card"><h3>TODAY</h3><p class="count-num" id="count-today"><?= $countToday ?></p></section>
    <section class="card count-card"><h3>THIS WEEK</h3><p class="count-num" id="count-week"><?= $countWeek ?></p></section>
    <section class="card count-card"><h3>THIS MONTH</h3><p class="count-num" id="count-month"><?= $countMonth ?></p></section>
  </div>

  <a class="register-tile" href="register.php" aria-label="Register Parcel">
    <span class="register-tile-label">REGISTER PARCEL</span>
    <span class="register-tile-plus">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" aria-hidden="true"><path d="M12 4v16M4 12h16"/></svg>
    </span>
  </a>
</main>

<?php require_once ROOT . '/views/admin/footer.php';?>
</body>
</html>