<?php
// Settings sidebar. The page sets $page first (see header.php)
$A = BASE_URL . '/public/admin/';
$items = [
    'profile'     => ['settings/profile.php',     'Profile'],
    'admin_roles' => ['settings/admin_roles.php', 'Admin &amp; Role'],
    'audit_log'   => ['settings/audit_log.php',   'Audit Log'],
    'general'     => ['settings/general.php',     'General Settings'],
];
?>
<aside class="side">
  <h2>Settings</h2>
  <?php foreach ($items as $key => [$file, $label]): ?>
    <a class="sb<?= $page === $key ? ' active' : '' ?>" href="<?= $A . $file ?>"><?= $label ?></a>
  <?php endforeach; ?>
</aside>