<?php require_once __DIR__ . '/../../../app/config/app.php';
require_once __DIR__ . '/../../../app/config/db.php';   // gives $conn
if (session_status() === PHP_SESSION_NONE) session_start();

// TEMPORARY: uses user 1 until login is ready. Then redirect to login instead.
$userId = $_SESSION['user_id'] ?? 1;

$stmt = $conn->prepare('SELECT user_id, fullname, phone_no, email, role, photo FROM user WHERE user_id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
if (!$profile) die('User not found. Add a user in phpMyAdmin first.');

$page = 'profile';
$title = 'Profile';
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
      <a class="sb active" href="profile.php">Profile</a>
      <a class="sb" href="admin_roles.php">Admin &amp; Role</a>
      <a class="sb" href="audit_log.php">Audit Log</a>
      <a class="sb" href="general.php">General Settings</a>
      <a class="sb sb-logout" href="../../logout.php"><strong>Logout</strong></a>
  </aside>
  <main class="content">
    <div class="profile">
      <?php if ($profile['photo']): ?>
        <img class="profile-photo" src="<?= BASE_URL ?>/assets/img/profiles/<?= e($profile['photo']) ?>" alt="Profile photo">
      <?php else: ?>
        <div class="avatar" aria-hidden="true">&#128100;</div>
      <?php endif; ?>
      <h2 class="profile-name"><?= e($profile['fullname']) ?></h2>
      <p class="profile-role"><?= e($profile['role']) ?></p>
      <?php if (isset($_GET['saved'])): ?><p class="profile-notice" role="status">Profile saved.</p><?php endif; ?>

      <!-- Each box: the value on the left, the label + icon at the right end of the box -->
      <div class="pg-fields">
        <label class="pg-field">
          <span class="pg-field-label">&#127380; User ID</span>
          <input type="text" value="<?= e($profile['user_id']) ?>" readonly>
        </label>
        <label class="pg-field">
          <span class="pg-field-label">&#128100; Full Name</span>
          <input type="text" value="<?= e($profile['fullname']) ?>" readonly>
        </label>
        <label class="pg-field">
          <span class="pg-field-label">&#128222; Phone Number</span>
          <input type="text" value="<?= e($profile['phone_no']) ?>" readonly>
         </label>
        <label class="pg-field">
          <span class="pg-field-label">&#9993; Email</span>
          <input type="text" value="<?= e($profile['email']) ?>" readonly>
        </label>
      </div>

      <a class="pg-edit-btn" href="profile_edit.php">Edit Profile</a>
    </div>
  </main>
</div>

<?php require_once ROOT . '/views/admin/footer.php';?>
</body>
</html>