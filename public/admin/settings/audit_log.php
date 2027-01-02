<?php require_once __DIR__ . '/../../../app/config/app.php';
$page = 'audit_log';
$title = 'Audit-Log';
$css = ['admin.css', 'profile.css'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <?php require_once ROOT . '/views/shared/head.php';?>
  <script src="<?= BASE_URL ?>/assets/js/audit-log.js" defer></script>
</head>

<body>
<?php require_once ROOT . '/views/admin/header.php';?>

<div class="settings">
  <aside class="side">
    <h2>Settings</h2>
      <a class="sb" href="profile.php">Profile</a>
      <a class="sb" href="admin_roles.php">Admin &amp; Role</a>
      <a class="sb active" href="audit_log.php">Audit Log</a>
      <a class="sb" href="general.php">General Settings</a>
      <a class="sb sb-logout" href="../../logout.php" ><strong>Logout</strong></a>
  </aside>
  <main class="content">
    <div class="page-head">
    <h1 class="title">AUDIT LOG</h1>
    <div class="filters">
      <label class="fl"><span class="flabel">Filter user:</span>
        <select id="role" aria-label="Filter by role">
          <option>All Users</option><option>Student</option><option>Staff</option><option>Admin</option>
        </select></label>
      <label class="fl"><span class="flabel">Sort by:</span>
        <select id="order" aria-label="Sort order">
          <option>Recently Added</option><option>Earliest Added</option>
        </select></label>
    </div>
    </div>
    <div id="logs"></div>
  </main>
</div>

  <?php require_once ROOT . '/views/admin/footer.php';?>

</body>
</html>