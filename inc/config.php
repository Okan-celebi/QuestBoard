<?php
// ============================================================
// inc/config.php — Uygulama Sabitleri ve CSRF Güvenlik Yardımcıları
// ============================================================

if (!defined('GELISTIRICI_MODU')) {
    define('GELISTIRICI_MODU', false);
}

if (!defined('POMODORO_GUNLUK_LIMIT')) {
    define('POMODORO_GUNLUK_LIMIT', 4);
}
if (!defined('GOREV_BEKLEME_SURESI')) {
    define('GOREV_BEKLEME_SURESI', GELISTIRICI_MODU ? 15 : 300);
}
if (!defined('GOREV_GUNLUK_ODUL_LIMIT')) {
    define('GOREV_GUNLUK_ODUL_LIMIT', 4);
}
if (!defined('RUTIN_GUNLUK_ODUL_LIMIT')) {
    define('RUTIN_GUNLUK_ODUL_LIMIT', 5);
}

/**
 * csrfTokenAl — Oturum için kalıcı CSRF token'ını üretir ve döndürür
 */
function csrfTokenAl() {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * csrfDogrula — İstekle gelen CSRF token'ını zamanlama saldırılarına karşı güvenli biçimde doğrular
 */
function csrfDogrula($token) {
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
