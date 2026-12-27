<?php
// ============================================================
// cikis.php — Güvenli Çıkış (Yalnızca POST + Geçerli CSRF)
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'functions.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: liste.php');
    exit;
}

if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
    $_SESSION['mesaj'] = 'Güvenlik doğrulaması başarısız oldu. Çıkış işlemi reddedildi.';
    $_SESSION['mesaj_tur'] = 'hata';
    header('Location: liste.php');
    exit;
}

$_SESSION = [];
session_unset();

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool)$params['secure'],
        (bool)$params['httponly']
    );
}

if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

session_start();
session_regenerate_id(true);
$_SESSION['mesaj'] = 'Oturumunuz güvenli bir şekilde kapatıldı.';
$_SESSION['mesaj_tur'] = 'bilgi';

header('Location: giris.php');
exit;
