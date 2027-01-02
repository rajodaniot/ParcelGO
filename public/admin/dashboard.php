<?php 
require_once __DIR__ . '/../../app/config/app.php';
$page = 'dashboard';
$title = 'Dashboard';
$css = ['admin.css', 'dashboard.css'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <?php require_once __DIR__ . '/../../views/shared/head.php'; ?> <!--tukar -->
</head>

<body>

<?php require_once __DIR__ . '/../../views/admin/header.php'; ?><!--tukar -->

<main class="page dashboard">
  <h1 class="dash-title">DASHBOARD</h1>

  <!-- //Pie chart: users by role // -->
  <section class="card chart-card pie-card" aria-labelledby="pie-title">
    <h3 id="pie-title">MONTHLY STATISTICS</h3>
    <div class="pie-wrap">
      <div class="pie is-empty" style="--admin:4%; --student:67%" role="img" aria-label="Pie chart of users by role: students, staff and admin"></div>
      <span class="pill staff">Staff = 0</span>
      <span class="pill admin">Admin = 0</span>
      <span class="pill student">Student = 0</span>
      <p class="user-count">USER COUNT :0</p>
    </div>
  </section>

  <!-- //bar chart: parcels per month -->
  <section class="card chart-card bar-card" aria-labelledby="bar-title">
    <h3 id="bar-title">MONTHLY STATISTICS</h3>
    <svg class="bar-chart" viewBox="0 0 300 190" role="img" aria-label="Bar chart of parcels per month, June to October">
      <text x="4" y="12" class="tick">Parcel Count</text>
      <line class="axis" x1="40" y1="160" x2="40" y2="26"/>
      <polygon class="arrow" points="36,31 40,22 44,31"/>
      <line class="axis" x1="40" y1="160" x2="280" y2="160"/>
      <polygon class="arrow" points="274,156 284,160 274,164"/>
      <text class="tick" x="34" y="63" text-anchor="end">1000</text>
      <text class="tick" x="34" y="113" text-anchor="end">500</text>

      <text class="empty-text" x="165" y="100" text-anchor="middle">No parcel data yet</text>

      <text class="tick" x="66"  y="174" text-anchor="middle">Jun</text>
      <text class="tick" x="111" y="174" text-anchor="middle">Jul</text>
      <text class="tick" x="156" y="174" text-anchor="middle">Aug</text>
      <text class="tick" x="201" y="174" text-anchor="middle">Sep</text>
      <text class="tick" x="246" y="174" text-anchor="middle">Oct</text>
      <text class="tick" x="298" y="176" text-anchor="end">Month</text>
    </svg>
  </section>

  <!-- //Right column: Collected Today + Generate Report -->
  <div class="side-cards">
    <section class="card collected" aria-label="Collected today">
      <h3>COLLECTED TODAY</h3>
      <p class="big" id="collected-today">0</p>
      <p class="yesterday">Yesterday : <span id="collected-yesterday">0</span></p>
    </section>

    <section class="card report" aria-label="Generate report">
      <h3>GENERATE<br>REPORT</h3>
      
      <button type="button" class="report-btn" id="export-report">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>
        EXPORT
      </button>
    </section>
  </div>

  <!-- // Count cards // -->
  <div class="counts" aria-label="Parcel counts">
    <section class="card count-card"><h3>PARCEL COUNT</h3><p class="count-num" id="count-total">0</p></section>
    <section class="card count-card"><h3>TODAY</h3><p class="count-num" id="count-today">0</p></section>
    <section class="card count-card"><h3>THIS WEEK</h3><p class="count-num" id="count-week">0</p></section>
    <section class="card count-card"><h3>THIS MONTH</h3><p class="count-num" id="count-month">0</p></section>
  </div>

  <!-- // Register Parcel shortcut // -->
  <a class="register-tile" href="register.php" aria-label="Register Parcel">
    <span class="register-tile-label">REGISTER PARCEL</span>
    <span class="register-tile-plus">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" aria-hidden="true"><path d="M12 4v16M4 12h16"/></svg>
    </span>
  </a>
</main>

<?php require_once __DIR__ . '/../../views/admin/footer.php'; ?> <!-- tukar -->

</body>
</html>