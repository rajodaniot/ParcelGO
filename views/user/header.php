<?php
$assetPrefix = $assetPrefix ?? '../../assets/';
$homeHref = $homeHref ?? 'homepageUser.php';

if (!isset($activePage)) {
    $currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $activePage = in_array($currentPage, ['tracking.php', 'tracklist.php'], true)
        ? 'track'
        : 'home';
}

$navItems = [
    'home'    => ['Home', $homeHref],
    'track'   => ['Track', 'tracking.php'],
    'history' => ['History', '#'],
    'about'   => ['About', '#'],
];
?>

<header class="navbar">
    <a href="<?= htmlspecialchars($homeHref, ENT_QUOTES, 'UTF-8') ?>"
       class="postuah-logo"
       aria-label="ParcelGO Home">
        <img
            src="<?= htmlspecialchars($assetPrefix, ENT_QUOTES, 'UTF-8') ?>img/logo.png"
            alt="ParcelGO"
            class="postuah-logo-img">
        <span class="brand-logo-text">
            <span class="brand-logo-name">PARCEL<span class="brand-logo-go">GO</span></span>
            <span class="brand-logo-tagline">CAMPUS PARCEL SYSTEM</span>
        </span>
    </a>

    <nav aria-label="Main navigation">
        <ul class="nav-links">
            <?php foreach ($navItems as $key => [$label, $href]): ?>
                <li>
                    <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
                       <?= $activePage === $key ? 'class="active" aria-current="page"' : '' ?>>
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</header>