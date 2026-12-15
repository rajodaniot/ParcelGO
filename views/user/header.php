<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? 'ParcelGO — Track your parcel';
$activeNav = $activeNav ?? 'home';
$assetBase = $assetBase ?? '../../assets';
$userBase  = $userBase ?? '.';
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="<?= htmlspecialchars($assetBase, ENT_QUOTES, 'UTF-8') ?>/css/indexstyle.css" />
</head>
<body>
  <header class="pg-header">
    <div class="pg-nav-inner">
      <a href="<?= htmlspecialchars($userBase, ENT_QUOTES, 'UTF-8') ?>/index.php" class="pg-brand">PARCELGO</a>
      <nav class="pg-nav-links" aria-label="Primary Navigation">
        <a href="<?= htmlspecialchars($userBase, ENT_QUOTES, 'UTF-8') ?>/index.php" class="<?= $activeNav === 'home' ? 'is-active' : '' ?>">Home</a>
        <a href="<?= htmlspecialchars($userBase, ENT_QUOTES, 'UTF-8') ?>/track.php" class="<?= $activeNav === 'track' ? 'is-active-pill' : '' ?>">Track</a>
        <a href="<?= htmlspecialchars($userBase, ENT_QUOTES, 'UTF-8') ?>/history.php" class="<?= $activeNav === 'history' ? 'is-active' : '' ?>">History</a>
        <a href="<?= htmlspecialchars($userBase, ENT_QUOTES, 'UTF-8') ?>/about.php" class="<?= $activeNav === 'about' ? 'is-active' : '' ?>">About</a>
      </nav>
    </div>
  </header>

  <div class="pg-canvas">
    <div class="pg-subbar">
      <?php if ($isLoggedIn || $activeNav === 'track'): ?>
        <a href="<?= htmlspecialchars($userBase, ENT_QUOTES, 'UTF-8') ?>/profile.php" class="pg-avatar-btn" aria-label="User Profile">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="12" cy="8" r="4"/>
            <path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>
          </svg>
        </a>
      <?php else: ?>
        <a href="<?= htmlspecialchars($userBase, ENT_QUOTES, 'UTF-8') ?>/login.php" class="pg-top-signin">Sign In</a>
      <?php endif; ?>
    </div>