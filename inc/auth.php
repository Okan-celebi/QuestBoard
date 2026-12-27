<?php
// ============================================================
// inc/auth.php — Oturum Kimlik Doğrulama, Erişim Kilidi & CSRF HTML
// ============================================================

/**
 * girisYapmisMi — Aktif oturumda doğrulanmış kullanıcı olup olmadığını kontrol eder
 */
function girisYapmisMi(): bool
{
    return !empty($_SESSION['kullanici_id']) && (int)$_SESSION['kullanici_id'] > 0;
}

/**
 * aktifKullaniciId — Oturumdaki kullanıcının kimliğini döndürür (giriş yoksa 0)
 */
function aktifKullaniciId(): int
{
    return girisYapmisMi() ? (int)$_SESSION['kullanici_id'] : 0;
}

/**
 * girisZorunlu — Giriş yapılmamışsa AJAX isteklerinde 401 JSON, sayfalarda giris.php yönlendirmesi yapar
 */
function girisZorunlu(bool $ajaxMi = false): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (girisYapmisMi()) {
        return;
    }

    if ($ajaxMi) {
        if (!headers_sent()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'basarili'  => false,
            'mesaj'     => 'Bu işlem için giriş yapmanız gerekiyor.',
            'mesaj_tur' => 'hata',
            'yonlendir' => 'giris.php',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!headers_sent()) {
        header('Location: giris.php');
    }
    exit;
}

/**
 * csrfAlaniHtml — HTML formları için gizli CSRF token input'u üretir
 */
function csrfAlaniHtml(): string
{
    $token = function_exists('csrfTokenAl') ? csrfTokenAl() : '';
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars((string)$token, ENT_QUOTES, 'UTF-8') . '">';
}
