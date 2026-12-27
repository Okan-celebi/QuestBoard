<?php
// ============================================================
// inc/yardimcilar/gorevler.php — Görev İş Mantığı & PDO Senkronizasyonu
// ============================================================

/**
 * gorevAra — Görev dizisinde arama yapar
 */
function gorevAra($gorevler, $aramaMetni) {
    if (empty(trim($aramaMetni))) {
        return $gorevler;
    }

    $sonuclar = [];
    $aranan = mb_strtolower(trim($aramaMetni), 'UTF-8');

    foreach ($gorevler as $gorev) {
        $baslik = mb_strtolower($gorev['baslik'] ?? '', 'UTF-8');
        $detay  = mb_strtolower($gorev['detay'] ?? '', 'UTF-8');
        $kategori = mb_strtolower($gorev['kategori'] ?? '', 'UTF-8');

        if (mb_strpos($baslik, $aranan) !== false ||
            mb_strpos($detay, $aranan) !== false ||
            mb_strpos($kategori, $aranan) !== false) {
            $sonuclar[] = $gorev;
        }
    }

    return $sonuclar;
}

/**
 * gorevBulById — ID'ye göre görev bulur
 */
function gorevBulById($id, $gorevler) {
    if (!is_array($gorevler)) return null;
    foreach ($gorevler as $index => $gorev) {
        if ((string)($gorev['id'] ?? '') === (string)$id) {
            return ['index' => $index, 'gorev' => $gorev];
        }
    }
    return null;
}

/**
 * gorevKalanBeklemeSuresi — Görev ödülü için kalan bekleme süresini (sn) döndürür
 */
function gorevKalanBeklemeSuresi($gorev) {
    $olusturma = (int)($gorev['olusturma_zamani'] ?? 0);
    if ($olusturma <= 0 && !empty($gorev['olusturma_tarihi'])) {
        $parsed = strtotime((string)$gorev['olusturma_tarihi']);
        if ($parsed !== false) {
            $olusturma = $parsed;
        }
    }
    if ($olusturma <= 0) {
        return 0;
    }
    $gecen = time() - $olusturma;
    if ($gecen >= GOREV_BEKLEME_SURESI) {
        return 0;
    }
    return max(1, GOREV_BEKLEME_SURESI - $gecen);
}

/**
 * gorevTamamlamaIsle — Anti-cheat (bekleme süresi + günlük limit) kontrollü görev tamamlama
 */
function gorevTamamlamaIsle(&$gorev, $kanitliMi = false, $kanitNotu = '', $kanitGorsel = '') {
    odulLimitleriniKontrolEt();
    if (function_exists('gunlukChallengeKontrolEt')) {
        gunlukChallengeKontrolEt();
    }

    $gorev['durum'] = 'Tamamlandı';
    $gorev['tamamlanan_hafta'] = (int)($_SESSION['lig_hafta_no'] ?? 1);
    $gorev['tamamlanma_tarihi'] = efektifBugunTarihi();

    if ($kanitliMi) {
        $gorev['kanitli'] = true;
        $gorev['kanit_notu'] = $kanitNotu;
        $gorev['kanit_gorsel'] = $kanitGorsel;
        $_SESSION['bugun_kanitli_gorev'] = (int)($_SESSION['bugun_kanitli_gorev'] ?? 0) + 1;
    } else {
        $gorev['kanitli'] = false;
    }

    $kalanBekleme = gorevKalanBeklemeSuresi($gorev);
    if ($kalanBekleme > 0) {
        $gorev['xp'] = 0;
        $gorev['puan'] = 0;
        $gorev['elmas'] = 0;
        $gorev['odul_verildi'] = false;
        rozetKontrolEt($_SESSION);

        $sureMetni = beklemeSuresiFormatla(GOREV_BEKLEME_SURESI);
        return [
            'odul_verildi'    => false,
            'kazanilan_puan'  => 0,
            'kazanilan_elmas' => 0,
            'mesaj'           => 'Görev tamamlandı! Yeni eklenen görevlerde ödül için en az ' . $sureMetni . ' bekleme süresi gerekir (0 Puan, 0 💎).',
            'mesaj_tur'       => 'bilgi',
            'ses'             => null,
        ];
    }

    if ((int)($_SESSION['bugun_odullu_gorev'] ?? 0) >= GOREV_GUNLUK_ODUL_LIMIT) {
        $gorev['xp'] = 0;
        $gorev['puan'] = 0;
        $gorev['elmas'] = 0;
        $gorev['odul_verildi'] = false;
        rozetKontrolEt($_SESSION);

        return [
            'odul_verildi'    => false,
            'kazanilan_puan'  => 0,
            'kazanilan_elmas' => 0,
            'mesaj'           => 'Görev tamamlandı! Günlük ödül sınırına (' . GOREV_GUNLUK_ODUL_LIMIT . '/' . GOREV_GUNLUK_ODUL_LIMIT . ') ulaşıldı (0 Puan, 0 💎).',
            'mesaj_tur'       => 'bilgi',
            'ses'             => null,
        ];
    }

    $temelXP = 20;
    $temelPuan = haftalikPuanHesapla();
    $temelElmas = elmasHesapla();

    $boostKullanildi = false;
    if (($_SESSION['xp_boost_kalan'] ?? 0) > 0) {
        $temelXP *= 2;
        $temelPuan *= 2;
        $_SESSION['xp_boost_kalan']--;
        $boostKullanildi = true;
    }

    if ($kanitliMi) {
        $kazanilanXP = (int)ceil($temelXP * 1.25);
        $kazanilanPuan = (int)ceil($temelPuan * 1.25);
        $kazanilanElmas = (int)ceil($temelElmas * 1.25);
    } else {
        $kazanilanXP = $temelXP;
        $kazanilanPuan = $temelPuan;
        $kazanilanElmas = $temelElmas;
    }

    $kurbagaPuan = 0;
    $kurbagaElmas = 0;
    if (!empty($gorev['ana_hedef'])) {
        $kurbagaPuan = 10;
        $kurbagaElmas = 10;
    }

    $gecikmeGun = gorevGecikmeGunSayisi($gorev);
    $gecikmePuan = 0;
    $gecikmeElmas = 0;
    if ($gecikmeGun > 0) {
        $gecikmePuan = min(15, $gecikmeGun * 5);
        $gecikmeElmas = min(10, $gecikmeGun * 5);
    }

    $kazanilanXP += $kurbagaPuan + $gecikmePuan;
    $kazanilanPuan += $kurbagaPuan + $gecikmePuan;
    $kazanilanElmas += $kurbagaElmas + $gecikmeElmas;

    $gorev['xp'] = $kazanilanXP;
    $gorev['puan'] = $kazanilanPuan;
    $gorev['elmas'] = $kazanilanElmas;
    $gorev['odul_verildi'] = true;

    $ustalikPuan = !empty($gorev['ana_hedef']) ? 30 : 20;
    $gorev['ustalik_puan'] = $ustalikPuan;
    yetenekGelisimEkle((string)($gorev['kategori'] ?? 'Genel'), $ustalikPuan, 1, 0);

    $_SESSION['bugun_odullu_gorev'] = (int)($_SESSION['bugun_odullu_gorev'] ?? 0) + 1;
    $_SESSION['toplam_xp'] = (int)($_SESSION['toplam_xp'] ?? 0) + $kazanilanXP;
    $_SESSION['haftalik_puan'] = (int)($_SESSION['haftalik_puan'] ?? 0) + $kazanilanPuan;
    $_SESSION['bugun_puan'] = (int)($_SESSION['bugun_puan'] ?? 0) + $kazanilanPuan;
    $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + $kazanilanElmas;

    $yeniRozetler = rozetKontrolEt($_SESSION);
    $rozetEki = '';
    if (!empty($yeniRozetler)) {
        $rozetIsimleri = [];
        foreach ($yeniRozetler as $r) {
            $rozetIsimleri[] = $r['ikon'] . ' ' . $r['isim'];
        }
        $rozetEki = ' | Yeni Rozet: ' . implode(', ', $rozetIsimleri);
    }

    $ekstraParcalar = [];
    if ($kurbagaPuan > 0) {
        $ekstraParcalar[] = 'Ana Hedef +' . $kurbagaPuan . ' Puan/+' . $kurbagaElmas . ' 💎';
    }
    if ($gecikmePuan > 0) {
        $ekstraParcalar[] = 'Erteleme Kırma +' . $gecikmePuan . ' Puan/+' . $gecikmeElmas . ' 💎';
    }
    $ekstraEki = !empty($ekstraParcalar) ? ' (' . implode(' • ', $ekstraParcalar) . ')' : '';

    if ($kanitliMi) {
        $boostMetni = $boostKullanildi ? ' (2x Boost + %25 Kanıt Bonusu!)' : ' (+%25 Kanıt Bonusu!)';
        $mesaj = 'Görev kanıtla tamamlandı! +' . $kazanilanPuan . ' Puan ve +' . $kazanilanElmas . ' 💎 kazandın!' . $boostMetni . $ekstraEki . $rozetEki;
        $ses = 'levelup';
    } else {
        $boostMetni = $boostKullanildi ? ' (2x Boost!)' : '';
        $mesaj = 'Görev tamamlandı! +' . $kazanilanPuan . ' Puan' . $boostMetni . ' ve +' . $kazanilanElmas . ' 💎 kazandın!' . $ekstraEki . $rozetEki;
        $ses = (!empty($yeniRozetler) || $kurbagaPuan > 0) ? 'levelup' : 'basari';
    }

    return [
        'odul_verildi'    => true,
        'kazanilan_puan'  => $kazanilanPuan,
        'kazanilan_elmas' => $kazanilanElmas,
        'mesaj'           => $mesaj,
        'mesaj_tur'       => 'basari',
        'ses'             => $ses,
    ];
}

/**
 * gorevTamamlamaGeriAl — Görev geri alındığında veya silindiğinde ödül ve günlük sayacı düşer
 */
function gorevTamamlamaGeriAl(&$gorev, $siliniyorMu = false) {
    odulLimitleriniKontrolEt();

    $eskiPuan = (int)($gorev['puan'] ?? 0);
    $eskiXP = (int)($gorev['xp'] ?? $eskiPuan);
    $eskiElmas = (int)($gorev['elmas'] ?? 0);
    $mevcutHafta = (int)($_SESSION['lig_hafta_no'] ?? 1);
    $tamamlananHafta = (int)($gorev['tamamlanan_hafta'] ?? $mevcutHafta);

    $_SESSION['toplam_xp'] = max(0, (int)($_SESSION['toplam_xp'] ?? 0) - $eskiXP);
    $_SESSION['elmas'] = max(0, (int)($_SESSION['elmas'] ?? 0) - $eskiElmas);
    if ($tamamlananHafta === $mevcutHafta) {
        $_SESSION['haftalik_puan'] = max(0, (int)($_SESSION['haftalik_puan'] ?? 0) - $eskiPuan);
    }
    if (($gorev['tamamlanma_tarihi'] ?? '') === efektifBugunTarihi()) {
        $_SESSION['bugun_puan'] = max(0, (int)($_SESSION['bugun_puan'] ?? 0) - $eskiPuan);
        if (!empty($gorev['odul_verildi'])) {
            $_SESSION['bugun_odullu_gorev'] = max(0, (int)($_SESSION['bugun_odullu_gorev'] ?? 0) - 1);
        }
        if (!empty($gorev['kanitli'])) {
            $_SESSION['bugun_kanitli_gorev'] = max(0, (int)($_SESSION['bugun_kanitli_gorev'] ?? 0) - 1);
        }
    }

    if (!empty($gorev['odul_verildi'])) {
        $eskiUstalik = (int)($gorev['ustalik_puan'] ?? (!empty($gorev['ana_hedef']) ? 30 : 20));
        yetenekGelisimEkle((string)($gorev['kategori'] ?? 'Genel'), -$eskiUstalik, -1, 0);
    }

    if (!$siliniyorMu) {
        $gorev['xp'] = 0;
        $gorev['puan'] = 0;
        $gorev['elmas'] = 0;
        $gorev['kanitli'] = false;
        $gorev['odul_verildi'] = false;
        unset($gorev['ustalik_puan'], $gorev['tamamlanan_hafta'], $gorev['tamamlanma_tarihi'], $gorev['kanit_notu'], $gorev['kanit_gorsel']);
    }

    return [
        'eski_puan'  => $eskiPuan,
        'eski_elmas' => $eskiElmas,
    ];
}

/**
 * hizliGorevHazirla — Hızlı görev verisini doğrular ve standart görev dizisi üretir
 */
function hizliGorevHazirla($girdi) {
    $baslik = trim((string)($girdi['baslik'] ?? ''));
    $uzunluk = mb_strlen($baslik, 'UTF-8');
    if ($baslik === '' || $uzunluk < 2) {
        return ['hata' => 'Görev en az 2 karakter olmalıdır.'];
    }
    if ($uzunluk > 150) {
        return ['hata' => 'Görev en fazla 150 karakter olabilir.'];
    }

    $hedefTarih = trim((string)($girdi['hedef_tarih'] ?? ''));
    if ($hedefTarih === '') {
        $hedefTarih = efektifBugunTarihi();
    } else {
        $parcalar = explode('-', $hedefTarih);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hedefTarih) ||
            count($parcalar) !== 3 ||
            !checkdate((int)$parcalar[1], (int)$parcalar[2], (int)$parcalar[0])) {
            return ['hata' => 'Geçerli bir son tarih giriniz.'];
        }
    }

    $oncelik = trim((string)($girdi['oncelik'] ?? ''));
    if ($oncelik === '') {
        $oncelik = 'Orta';
    } elseif (!in_array($oncelik, ['Düşük', 'Orta', 'Yüksek'], true)) {
        return ['hata' => 'Geçersiz öncelik seçildi.'];
    }

    $kategori = trim((string)($girdi['kategori'] ?? ''));
    if ($kategori === '') {
        $kategori = 'Genel';
    } else {
        $kategori = mb_substr($kategori, 0, 50, 'UTF-8');
    }

    return [
        'gorev' => [
            'baslik'      => $baslik,
            'kategori'    => $kategori,
            'oncelik'     => $oncelik,
            'durum'       => 'Planlanan',
            'hedef_tarih' => $hedefTarih,
            'ana_hedef'   => 0,
            'odak_dakika' => 0,
            'puan'        => 0,
            'elmas'       => 0,
            'odul_verildi' => 0,
        ],
    ];
}

/**
 * gorevMatrisKutusuBelirle — Görevin mevcut öncelik, ana_hedef ve hedef_tarih bilgisine göre Eisenhower kutusunu belirler
 */
function gorevMatrisKutusuBelirle(array $gorev, ?string $efektifBugun = null): string {
    $bugun = $efektifBugun ?: efektifBugunTarihi();
    $ikiGunSonra = date('Y-m-d', strtotime($bugun . ' +2 day'));
    $hedefTarih = trim((string)($gorev['hedef_tarih'] ?? ''));

    $acil = ($hedefTarih !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hedefTarih) && $hedefTarih <= $ikiGunSonra);
    $onemli = (($gorev['oncelik'] ?? '') === 'Yüksek' || !empty($gorev['ana_hedef']));

    if ($acil && $onemli) {
        return 'acil_onemli';
    }
    if ($onemli) {
        return 'onemli';
    }
    if ($acil) {
        return 'acil';
    }
    return 'beklet';
}
