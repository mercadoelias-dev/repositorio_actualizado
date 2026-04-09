<?php
function h($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function flash($msg){ if(!isset($_SESSION)) session_start(); $_SESSION['flash']=$msg; }
function get_flash(){ if(!isset($_SESSION)) session_start(); $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m; }

// Generar token CSRF
function csrf_token() {
    if(!isset($_SESSION)) session_start();
    if(!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validar token CSRF
function csrf_verify() {
    if(!isset($_SESSION)) session_start();
    $token = $_POST['csrf_token'] ?? '';
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// Campo CSRF para formularios
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="'.csrf_token().'">';
}

// ── Notificaciones ────────────────────────────────────────────────────────────

function crearNotificacion($pdo, $usuario_id, $mensaje, $url = null) {
    $stmt = $pdo->prepare("INSERT INTO notificaciones (usuario_id, mensaje, url) VALUES (?,?,?)");
    $stmt->execute([$usuario_id, $mensaje, $url]);
}

function getNotificaciones($pdo, $usuario_id) {
    $stmt = $pdo->prepare("SELECT * FROM notificaciones WHERE usuario_id = ? ORDER BY fecha DESC LIMIT 20");
    $stmt->execute([$usuario_id]);
    return $stmt->fetchAll();
}

function contarNoLeidas($pdo, $usuario_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notificaciones WHERE usuario_id = ? AND leida = 0");
    $stmt->execute([$usuario_id]);
    return (int)$stmt->fetchColumn();
}

function marcarTodasLeidas($pdo, $usuario_id) {
    $stmt = $pdo->prepare("UPDATE notificaciones SET leida = 1 WHERE usuario_id = ?");
    $stmt->execute([$usuario_id]);
}

