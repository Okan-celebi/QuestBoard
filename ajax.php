<?php
// ============================================================
// ajax.php — Merkezi AJAX JSON Yönlendiricisi (Yalnızca POST)
// ============================================================
if (!defined('QB_AJAX_GIRIS')) {
    define('QB_AJAX_GIRIS', true);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/inc/db.php';
require_once 'functions.php';
girisZorunlu(true);
varsayilanVerileriYukle();

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (!function_exists('jsonYanit')) {
    function jsonYanit($veri, $durumKodu = 200) {
        if (!headers_sent() && $durumKodu !== 200) {
            http_response_code($durumKodu);
        }
        echo json_encode($veri, JSON_UNESCAPED_UNICODE);
        if (!defined('QB_AJAX_TEST')) {
            exit;
        }
        return;
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonYanit([
        'basarili'  => false,
        'mesaj'     => 'Yalnızca POST istekleri kabul edilir.',
        'mesaj_tur' => 'hata',
        'ses'       => null,
        'ozet'      => canliOzetOlustur(),
    ], 405);
    return;
}

if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
    jsonYanit([
        'basarili'  => false,
        'mesaj'     => 'Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.',
        'mesaj_tur' => 'hata',
        'ses'       => null,
    ], 403);
    return;
}

$islem = trim($_POST['islem'] ?? '');

$ajaxRotalari = [
    // Görevler
    'gorev_tamamla'         => 'gorevler.php',
    'gorev_durum'           => 'gorevler.php',
    'gorev_sil'             => 'gorevler.php',
    'gorev_hizli_ekle'      => 'gorevler.php',
    'gorev_kanitli_tamamla' => 'gorevler.php',
    'gorev_kurbaga_sec'     => 'gorevler.php',
    'gorev_ertele'          => 'gorevler.php',

    // Rutinler & Bırakma Sayaçları
    'rutin_tamamla'         => 'rutinler.php',
    'rutin_dondur'          => 'rutinler.php',
    'rutin_ekle'            => 'rutinler.php',
    'rutin_sil'             => 'rutinler.php',
    'birakma_ekle'          => 'rutinler.php',
    'birakma_boz'           => 'rutinler.php',
    'birakma_sil'           => 'rutinler.php',

    // Mağaza, Ödüller & Sandıklar
    'magaza_satin_al'       => 'magaza.php',
    'iksir_aktiflestir'     => 'magaza.php',
    'kisisel_odul_ekle'     => 'magaza.php',
    'kisisel_odul_al'       => 'magaza.php',
    'kisisel_odul_sil'      => 'magaza.php',
    'jeton_bozdur'          => 'magaza.php',
    'surpriz_kutu_ac'       => 'magaza.php',

    // Pomodoro
    'pomodoro_baslat'       => 'pomodoro.php',
    'pomodoro_iptal'        => 'pomodoro.php',
    'pomodoro_tamamla'      => 'pomodoro.php',

    // Sistem, Challenge & Ayarlar
    'challenge_odul_al'     => 'sistem.php',
    'challenge_bonus_al'    => 'sistem.php',
    'ayar_kaydet'           => 'sistem.php',
    'kategori_ekle'         => 'sistem.php',
    'kapanis_notu_kaydet'   => 'sistem.php',
];

if (!isset($ajaxRotalari[$islem])) {
    jsonYanit([
        'basarili'  => false,
        'mesaj'     => 'Geçersiz AJAX işlemi.',
        'mesaj_tur' => 'hata',
        'ses'       => null,
        'ozet'      => canliOzetOlustur(),
    ], 400);
    return;
}

require __DIR__ . '/inc/ajax/' . $ajaxRotalari[$islem];
return;
