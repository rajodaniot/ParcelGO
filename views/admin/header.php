<?php
$activePage = $activePage ?? '';
$homeHref = $homeHref ?? '../index.html';
$assetPrefix = $assetPrefix ?? '../../';
?>
<header class="navbar">
    <a href="<?= htmlspecialchars($homeHref) ?>" class="postuah-logo" aria-label="ParcelGO Home">
        <img src="<?= htmlspecialchars($assetPrefix) ?>image/logo.png" alt="POS TUAH - ParcelGO" class="postuah-logo-img">
        <strong class="brand-logo-text">
            <strong class="brand-logo-name">PARCEL<strong class="brand-logo-go">GO</strong></strong>
            <small class="brand-logo-tagline">CAMPUS PARCEL SYSTEM</small>
        </strong>
    </a>

    <nav class="admin-nav" aria-label="Main Navigation">
        <ul class="admin-nav-links">
            <li>
                <a href="<?= htmlspecialchars($homeHref) ?>" class="admin-nav-item <?= $activePage === 'home' ? 'is-active' : '' ?>">Home</a>
            </li>

            <li class="nav-dropdown">
                <button type="button" class="admin-nav-item nav-dropdown-toggle <?= in_array($activePage, ['register', 'list', 'collection'], true) ? 'is-active' : '' ?>" aria-expanded="false">
                    Parcel <strong class="caret">&#9662;</strong>
                </button>
                <ul class="nav-dropdown-menu">
                    <li><a href="register.php" class="<?= $activePage === 'register' ? 'is-sub-active' : '' ?>">Register Parcel</a></li>
                    <li><a href="list.php" class="<?= $activePage === 'list' ? 'is-sub-active' : '' ?>">Parcel List</a></li>
                    <li><a href="collection.php" class="<?= $activePage === 'collection' ? 'is-sub-active' : '' ?>">Parcel Collection</a></li>
                </ul>
            </li>

            <li><a href="#" class="admin-nav-item <?= $activePage === 'user' ? 'is-active' : '' ?>">User</a></li>
            <li>
                <a href="#" class="admin-settings-btn" title="Settings" aria-label="Settings">&#9881;</a>
            </li>
        </ul>
    </nav>
</header>