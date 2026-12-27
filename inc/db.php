<?php
// ============================================================
// inc/db.php — Tek Merkezden MySQL PDO Bağlantısı
// ============================================================

$dbHost      = 'localhost';
$dbAdi       = 'questboard_db';
$dbKullanici = 'root';
$dbSifre     = '';

$dsn = "mysql:host={$dbHost};dbname={$dbAdi};charset=utf8mb4";

$pdoSecenekler = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbKullanici, $dbSifre, $pdoSecenekler);
    $GLOBALS['pdo'] = $pdo;
} catch (PDOException $e) {
    if (!headers_sent()) {
        http_response_code(500);
    }

    $ajaxIstegiMi = (
        basename($_SERVER['PHP_SELF'] ?? '') === 'ajax.php'
        || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    );

    if ($ajaxIstegiMi) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'basarili'  => false,
            'mesaj'     => 'Veritabanı bağlantısı kurulamadı. Lütfen daha sonra tekrar deneyin.',
            'mesaj_tur' => 'hata',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>Bağlantı Hatası — QuestBoard</title></head>';
    echo '<body style="font-family:sans-serif;padding:2rem;background:#f7f7f7;color:#1f2937;">';
    echo '<div style="max-width:560px;margin:2rem auto;padding:1.5rem;background:#fff;border:1px solid #fecaca;border-radius:12px;">';
    echo '<h2 style="margin-top:0;color:#b91c1c;">Veritabanı Bağlantı Hatası</h2>';
    echo '<p>Şu anda veritabanına bağlanılamıyor. Lütfen MySQL servisinin çalıştığından emin olup daha sonra tekrar deneyiniz.</p>';
    echo '</div></body></html>';
    exit;
}

if (!function_exists('gorevleriVeritabanindanGetir')) {
    /**
     * gorevleriVeritabanindanGetir — Aktif kullanıcıya ait görev kayıtlarını MySQL'den sıralı biçimde çeker
     */
    function gorevleriVeritabanindanGetir(?PDO $baglanti = null, ?int $kullaniciId = null): array {
        $db = $baglanti ?? ($GLOBALS['pdo'] ?? null);
        if (!$db instanceof PDO) {
            return [];
        }

        $uid = $kullaniciId ?? (function_exists('aktifKullaniciId') ? aktifKullaniciId() : (int)($_SESSION['kullanici_id'] ?? 0));
        if ($uid <= 0) {
            return [];
        }

        try {
            $stmt = $db->prepare('SELECT * FROM gorevler WHERE kullanici_id = ? ORDER BY ana_hedef DESC, id DESC');
            $stmt->execute([$uid]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }
}
