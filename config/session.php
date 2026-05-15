<?php
// ============================================================
// config/session.php — Gestion centralisée des sessions
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function requireLogin(string $redirectTo = '../index.php'): void {
    if (!isLoggedIn()) {
        header('Location: ' . $redirectTo);
        exit;
    }
}

function requireRole(string $role, string $redirectTo = '../index.php'): void {
    requireLogin($redirectTo);
    if ($_SESSION['user_role'] !== $role) {
        header('Location: ' . $redirectTo);
        exit;
    }
}

function requireRoles(array $roles, string $redirectTo = '../index.php'): void {
    requireLogin($redirectTo);
    if (!in_array($_SESSION['user_role'], $roles)) {
        header('Location: ' . $redirectTo);
        exit;
    }
}

function currentUser(): array {
    return [
        'id'     => $_SESSION['user_id']   ?? null,
        'nom'    => $_SESSION['user_nom']   ?? '',
        'prenom' => $_SESSION['user_prenom']?? '',
        'role'   => $_SESSION['user_role']  ?? '',
        'table'  => $_SESSION['user_table'] ?? '',
    ];
}

function flashSet(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flashGet(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
