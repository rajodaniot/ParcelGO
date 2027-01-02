<?php

require_once __DIR__ . '/../../app/config/app.php';

$page = $page ?? '';
$A = BASE_URL . '/public/admin/';
$home = $A . 'dashboard.php';   
$logo = BASE_URL . '/assets/img/logo.png';   
$settingsPages = [
    'profile'     => ['settings/profile.php',     'Profile'],
    'admin_roles' => ['settings/admin_roles.php', 'Admin &amp; Roles'],
    'audit_log'   => ['settings/audit_log.php',   'Audit Log'],
    'general'     => ['settings/general.php',     'General Settings'],
];

$inSettings = isset($settingsPages[$page]);

?>
<header class="navbar">
  <a class="logo brand-lockup" href="<?= $home ?>" title="Go to Home" aria-label="ParcelGO, Campus Parcel System, go to Home">
    <img class="brand-icon" src="<?= $logo ?>" alt="">
    <span class="brand-text">
      <span class="brand-name">PARCEL<span class="go">GO</span></span>
      <span class="brand-sub">CAMPUS PARCEL SYSTEM</span>
    </span>
  </a>

  <input type="checkbox" id="menu-toggle" class="menu-toggle" aria-label="Open menu">
  <label for="menu-toggle" class="burger" aria-hidden="true">&#9776;</label>

  <nav class="nav-links">
    <ul>
      <li><a<?= $page === 'dashboard' ? ' class="here"' : '' ?> href="<?= $home ?>">Home</a></li>
      <li>
        <details class="dd">
          <summary>Parcel <span class="chev">&#9660;</span></summary>
          <div class="dd-menu">
            <a href="<?= $A ?>register.php">Register Parcel</a>
            <a href="<?= $A ?>list.php">Parcel List</a>
            <a href="<?= $A ?>collection.php">Parcel Collection</a>
          </div>
        </details>
      </li>

      <li><a<?= $page === 'users' ? ' class="here"' : '' ?> href="<?= $A ?>users.php">User</a></li>
     
      <li class="m-only">
        <details class="dd"<?= $inSettings ? ' open' : '' ?>>
          <summary<?= $inSettings ? ' class="here"' : '' ?>>Settings <span class="chev">&#9660;</span></summary>
          <div class="dd-menu">
            <?php foreach ($settingsPages as $key => [$file, $label]): ?>
              <a href="<?= $A . $file ?>"<?= $page === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
          </div>
        </details>
      </li>

      <li class="gear-li"><a class="gear" href="<?= $A ?>settings/profile.php" aria-label="Settings">&#9881;</a></li>

    </ul>
  </nav>
</header>