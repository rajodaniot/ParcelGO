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

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('Invalid request.');

    $profile['fullname'] = $name  = trim($_POST['fullname'] ?? '');
    $profile['phone_no'] = $phone = trim($_POST['phone_no'] ?? '');
    $profile['email']    = $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Check the photo, if one was chosen (JPG or PNG, 2 MB at most)
    $file = $_FILES['photo'] ?? null;
    $hasPhoto = $file && $file['error'] !== UPLOAD_ERR_NO_FILE;
    $ext = null;
    if ($hasPhoto && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 2 * 1024 * 1024) {
        $info = getimagesize($file['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$info['mime'] ?? ''] ?? null;
    }

    if ($name === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please fill in your name, phone number and a valid email.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($hasPhoto && !$ext) {
        $error = 'Photo must be a JPG or PNG, 2 MB at most.';
    } else {
        try {
            $stmt = $conn->prepare('UPDATE user SET fullname = ?, phone_no = ?, email = ? WHERE user_id = ?');
            $stmt->bind_param('sssi', $name, $phone, $email, $userId);
            if (!$stmt->execute()) throw new Exception();

            if ($password !== '') {   // change the password only if one was typed
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE user SET password = ? WHERE user_id = ?');
                $stmt->bind_param('si', $hash, $userId);
                if (!$stmt->execute()) throw new Exception();
            }
            if ($hasPhoto) {
                $folder = ROOT . '/assets/img/profiles/';
                if (!is_dir($folder)) mkdir($folder, 0755, true);
                $newName = bin2hex(random_bytes(16)) . '.' . $ext;   // never keep the uploaded name
                if (!move_uploaded_file($file['tmp_name'], $folder . $newName)) throw new Exception();

                $stmt = $conn->prepare('UPDATE user SET photo = ? WHERE user_id = ?');
                $stmt->bind_param('si', $newName, $userId);
                if (!$stmt->execute()) throw new Exception();
                if ($profile['photo']) @unlink($folder . $profile['photo']);   // remove the old one
            }
            header('Location: profile.php?saved=1');
            exit;
        } catch (Exception $ex) {
            $error = 'Could not save. The email may already be in use.';
        }
    }
}

$page = 'profile';
$title = 'Edit Profile';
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
      <a class="sb sb-logout" href="../../logout.php" style="background: #c63b3b; color: #ffffff; border-color: #b62727;"><strong>Logout</strong></a>
  </aside>

  <main class="content">
    <form class="profile" method="post" enctype="multipart/form-data">
      <?php if ($profile['photo']): ?>
        <img src="<?= BASE_URL ?>/assets/img/profiles/<?= e($profile['photo']) ?>" alt="Profile photo" style="width:130px;height:130px;border-radius:50%;object-fit:cover">
      <?php else: ?>
        <div class="avatar" aria-hidden="true">&#128100;</div>
      <?php endif; ?>

      <h2>Edit Profile</h2>
      <?php if ($error): ?><p role="alert" style="color:#c0392b"><?= e($error) ?></p><?php endif; ?>
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

      <label class="photo-link">Change profile photo
        <input type="file" name="photo" accept="image/jpeg,image/png">
      </label>
      
      
      <div class="pg-fields">
        <label class="pg-field">
          <span class="pg-field-label">&#128100; Full Name</span>
          <input type="text" name="fullname" value="<?= e($profile['fullname']) ?>" maxlength="100" required>
        </label>
        <label class="pg-field">
          <span class="pg-field-label">&#128222; Phone Number</span>
          <input type="tel" name="phone_no" value="<?= e($profile['phone_no']) ?>" maxlength="15" required>
        </label>
        <label class="pg-field">
          <span class="pg-field-label">&#9993; Email</span>
          <input type="email" name="email" value="<?= e($profile['email']) ?>" maxlength="100" required>
        </label>
        <label class="pg-field">
          <span class="pg-field-label">&#128274; New Password</span>
          <input type="password" name="password" placeholder="Leave blank to keep current" autocomplete="new-password">
        </label>
      </div>

      <button type="submit" class="btn-export" style="margin-top:18px">Save</button>
      <a href="profile.php" class="photo-link">Cancel</a>
    </form>
  </main>
</div>

<?php require_once ROOT . '/views/admin/footer.php';?>
</body>
</html>