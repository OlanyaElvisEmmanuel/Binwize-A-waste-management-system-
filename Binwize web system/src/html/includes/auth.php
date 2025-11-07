<?php
// Session helpers for admin authentication

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_admin_login(): void
{
    if (empty($_SESSION['admin'])) {
        header('Location: /Binwize/src/html/index.php');
        exit();
    }
}

function current_admin(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function login_admin(array $admin): void
{
    $_SESSION['admin'] = $admin;
}

function logout_admin(): void
{
    $_SESSION['admin'] = null;
    unset($_SESSION['admin']);
    session_regenerate_id(true);
}

// ============ RESIDENT SESSION HELPERS ============
function require_resident_login(): void
{
    if (empty($_SESSION['resident'])) {
        header('Location: /Binwize/src/html/index.php');
        exit();
    }
}

function current_resident(): ?array
{
    return $_SESSION['resident'] ?? null;
}

function login_resident(array $resident): void
{
    $_SESSION['resident'] = $resident;
}

function logout_resident(): void
{
    $_SESSION['resident'] = null;
    unset($_SESSION['resident']);
    session_regenerate_id(true);
}

// ============ OFFICER SESSION HELPERS ============
function require_officer_login(): void
{
    if (empty($_SESSION['officer'])) {
        header('Location: /Binwize/src/html/index.php');
        exit();
    }
}

function current_officer(): ?array
{
    return $_SESSION['officer'] ?? null;
}

function login_officer(array $officer): void
{
    $_SESSION['officer'] = $officer;
}

function logout_officer(): void
{
    $_SESSION['officer'] = null;
    unset($_SESSION['officer']);
    session_regenerate_id(true);
}
