<?php
// ============================================================
//  SGFS — Middleware de autenticación
//  Ubicación: config/auth.php
// ============================================================

function auth_requerir_login(): void {
    if (empty($_SESSION['usuario_id'])) {
        header('Location: index.php?action=mostrar_login');
        exit();
    }
}

function auth_requerir_admin(): void {
    if (($_SESSION['rol'] ?? '') !== 'admin') {
        header('Location: index.php?action=acceso_denegado');
        exit();
    }
}

function auth_requerir_rol(string ...$roles): void {
    if (!in_array($_SESSION['rol'] ?? '', $roles, true)) {
        header('Location: index.php?action=acceso_denegado');
        exit();
    }
}

function auth_es_admin(): bool {
    return ($_SESSION['rol'] ?? '') === 'admin';
}

function auth_es_coordinador(): bool {
    return ($_SESSION['rol'] ?? '') === 'coordinador';
}

function auth_usuario_id(): int {
    return (int)($_SESSION['usuario_id'] ?? 0);
}

function auth_nombre(): string {
    return $_SESSION['nombre'] ?? 'Usuario';
}

function auth_rol(): string {
    return $_SESSION['rol'] ?? '';
}