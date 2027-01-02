<?php

session_start();

$usersFile = __DIR__ . '/../storage/users.json';

function load_users(string $path): array {
    if (!file_exists($path)) {
        return [];
    }
    $decoded = json_decode((string)file_get_contents($path), true);
    return is_array($decoded) ? $decoded : [];
}

function save_users(string $path, array $users): void {
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    file_put_contents(
        $path,
        json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );
}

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

    // Tukar nilai ini mengikut konfigurasi projek kamu jika perlu
    $expectedAdminKey = 'PARCELGO_ADMIN_2026';

    if ($old['username'] === '' || $password === '' || $old['fullname'] === '' || $old['phone'] === '' || $old['email'] === '' || $old['gender'] === '') {
        $errorMsg = 'Please fill in all required fields.';
    } elseif ($old['role'] === 'admin' && !hash_equals($expectedAdminKey, $adminKey)) {
        $errorMsg = 'Invalid Admin Key for Hub Admin registration.';
    } else {
        $users = load_users($usersFile);
        $exists = false;
        foreach ($users as $u) {
            if (strcasecmp((string)($u['username'] ?? ''), $old['username']) === 0) {
                $exists = true;
                break;
            }
        }

        if ($exists) {
            $errorMsg = 'Username is already taken. Please choose another.';
        } else {
            $users[] = [
                'id'         => count($users) + 1,
                'username'   => $old['username'],
                'password'   => password_hash($password, PASSWORD_DEFAULT),
                'fullname'   => $old['fullname'],
                'matric_no'  => $old['matric_no'],
                'phone'      => $old['phone'],
                'email'      => $old['email'],
                'gender'     => $old['gender'],
                'role'       => in_array($old['role'], ['student', 'staff', 'admin'], true) ? $old['role'] : 'student',
                'created_at' => date('Y-m-d H:i:s'),
            ];
            save_users($usersFile, $users);

            $_SESSION['flash_success'] = 'Account created! Please sign in.';
            header('Location: signin.php');
            exit;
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
            <img src="../assets/img/logo.png" alt="POS TUAH - ParcelGO" class="postuah-logo-img">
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

    <footer class="footer">
        <img src="../assets/img/footer.jpg" alt="POS TUAH - ParcelGO" class="postuah-logo-img">

        <div class="footer-container">
            <div class="footer-brand">
                <a href="index.php" class="postuah-logo footer-brand-logo" aria-label="POS TUAH Home">
                    <img src="../assets/img/footer.jpg" alt="POS TUAH - ParcelGO" class="postuah-logo-img">
                    <span class="brand-logo-text">
                        <span class="brand-logo-name footer-logo-name">PARCEL<span class="brand-logo-go">GO</span></span>
                        <span class="brand-logo-tagline">CAMPUS PARCEL SYSTEM</span>
                    </span>
                </a>
                <p class="footer-desc">
                    Smart Campus Parcel Tracking &amp; Management System. Track your deliveries easily and securely.
                </p>
                <p id="visits" class="footer-visits"></p>
            </div>

            <div class="map-container">
                <h4>&#128205; Our location: Pusat Persatuan Pelajar, UTeM</h4>
                <iframe
                    title="Map showing the location of Pusat Persatuan Pelajar, UTeM"
                    class="footer-map"
                    loading="lazy"
                    src="https://www.openstreetmap.org/export/embed?bbox=102.31719732284547%2C2.3090704759438596%2C102.32064664363863%2C2.3111367784498515&amp;layer=mapnik&amp;marker=2.3101050218366495%2C102.31892198324203">
                </iframe>
                <p class="map-address">
                    Universiti Teknikal Malaysia Melaka,<br>
                    Pusat Persatuan Pelajar UTeM ,<br>
                    Hang Tuah Jaya, 76100 Durian Tunggal, Melaka.
                </p>
                <a
                    target="_blank"
                    rel="noopener"
                    class="map-link"
                    href="https://www.openstreetmap.org/?mlat=2.310105&amp;mlon=102.318922#map=19/2.310104/102.318922">
                    View larger map &rarr;
                </a>
            </div>

            <div class="footer-contact">
                <h3>&#128338; Latest Operating Hours</h3>
                <ul class="footer-list">
                    <li>Monday – Friday: 9:00 AM – 9:00 PM</li>
                    <li>Saturday &amp; Sunday: 2:00 PM – 6:00 PM</li>
                    <li>Public Holidays / University Holidays: Closed</li>
                </ul>

                <h3 class="footer-subheading">&#128179; Service Charge</h3>
                <ul class="footer-list">
                    <li>Only RM1 per parcel (flat rate).</li>
                    <li>Cashless payment only (DuitNow / eWallet).</li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?= htmlspecialchars($copyrightYear) ?> ParcelGO. All rights reserved.</p>
        </div>

        <script>
            const visitsEl = document.getElementById("visits");
            if (visitsEl) {
                const count = (Number(localStorage.getItem("visitCount")) || 0) + 1;
                localStorage.setItem("visitCount", count);
                visitsEl.textContent = "You have opened this page " + count + " time(s) in this browser.";
            }
        </script>
    </footer>
</body>
</html>