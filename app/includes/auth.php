<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin(): void
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: /ParcelGO/public/signin.php");
        exit();
    }
}

function requireRole(array $allowedRoles): void
{
    requireLogin();

    $userRole = $_SESSION['role'] ?? '';
    if (!in_array($userRole, $allowedRoles, true)) {
        http_response_code(403);
        die("Akses ditolak: Anda tidak mempunyai kebenaran untuk halaman ini.");
    }
}

function logoutUser(): void
{
    $_SESSION = [];
    session_destroy();
    header("Location: /ParcelGO/public/signin.php");
    exit();
}