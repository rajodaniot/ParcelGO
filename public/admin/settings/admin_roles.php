<?php require_once __DIR__ . '/../../../app/config/app.php';
$page = 'admin_roles';
$title = 'Admin-Roles';
$css = ['admin.css', 'profile.css'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <?php require_once ROOT . '/views/shared/head.php';?>
</head>

<body>
<?php require_once ROOT . '/views/admin/header.php';?>

<div class="settings">
  <aside class="side">
    <h2>Settings</h2>
      <a class="sb" href="profile.php">Profile</a>
      <a class="sb active" href="admin_roles.php">Admin &amp; Role</a>
      <a class="sb" href="audit_log.php">Audit Log</a>
      <a class="sb" href="general.php">General Settings</a>
      <a class="sb sb-logout" href="../../logout.php" ><strong>Logout</strong></a>
  </aside>
  <main class="content">
    <h1 class="title">ADMIN &amp; ROLE</h1>
    <div class="card tbl-wrap">
      <table class="tbl">
        <thead>
          <tr><th>USER ID</th><th>NAME</th><th>ROLE</th><th>PERMISSION</th><th>ACTION</th></tr>
        </thead>
        <tbody>
          <tr><td colspan="5" class="empty">No admins registered yet.</td></tr>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php require_once ROOT . '/views/admin/footer.php';?>

</body>
</html>