<?php require_once __DIR__ . '/../../../app/config/app.php';
$page = 'profile';
$title = 'Profile';
$css = ['admin.css'];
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
      <a class="sb active" href="profile.php">Profile</a>
      <a class="sb" href="admin_roles.php">Admin &amp; Role</a>
      <a class="sb" href="audit_log.php">Audit Log</a>
      <a class="sb" href="general.php">General Settings</a>
  </aside>
  <main class="content">
    <div class="profile">
      <div class="avatar" aria-hidden="true">&#128100;</div>
      <a href="#" class="photo-link">Change profile photo</a>
      <label class="field"><input type="text" placeholder="User ID" aria-label="User ID"><span aria-hidden="true">&#128100;</span></label>
      <label class="field"><input type="text" placeholder="Full Name" aria-label="Full Name"><span aria-hidden="true">&#129706;</span></label>
      <label class="field"><input type="tel" placeholder="Phone Number" aria-label="Phone Number"><span aria-hidden="true">&#128222;</span></label>
      <label class="field"><input type="email" placeholder="Email" aria-label="Email"><span aria-hidden="true">&#9993;</span></label>
      <label class="field"><input type="password" placeholder="Change Password" aria-label="Change Password"><span aria-hidden="true">&#128274;</span></label>
    </div>
  </main>
</div>
  <?php require_once ROOT . '/views/admin/footer.php';?>
</body>
</html>