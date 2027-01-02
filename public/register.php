<?php
session_start();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../app/config/db.php';

$errorMsg = '';
$old = [
    'username'  => '',
    'fullname'  => '',
    'matric_no' => '',
    'phone'     => '',
    'email'     => '',
    'gender'    => '',
    'role'      => 'student',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $old['username']  = trim((string)($_POST['username'] ?? ''));
    $password         = (string)($_POST['password'] ?? '');
    $old['fullname']  = trim((string)($_POST['fullname'] ?? ''));
    $old['matric_no'] = trim((string)($_POST['matric_no'] ?? ''));
    $old['phone']     = trim((string)($_POST['phone'] ?? ''));
    $old['email']     = trim((string)($_POST['email'] ?? ''));
    $old['gender']    = trim((string)($_POST['gender'] ?? ''));
    $old['role']      = trim((string)($_POST['role'] ?? 'student'));
    $adminKey         = (string)($_POST['admin_key'] ?? '');

    $expectedAdminKey = 'PARCELGO_ADMIN_2026';

    if (
        $old['username'] === '' || $password === '' ||
        $old['fullname'] === '' || $old['phone'] === '' ||
        $old['email'] === '' || $old['gender'] === ''
    ) {
        $errorMsg = 'Please fill in all required fields.';
    } elseif (
        $old['role'] === 'admin' &&
        !hash_equals($expectedAdminKey, $adminKey)
    ) {
        $errorMsg = 'Invalid Admin Key for Hub Admin registration.';
    } else {
        $username = $old['username'];
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $fullname = $old['fullname'];
        $matricStaffId = $old['matric_no'] !== '' ? $old['matric_no'] : null;
        $phone = $old['phone'];
        $email = $old['email'];
        $gender = $old['gender'];
        $role = in_array($old['role'], ['student', 'staff', 'admin'], true)
            ? $old['role']
            : 'student';

        $stmt = null;

        try {
            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO `user`
                    (username, password, fullname, matric_staff_id, phone_no, email, gender, role)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );

            mysqli_stmt_bind_param(
                $stmt,
                'ssssssss',
                $username,
                $hashedPassword,
                $fullname,
                $matricStaffId,
                $phone,
                $email,
                $gender,
                $role
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['flash_success'] = 'Account created! Please sign in.';
            header('Location: signin.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            if ($stmt instanceof mysqli_stmt) {
                mysqli_stmt_close($stmt);
            }

            if ((int)$e->getCode() === 1062) {
                $errorMsg = 'Username, email, or matric number is already registered.';
            } else {
                error_log('Account registration failed: ' . $e->getMessage());
                $errorMsg = 'Unable to create the account right now.';
            }
        }
    }
}

$copyrightYear = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParcelGO - Account Details</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <header class="navbar">
        <a href="index.php" class="postuah-logo" aria-label="POS TUAH Home">
            <img src="../image/logo.png" alt="POS TUAH - ParcelGO" class="postuah-logo-img">
            <span class="brand-logo-text">
                <span class="brand-logo-name">PARCEL<span class="brand-logo-go">GO</span></span>
                <span class="brand-logo-tagline">CAMPUS PARCEL SYSTEM</span>
            </span>
        </a>

        <nav>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php#track-section">Track</a></li>
                <li><a href="#">History</a></li>
                <li><a href="#">About</a></li>
            </ul>
        </nav>
    </header>

    <main class="hero-section">
        <section class="form-card register-card">
            <h1 class="form-title">Account Details</h1>

            <?php if ($errorMsg !== ''): ?>
                <p class="details-notice is-error"><?= htmlspecialchars($errorMsg) ?></p>
            <?php endif; ?>

            <form id="registerForm" action="register.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="reg-username">&#128100; Username:</label>
                        <input type="text" id="reg-username" name="username" class="form-control" value="<?= htmlspecialchars($old['username']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="reg-password">&#128273; Password:</label>
                        <input type="password" id="reg-password" name="password" class="form-control" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="fullname">&#127380; Full Name:</label>
                    <input type="text" id="fullname" name="fullname" class="form-control" value="<?= htmlspecialchars($old['fullname']) ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="matric_no">&#128179; Matric Number:</label>
                        <input type="text" id="matric_no" name="matric_no" class="form-control" value="<?= htmlspecialchars($old['matric_no']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">&#128222; Phone Number:</label>
                        <input type="tel" id="phone" name="phone" class="form-control" value="<?= htmlspecialchars($old['phone']) ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">&#9993; Email:</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($old['email']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Gender:</label>
                        <div class="radio-group">
                            <label class="radio-label">
                                <input type="radio" name="gender" value="Male" <?= $old['gender'] === 'Male' ? 'checked' : '' ?> required> Male
                            </label>
                            <label class="radio-label">
                                <input type="radio" name="gender" value="Female" <?= $old['gender'] === 'Female' ? 'checked' : '' ?>> Female
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>&#128101; Role</label>
                    <div class="radio-group">
                        <label class="radio-label">
                            <input type="radio" name="role" value="student" <?= $old['role'] === 'student' ? 'checked' : '' ?>> Student
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="role" value="staff" <?= $old['role'] === 'staff' ? 'checked' : '' ?>> Staff
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="role" value="admin" <?= $old['role'] === 'admin' ? 'checked' : '' ?>> Hub Admin
                        </label>

                        <span class="admin-key-inline">
                            <label for="admin_key">Admin Key:</label>
                            <input type="password" id="admin_key" name="admin_key" class="admin-key-input">
                        </span>
                    </div>
                </div>

                <div class="form-footer-row">
                    <button type="submit" name="register" class="btn-submit">Save</button>
                </div>
            </form>
        </section>
    </main>

    <button type="button" class="chatbot-btn" title="Help">&#127911;</button>

    
    <?php
    include "../views/user/footer.php"; ?>
</body>
</html>