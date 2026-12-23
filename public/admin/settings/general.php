<?php require_once __DIR__ . '/../../../app/config/app.php';
$page = 'general';
$title = 'General';
$css = ['admin.css'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <?php require_once ROOT . '/views/shared/head.php';?>
  <script src="<?= BASE_URL ?>/assets/js/general-settings.js" defer></script>
</head>

<body>
<?php require_once ROOT . '/views/admin/header.php';?>

<div class="settings">
  <aside class="side">
    <h2>Settings</h2>
      <a class="sb" href="profile.php">Profile</a>
      <a class="sb" href="admin_roles.php">Admin &amp; Role</a>
      <a class="sb" href="audit_log.php">Audit Log</a>
      <a class="sb active" href="general.php">General Settings</a>
  </aside>
  <main class="content">
    <div class="card about">
      <div class="logo-box"><img src="../../../assets/img/logo.png" alt="ParcelGO logo"></div>
      <div><h3>ParcelGO: UTeM Parcel Web Tracker</h3><small>Contact Info : dev@gmail.com</small></div>
    </div>
    <div class="card row" style="margin-bottom:34px">
      <h3>Appearance</h3>
      <select id="theme" aria-label="Appearance"><option>Light Mode</option><option>Dark Mode</option></select>
    </div>
    <div class="card">
      <div class="row"><h3>Data Export</h3><button class="btn-export" id="export">&#11015; EXPORT</button></div>
      <div class="row"><h3>Backup Data</h3><button class="btn-icon" id="backup" aria-label="Backup data">&#9729;</button></div>
    </div>
  </main>
</div>

<?php require_once ROOT . '/views/admin/footer.php';?>
  
</body>
</html>