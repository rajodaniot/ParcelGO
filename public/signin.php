<?php
session_start();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../app/config/db.php';

$errorMsg = '';
$successMsg = '';
$rawReturnTo = $_GET['return'] ?? $_POST['return'] ?? '';
$returnTo = is_string($rawReturnTo)
    && preg_match('/^admin\/details\.php\?id=[1-9][0-9]*&edit=1$/D', $rawReturnTo)
    ? $rawReturnTo
    : '';

if (!empty($_SESSION['flash_success'])) {
    $successMsg = (string)$_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

if (!empty($_SESSION['flash_error'])) {
    $errorMsg = (string)$_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $stmt = null;

    try {
        $stmt = $conn->prepare(
            'SELECT user_id, username, password, fullname, role
             FROM `user`
             WHERE username = ?
             LIMIT 1'
        );
        $stmt->bind_param('s', $username);
        $stmt->execute();

        $matchedUser = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();

        if ($matchedUser && password_verify($password, $matchedUser['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int)$matchedUser['user_id'];
            $_SESSION['user'] = [
                'id'       => (int)$matchedUser['user_id'],
                'username' => $matchedUser['username'],
                'fullname' => $matchedUser['fullname'],
                'role'     => $matchedUser['role'],
            ];

            if ($matchedUser['role'] === 'admin') {
                header('Location: ' . ($returnTo !== '' ? $returnTo : 'admin/dashboard.php'));
            } else {
                header('Location: user/homepageUser.php');
            }
            exit;
        }

        $errorMsg = 'Invalid username or password.';
    } catch (mysqli_sql_exception $e) {
        if ($stmt instanceof mysqli_stmt) {
            $stmt->close();
        }

        error_log('Sign-in failed: ' . $e->getMessage());
        $errorMsg = 'Unable to sign in right now.';
    }
}

$copyrightYear = date('Y');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParcelGO - Sign In</title>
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
        <section class="form-card signin-card">
            <h1 class="form-title">SIGN IN</h1>

            <?php if ($successMsg !== ''): ?>
                <p class="details-notice is-success"><?= htmlspecialchars($successMsg) ?></p>
            <?php endif; ?>

            <?php if ($errorMsg !== ''): ?>
                <p class="details-notice is-error"><?= htmlspecialchars($errorMsg) ?></p>
            <?php endif; ?>

            <form action="signin.php" method="POST">
                <?php if ($returnTo !== ''): ?>
                    <input type="hidden" name="return" value="<?= htmlspecialchars($returnTo, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label for="username">&#128100; Username:</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">&#128273; Password:</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        required
                    >
                </div>

                <button type="submit" name="login" class="btn-submit">Sign In</button>
            </form>

            <a href="register.php" class="register-link">Don't have an account yet? Register Now!</a>
        </section>
    </main>

    <button type="button" class="chatbot-btn" title="Help">&#127911;</button>

    <?php
    include "../views/user/footer.php"; ?>
</body>
</html>