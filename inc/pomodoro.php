<?php
// ============================================================
// inc/pomodoro.php — Çalışma Alanları & Sıkı Pomodoro Modülü
// ============================================================

if (!defined('POMODORO_GUNLUK_LIMIT')) {
    define('POMODORO_GUNLUK_LIMIT', 4);
}
if (!defined('POMODORO_VARSAYILAN_SURE')) {
    define('POMODORO_VARSAYILAN_SURE', 1200);
}
if (!defined('POMODORO_TEST_SURE')) {
    define('POMODORO_TEST_SURE', 10);
}
if (!defined('POMODORO_ODUL_PUAN')) {
    define('POMODORO_ODUL_PUAN', 30);
}
if (!defined('POMODORO_ODUL_ELMAS')) {
    define('POMODORO_ODUL_ELMAS', 20);
}

/**
 * calismaAlanlariGetir — Duolingo tarzı 3'lü çalışma alanı listesi
 */
function calismaAlanlariGetir() {
    return [
        'gorevler' => [
            'ikon'     => '📋',
            'ad'       => 'Görevler',
            'etiket'   => 'Görevler',
            'sayfa'    => 'liste.php',
            'aciklama' => 'Görev planla ve kanıtla',
        ],
        'rutinler' => [
            'ikon'     => '🔁',
            'ad'       => 'Alışkanlıklar',
            'etiket'   => 'Alışkanlıklar',
            'sayfa'    => 'rutinler.php',
            'aciklama' => 'Günlük zinciri koru',
        ],
        'pomodoro' => [
            'ikon'     => '🍅',
            'ad'       => 'Pomodoro',
            'etiket'   => 'Pomodoro',
            'sayfa'    => 'pomodoro.php',
            'aciklama' => '20 dk sıkı odak modu',
        ],
    ];
}

/**
 * aktifCalismaAlaniBelirle — Aktif sayfa veya oturuma göre çalışma alanını belirler
 */
function aktifCalismaAlaniBelirle($aktifSayfa = null) {
    $sayfa = $aktifSayfa ?: basename($_SERVER['PHP_SELF'] ?? 'index.php');
    $alanlar = calismaAlanlariGetir();

    if ($sayfa === 'ekle.php') {
        $tur = $_GET['tur'] ?? (isset($_POST['ekle_rutin']) ? 'rutin' : 'gorev');
        if ($tur === 'rutin') {
            $_SESSION['aktif_alan'] = 'rutinler';
            return 'rutinler';
        }
        $_SESSION['aktif_alan'] = 'gorevler';
        return 'gorevler';
    }
    if (in_array($sayfa, ['liste.php', 'duzenle.php'], true)) {
        $_SESSION['aktif_alan'] = 'gorevler';
        return 'gorevler';
    }
    if ($sayfa === 'rutinler.php') {
        $_SESSION['aktif_alan'] = 'rutinler';
        return 'rutinler';
    }
    if ($sayfa === 'pomodoro.php') {
        $_SESSION['aktif_alan'] = 'pomodoro';
        return 'pomodoro';
    }

    $secili = $_SESSION['aktif_alan'] ?? 'gorevler';
    if (!isset($alanlar[$secili])) {
        $secili = 'gorevler';
        $_SESSION['aktif_alan'] = $secili;
    }
    return $secili;
}

/**
 * pomodoroGunlukKontrolEt — Gün değişiminde günlük Pomodoro sayacını sıfırlar
 */
function pomodoroGunlukKontrolEt() {
    $bugun = efektifBugunTarihi();
    if (($_SESSION['pomodoro_tarih'] ?? '') !== $bugun) {
        $_SESSION['pomodoro_tarih'] = $bugun;
        $_SESSION['pomodoro_bugun_tamamlanan'] = 0;
    }
    if (!isset($_SESSION['pomodoro_bugun_tamamlanan'])) {
        $_SESSION['pomodoro_bugun_tamamlanan'] = 0;
    }
    if (!isset($_SESSION['pomodoro_toplam'])) {
        $_SESSION['pomodoro_toplam'] = 0;
    }
    if (!array_key_exists('aktif_pomodoro', $_SESSION)) {
        $_SESSION['aktif_pomodoro'] = null;
    }
}

/**
 * pomodoroGecerliSurelerGetir — İzin verilen odak sürelerini (saniye) döndürür
 */
function pomodoroGecerliSurelerGetir() {
    $sureler = [POMODORO_VARSAYILAN_SURE];
    if (defined('GELISTIRICI_MODU') && GELISTIRICI_MODU === true) {
        $sureler[] = POMODORO_TEST_SURE;
    }
    return $sureler;
}

/**
 * pomodoroSureGecerliMi — Seçilen sürenin sunucuda geçerli olup olmadığını kontrol eder
 */
function pomodoroSureGecerliMi($sure) {
    return in_array((int)$sure, pomodoroGecerliSurelerGetir(), true);
}

/**
 * pomodoroBaslatIslem — Sunucu tarafında sıkı Pomodoro oturumu başlatır
 */
function pomodoroBaslatIslem($sure, $etiket = '', $gorevId = '') {
    pomodoroGunlukKontrolEt();
    $sureInt = (int)$sure;

    if (!pomodoroSureGecerliMi($sureInt)) {
        return [
            'basarili'  => false,
            'mesaj'     => 'Geçersiz odak süresi seçildi.',
            'mesaj_tur' => 'hata',
            'ses'       => null,
        ];
    }

    $temizEtiket = trim((string)$etiket);
    if ($temizEtiket !== '') {
        $temizEtiket = function_exists('mb_substr')
            ? mb_substr($temizEtiket, 0, 80, 'UTF-8')
            : substr($temizEtiket, 0, 80);
    }

    $bagliGorevId = '';
    $gorevId = trim((string)$gorevId);
    $dogrulanmisGorevId = filter_var($gorevId, FILTER_VALIDATE_INT);
    $db = $GLOBALS['pdo'] ?? null;
    $aktifUid = function_exists('aktifKullaniciId') ? aktifKullaniciId() : 0;
    if ($dogrulanmisGorevId !== false && $dogrulanmisGorevId > 0 && $aktifUid > 0 && $db instanceof PDO) {
        try {
            $secStmt = $db->prepare('SELECT id, baslik FROM gorevler WHERE id = ? AND kullanici_id = ?');
            $secStmt->execute([$dogrulanmisGorevId, $aktifUid]);
            $g = $secStmt->fetch();
            if ($g) {
                $bagliGorevId = (string)$g['id'];
                if ($temizEtiket === '' && !empty($g['baslik'])) {
                    $temizEtiket = function_exists('mb_substr')
                        ? mb_substr((string)$g['baslik'], 0, 80, 'UTF-8')
                        : substr((string)$g['baslik'], 0, 80);
                }
            }
        } catch (PDOException $e) {
            $bagliGorevId = '';
        }
    }

    $oturum = [
        'baslangic' => time(),
        'sure'      => $sureInt,
        'etiket'    => $temizEtiket,
        'gorev_id'  => $bagliGorevId,
    ];
    $_SESSION['aktif_pomodoro'] = $oturum;

    $bugunTamamlanan = (int)($_SESSION['pomodoro_bugun_tamamlanan'] ?? 0);
    $odulluMu = ($bugunTamamlanan < POMODORO_GUNLUK_LIMIT);

    return [
        'basarili'       => true,
        'mesaj'          => '',
        'mesaj_tur'      => 'bilgi',
        'ses'            => null,
        'aktif_pomodoro' => $oturum,
        'odullu_mu'      => $odulluMu,
    ];
}

/**
 * pomodoroIptalIslem — Aktif Pomodoro oturumunu 0 ödülle iptal eder
 */
function pomodoroIptalIslem($sebep = 'kullanici') {
    pomodoroGunlukKontrolEt();
    $_SESSION['aktif_pomodoro'] = null;

    $sebepTemiz = ($sebep === 'sekme_degisti') ? 'sekme_degisti' : 'kullanici';
    $mesaj = ($sebepTemiz === 'sekme_degisti')
        ? 'Ekrandan ayrıldığın için odak oturumu iptal edildi. Ödül kazanılamadı.'
        : 'Odak oturumu iptal edildi (0 Puan, 0 💎).';

    return [
        'basarili'        => true,
        'iptal'           => true,
        'sebep'           => $sebepTemiz,
        'kazanilan_puan'  => 0,
        'kazanilan_elmas' => 0,
        'mesaj'           => $mesaj,
        'mesaj_tur'       => 'hata',
        'ses'             => null,
    ];
}

/**
 * pomodoroTamamlaIslem — Sunucu saatine göre süreyi doğrular ve ödülü işler
 */
function pomodoroTamamlaIslem() {
    pomodoroGunlukKontrolEt();

    if (empty($_SESSION['aktif_pomodoro']) || !is_array($_SESSION['aktif_pomodoro'])) {
        return [
            'basarili'  => false,
            'mesaj'     => 'Aktif bir Pomodoro oturumu bulunamadı!',
            'mesaj_tur' => 'hata',
            'ses'       => null,
        ];
    }

    $baslangic = (int)($_SESSION['aktif_pomodoro']['baslangic'] ?? 0);
    $sure      = (int)($_SESSION['aktif_pomodoro']['sure'] ?? POMODORO_VARSAYILAN_SURE);
    $etiket    = (string)($_SESSION['aktif_pomodoro']['etiket'] ?? '');
    $gorevId   = (string)($_SESSION['aktif_pomodoro']['gorev_id'] ?? '');

    if ((time() - $baslangic) < ($sure - 3)) {
        return [
            'basarili'  => false,
            'mesaj'     => 'Süre henüz dolmadı!',
            'mesaj_tur' => 'hata',
            'ses'       => null,
        ];
    }

    $_SESSION['aktif_pomodoro'] = null;

    $eklenenDakika = ($sure === POMODORO_TEST_SURE) ? 1 : max(1, intdiv($sure, 60));
    $yeniOdakDakika = 0;
    $bagliGorevBaslik = '';
    $bagliGorevDurum = '';
    $bagliGorevKategori = '';
    $dogrulanmisGorevId = filter_var($gorevId, FILTER_VALIDATE_INT);
    $db = $GLOBALS['pdo'] ?? null;
    $aktifUid = function_exists('aktifKullaniciId') ? aktifKullaniciId() : 0;
    if ($dogrulanmisGorevId !== false && $dogrulanmisGorevId > 0 && $aktifUid > 0 && $db instanceof PDO) {
        try {
            $secStmt = $db->prepare('SELECT * FROM gorevler WHERE id = ? AND kullanici_id = ?');
            $secStmt->execute([$dogrulanmisGorevId, $aktifUid]);
            $g = $secStmt->fetch();
            if ($g) {
                $yeniOdakDakika = max(0, (int)($g['odak_dakika'] ?? 0)) + $eklenenDakika;
                $guncelleStmt = $db->prepare('UPDATE gorevler SET odak_dakika = ? WHERE id = ? AND kullanici_id = ?');
                $guncelleStmt->execute([$yeniOdakDakika, $dogrulanmisGorevId, $aktifUid]);

                $bagliGorevBaslik = (string)($g['baslik'] ?? '');
                $bagliGorevDurum = (string)($g['durum'] ?? '');
                $bagliGorevKategori = (string)($g['kategori'] ?? 'Genel');
                if (function_exists('gorevleriVeritabanindanGetir')) {
                    $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($db);
                }
            } else {
                $eklenenDakika = 0;
            }
        } catch (PDOException $e) {
            $eklenenDakika = 0;
        }
    } else {
        $eklenenDakika = 0;
    }
    $gorevTamamlanabilir = ($bagliGorevBaslik !== '' && $bagliGorevDurum !== 'Tamamlandı');
    $etkinBaslik = ($bagliGorevBaslik !== '') ? $bagliGorevBaslik : (($etiket !== '') ? $etiket : 'Pomodoro Oturumu');

    $oncekiTamamlanan = (int)($_SESSION['pomodoro_bugun_tamamlanan'] ?? 0);
    $_SESSION['pomodoro_bugun_tamamlanan'] = $oncekiTamamlanan + 1;
    $_SESSION['pomodoro_toplam'] = (int)($_SESSION['pomodoro_toplam'] ?? 0) + 1;

    if (!isset($_SESSION['kullanici']) || !is_array($_SESSION['kullanici'])) {
        $_SESSION['kullanici'] = ['odak_jetonu' => 0];
    }

    if ($oncekiTamamlanan < POMODORO_GUNLUK_LIMIT) {
        $kazanilanPuan = POMODORO_ODUL_PUAN;
        $kazanilanXP   = POMODORO_ODUL_PUAN;
        $kazanilanElmas = POMODORO_ODUL_ELMAS;
        $kazanilanJeton = 1;
        $boostKullanildi = false;

        if (($_SESSION['xp_boost_kalan'] ?? 0) > 0) {
            $kazanilanPuan *= 2;
            $kazanilanXP *= 2;
            $_SESSION['xp_boost_kalan']--;
            $boostKullanildi = true;
        }

        $_SESSION['haftalik_puan'] = (int)($_SESSION['haftalik_puan'] ?? 0) + $kazanilanPuan;
        $_SESSION['bugun_puan']    = max(0, (int)($_SESSION['bugun_puan'] ?? 0)) + $kazanilanPuan;
        $_SESSION['toplam_xp']     = (int)($_SESSION['toplam_xp'] ?? 0) + $kazanilanXP;
        $_SESSION['elmas']         = (int)($_SESSION['elmas'] ?? 0) + $kazanilanElmas;
        $_SESSION['kullanici']['odak_jetonu'] = max(0, (int)($_SESSION['kullanici']['odak_jetonu'] ?? 0)) + $kazanilanJeton;

        if ($bagliGorevKategori !== '' && function_exists('yetenekGelisimEkle')) {
            yetenekGelisimEkle($bagliGorevKategori, 25, 0, $eklenenDakika);
        }

        $yeniRozetler = rozetKontrolEt($_SESSION);
        $boostMetni = $boostKullanildi ? ' (2x Boost!)' : '';
        $etiketEki = ($etiket !== '') ? ' [' . $etiket . ']' : '';
        $odakEki = ($eklenenDakika > 0) ? ' (+' . $eklenenDakika . ' dk göreve eklendi)' : '';
        $rozetEki = '';
        if (!empty($yeniRozetler)) {
            $rozetIsimleri = [];
            foreach ($yeniRozetler as $r) {
                $rozetIsimleri[] = $r['ikon'] . ' ' . $r['isim'];
            }
            $rozetEki = ' | Yeni Rozet: ' . implode(', ', $rozetIsimleri);
        }

        return [
            'basarili'             => true,
            'odul_verildi'         => true,
            'kazanilan_puan'       => $kazanilanPuan,
            'kazanilan_elmas'      => $kazanilanElmas,
            'kazanilan_jeton'      => $kazanilanJeton,
            'odak_jetonu'          => (int)$_SESSION['kullanici']['odak_jetonu'],
            'gorev_id'             => $gorevId,
            'gorev_baslik'         => $bagliGorevBaslik,
            'etkin_baslik'         => $etkinBaslik,
            'gorev_tamamlanabilir' => $gorevTamamlanabilir,
            'eklenen_dakika'       => $eklenenDakika,
            'odak_dakika'          => $yeniOdakDakika,
            'mesaj'                => 'Odak tamamlandı!' . $etiketEki . $odakEki . ' +' . $kazanilanPuan . ' Puan' . $boostMetni . ', +' . $kazanilanElmas . ' 💎 ve +1 🪙 Odak Jetonu kazandın!' . $rozetEki,
            'mesaj_tur'            => 'basari',
            'ses'                  => 'levelup',
        ];
    }

    if ($bagliGorevKategori !== '' && function_exists('yetenekGelisimEkle')) {
        yetenekGelisimEkle($bagliGorevKategori, 0, 0, $eklenenDakika);
    }

    $odakEki = ($eklenenDakika > 0) ? ' (+' . $eklenenDakika . ' dk göreve eklendi).' : '.';
    return [
        'basarili'             => true,
        'odul_verildi'         => false,
        'kazanilan_puan'       => 0,
        'kazanilan_elmas'      => 0,
        'kazanilan_jeton'      => 0,
        'odak_jetonu'          => max(0, (int)($_SESSION['kullanici']['odak_jetonu'] ?? 0)),
        'gorev_id'             => $gorevId,
        'gorev_baslik'         => $bagliGorevBaslik,
        'etkin_baslik'         => $etkinBaslik,
        'gorev_tamamlanabilir' => $gorevTamamlanabilir,
        'eklenen_dakika'       => $eklenenDakika,
        'odak_dakika'          => $yeniOdakDakika,
        'mesaj'                => 'Odak oturumu tamamlandı' . $odakEki . ' Günlük ödül sınırı (' . POMODORO_GUNLUK_LIMIT . '/' . POMODORO_GUNLUK_LIMIT . ') dolduğu için 0 Puan, 0 💎 ve 0 🪙 eklendi.',
        'mesaj_tur'            => 'bilgi',
        'ses'                  => 'levelup',
    ];
}
