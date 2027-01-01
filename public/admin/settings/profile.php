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
      <?php if ($profile['photo']): ?>
        <img src="<?= BASE_URL ?>/assets/img/profiles/<?= e($profile['photo']) ?>" alt="Profile photo" style="width:130px;height:130px;border-radius:50%;object-fit:cover">
      <?php else: ?>
        <div class="avatar" aria-hidden="true">&#128100;</div>
      <?php endif; ?>
      <h2><?= e($profile['fullname']) ?></h2>
      <p><?= e($profile['role']) ?></p>
      <?php if (isset($_GET['saved'])): ?><p role="status">Profile saved.</p><?php endif; ?>

      <label class="field"><input type="text" value="User ID: <?= e($profile['user_id']) ?>" aria-label="User ID" readonly></label>
      <label class="field"><input type="text" value="<?= e($profile['fullname']) ?>" aria-label="Full Name" readonly></label>
      <label class="field"><input type="text" value="<?= e($profile['phone_no']) ?>" aria-label="Phone Number" readonly></label>
      <label class="field"><input type="text" value="<?= e($profile['email']) ?>" aria-label="Email" readonly></label>

      <a class="btn-export" href="profile_edit.php" style="display:inline-block;margin-top:18px;text-decoration:none">Edit Profile</a>
    </div>
  </main>
</div>

<?php require_once ROOT . '/views/admin/footer.php';?>
</body>
</html>