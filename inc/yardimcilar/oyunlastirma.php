<?php
// ============================================================
// inc/yardimcilar/oyunlastirma.php — Puan, Seviye, Rozet, Yetenek & Limitler
// ============================================================

/**
 * xpHesapla — Sabit temel değer, zamanlama ve streak'e göre XP hesaplar
 */
function xpHesapla($zorluk = null, $zamaninda = false, $streakGunu = 0) {
    $xp = 20;

    if ($zamaninda) {
        $xp += 5;
    }

    if ($streakGunu > 0) {
        $xp += 2 * (int)$streakGunu;
    }

    return $xp;
}

/**
 * seviyeHesapla — Toplam XP'den seviye, kalan XP ve yüzde hesaplar
 * Alt-doğrusal formül: GerekenXP = 100 × Seviye^1.5
 */
function seviyeHesapla($toplamXP) {
    $toplamXP = max(0, (int)$toplamXP);
    $seviye = 1;
    $harcananXP = 0;
    $baz = 100;

    while (true) {
        $gerekliXP = floor($baz * pow($seviye, 1.5));
        if ($harcananXP + $gerekliXP > $toplamXP) {
            $kalanXP = $toplamXP - $harcananXP;
            $yuzde = ($gerekliXP > 0) ? round(($kalanXP / $gerekliXP) * 100) : 0;
            return [
                'seviye'     => $seviye,
                'mevcutXP'   => $kalanXP,
                'gerekliXP'  => $gerekliXP,
                'yuzde'      => min($yuzde, 100),
                'toplamXP'   => $toplamXP
            ];
        }
        $harcananXP += $gerekliXP;
        $seviye++;
    }
}

/**
 * elmasHesapla — Standart görev tamamlama için sabit Elmas miktarını döndürür
 */
function elmasHesapla($zorluk = null) {
    return 15;
}

/**
 * haftalikPuanHesapla — Standart görev tamamlama için sabit Haftalık Lig Puanını döndürür
 */
function haftalikPuanHesapla($zorluk = null) {
    return 20;
}

/**
 * ozetIstatistikHesapla — Görev dizisinden özet sayıları hesaplar
 */
function ozetIstatistikHesapla($gorevler) {
    $istatistik = [
        'toplam'      => is_array($gorevler) ? count($gorevler) : 0,
        'tamamlanan'  => 0,
        'bekleyen'    => 0,
        'devam_eden'  => 0,
        'geciken'     => 0
    ];

    if (!is_array($gorevler)) {
        return $istatistik;
    }

    $bugun = efektifBugunTarihi();

    foreach ($gorevler as $gorev) {
        $durum = $gorev['durum'] ?? 'Planlanan';
        switch ($durum) {
            case 'Tamamlandı':
                $istatistik['tamamlanan']++;
                break;
            case 'Devam Ediyor':
                $istatistik['devam_eden']++;
                break;
            case 'Planlanan':
            default:
                $istatistik['bekleyen']++;
                break;
        }

        if ($durum !== 'Tamamlandı' && !empty($gorev['hedef_tarih']) && $gorev['hedef_tarih'] < $bugun) {
            $istatistik['geciken']++;
        }
    }

    return $istatistik;
}

/**
 * rozetKontrolEt — Başarım rozetlerini kontrol eder
 */
function rozetKontrolEt(&$session) {
    $yeniRozetler = [];

    if (!isset($session['rozetler']) || !is_array($session['rozetler'])) {
        $session['rozetler'] = [];
    }

    $tamamlanan = 0;

    if (isset($session['gorevler']) && is_array($session['gorevler'])) {
        foreach ($session['gorevler'] as $gorev) {
            if (($gorev['durum'] ?? '') === 'Tamamlandı') {
                $tamamlanan++;
            }
        }
    }

    $seviyeBilgi = seviyeHesapla($session['toplam_xp'] ?? 0);

    $enUzunStreak = 0;
    if (isset($session['rutinler']) && is_array($session['rutinler'])) {
        foreach ($session['rutinler'] as $rutin) {
            $stk = (int)($rutin['streak'] ?? 0);
            if ($stk > $enUzunStreak) {
                $enUzunStreak = $stk;
            }
        }
    }

    $rozetTanimlari = [
        ['ilk_adim',       '🌟 İlk Adım',        '⭐', $tamamlanan >= 1],
        ['bes_gorev',      '📋 Beşli Görev',     '📋', $tamamlanan >= 5],
        ['on_gorev',       '📚 Düzenli Çalışkan','📚', $tamamlanan >= 10],
        ['elli_gorev',     '🏅 Görev Ustası',    '🏅', $tamamlanan >= 50],
        ['ates_serisi',    '🔥 Ateş Serisi',     '🔥', $enUzunStreak >= 7],
        ['seviye5',        '⚔️ Deneyimli Savaşçı','⚔️', $seviyeBilgi['seviye'] >= 5],
        ['efsane',         '🏆 QuestBoard Efsanesi', '🏆', $seviyeBilgi['seviye'] >= 10],
    ];

    foreach ($rozetTanimlari as $rozet) {
        $anahtar = $rozet[0];
        $isim    = $rozet[1];
        $ikon    = $rozet[2];
        $kosul   = $rozet[3];

        if ($kosul && !in_array($anahtar, $session['rozetler'])) {
            $session['rozetler'][] = $anahtar;
            $yeniRozetler[] = ['isim' => $isim, 'ikon' => $ikon];
        }
    }

    return $yeniRozetler;
}

/**
 * odulLimitleriniKontrolEt — Gün değişiminde görev ve rutin ödül sayaçlarını sıfırlar
 */
function odulLimitleriniKontrolEt() {
    $bugun = efektifBugunTarihi();
    if (($_SESSION['odul_sayac_tarih'] ?? '') !== $bugun) {
        $_SESSION['odul_sayac_tarih'] = $bugun;
        $_SESSION['bugun_odullu_gorev'] = 0;
        $_SESSION['bugun_odullu_rutin'] = 0;
    }
    if (!isset($_SESSION['bugun_odullu_gorev'])) {
        $_SESSION['bugun_odullu_gorev'] = 0;
    }
    if (!isset($_SESSION['bugun_odullu_rutin'])) {
        $_SESSION['bugun_odullu_rutin'] = 0;
    }
}

/**
 * yetenekleriSenkronla — Tüm kategorilerin yetenek ağacı kayıtlarını garanti eder
 */
function yetenekleriSenkronla(): void {
    if (!isset($_SESSION['yetenekler']) || !is_array($_SESSION['yetenekler'])) {
        $_SESSION['yetenekler'] = [];
    }
    foreach (kategorileriGetir() as $kat) {
        if (!isset($_SESSION['yetenekler'][$kat]) || !is_array($_SESSION['yetenekler'][$kat])) {
            $_SESSION['yetenekler'][$kat] = [
                'puan'       => 0,
                'tamamlanan' => 0,
                'odak_dk'    => 0,
            ];
        } else {
            $_SESSION['yetenekler'][$kat]['puan'] = max(0, (int)($_SESSION['yetenekler'][$kat]['puan'] ?? 0));
            $_SESSION['yetenekler'][$kat]['tamamlanan'] = max(0, (int)($_SESSION['yetenekler'][$kat]['tamamlanan'] ?? 0));
            $_SESSION['yetenekler'][$kat]['odak_dk'] = max(0, (int)($_SESSION['yetenekler'][$kat]['odak_dk'] ?? 0));
        }
    }
}

/**
 * yetenekSeviyeHesapla — Kategori ustalık puanından seviye ve ilerleme hesaplar
 * Seviye N -> N+1 için N * 50 puan gerekir.
 */
function yetenekSeviyeHesapla(int $puan): array {
    $toplam = max(0, $puan);
    $seviye = 1;
    $kalan = $toplam;

    while (true) {
        $hedefPuan = $seviye * 50;
        if ($kalan < $hedefPuan) {
            $yuzde = ($hedefPuan > 0) ? (int)min(100, round(($kalan / $hedefPuan) * 100)) : 0;
            return [
                'seviye'      => $seviye,
                'mevcut_puan' => $kalan,
                'hedef_puan'  => $hedefPuan,
                'yuzde'       => $yuzde,
                'toplam_puan' => $toplam,
            ];
        }
        $kalan -= $hedefPuan;
        $seviye++;
    }
}

/**
 * yetenekGelisimEkle — Kategori yeteneğine ustalık puanı, tamamlanan iş ve odak dakikası ekler/düşer
 */
function yetenekGelisimEkle(string $kategori, int $puanArtis = 0, int $tamamlananArtis = 0, int $odakDkArtis = 0): array {
    $kat = trim($kategori);
    if ($kat === '') {
        $kat = 'Genel';
    }
    if (!isset($_SESSION['yetenekler']) || !is_array($_SESSION['yetenekler'])) {
        $_SESSION['yetenekler'] = [];
    }
    if (!isset($_SESSION['yetenekler'][$kat]) || !is_array($_SESSION['yetenekler'][$kat])) {
        $_SESSION['yetenekler'][$kat] = ['puan' => 0, 'tamamlanan' => 0, 'odak_dk' => 0];
    }
    $_SESSION['yetenekler'][$kat]['puan'] = max(0, (int)($_SESSION['yetenekler'][$kat]['puan'] ?? 0) + $puanArtis);
    $_SESSION['yetenekler'][$kat]['tamamlanan'] = max(0, (int)($_SESSION['yetenekler'][$kat]['tamamlanan'] ?? 0) + $tamamlananArtis);
    $_SESSION['yetenekler'][$kat]['odak_dk'] = max(0, (int)($_SESSION['yetenekler'][$kat]['odak_dk'] ?? 0) + $odakDkArtis);

    return yetenekSeviyeHesapla($_SESSION['yetenekler'][$kat]['puan']);
}

/**
 * surprizSandikAcIslem — 3 Odak Jetonu veya 100 Elmas ile ağırlıklı rastgele sürpriz sandık açar
 */
function surprizSandikAcIslem(string $odemeTuru = 'jeton'): array {
    if (!isset($_SESSION['kullanici']) || !is_array($_SESSION['kullanici'])) {
        $_SESSION['kullanici'] = ['odak_jetonu' => 0];
    }
    if (!isset($_SESSION['envanter']) || !is_array($_SESSION['envanter'])) {
        $_SESSION['envanter'] = ['iksir_2x' => 0];
    }

    $tur = ($odemeTuru === 'elmas') ? 'elmas' : 'jeton';
    $mevcutJeton = max(0, (int)($_SESSION['kullanici']['odak_jetonu'] ?? 0));
    $mevcutElmas = max(0, (int)($_SESSION['elmas'] ?? 0));

    if ($tur === 'jeton') {
        if ($mevcutJeton < 3) {
            return [
                'basarili'  => false,
                'mesaj'     => 'Yetersiz Odak Jetonu! Sürpriz Sandık için 3 🪙 gerekiyor (Mevcut: ' . $mevcutJeton . ' 🪙).',
                'mesaj_tur' => 'hata',
                'ses'       => null,
            ];
        }
        $_SESSION['kullanici']['odak_jetonu'] = $mevcutJeton - 3;
        $odemeEtiketi = '-3 🪙';
    } else {
        if ($mevcutElmas < 100) {
            return [
                'basarili'  => false,
                'mesaj'     => 'Yetersiz elmas! Sürpriz Sandık için 100 💎 gerekiyor (Mevcut: ' . $mevcutElmas . ' 💎).',
                'mesaj_tur' => 'hata',
                'ses'       => null,
            ];
        }
        $_SESSION['elmas'] = $mevcutElmas - 100;
        $odemeEtiketi = '-100 💎';
    }

    $zar = random_int(1, 100);
    if ($zar <= 40) {
        $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + 45;
        $odulBaslik = '+45 💎 Elmas';
        $odulIkon = '💎';
        $odulEtiket = '+45 💎';
        $ses = 'basari';
    } elseif ($zar <= 65) {
        $_SESSION['haftalik_puan'] = (int)($_SESSION['haftalik_puan'] ?? 0) + 25;
        $_SESSION['bugun_puan'] = max(0, (int)($_SESSION['bugun_puan'] ?? 0)) + 25;
        $_SESSION['toplam_xp'] = (int)($_SESSION['toplam_xp'] ?? 0) + 25;
        $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + 30;
        $odulBaslik = '+25 Puan + 30 💎';
        $odulIkon = '💎';
        $odulEtiket = '+25 Puan • +30 💎';
        $ses = 'basari';
    } elseif ($zar <= 85) {
        $_SESSION['envanter']['iksir_2x'] = max(0, (int)($_SESSION['envanter']['iksir_2x'] ?? 0)) + 1;
        $odulBaslik = '2x Puan İksiri';
        $odulIkon = '2x';
        $odulEtiket = '+1 2x İksir';
        $ses = 'basari';
    } elseif ($zar <= 95) {
        $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + 90;
        $odulBaslik = '+90 💎 Elmas';
        $odulIkon = '💎';
        $odulEtiket = '+90 💎';
        $ses = 'levelup';
    } else {
        $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + 160;
        $odulBaslik = 'Büyük Sandık: +160 💎 Elmas';
        $odulIkon = '💎';
        $odulEtiket = '+160 💎';
        $ses = 'levelup';
    }

    rozetKontrolEt($_SESSION);

    return [
        'basarili'     => true,
        'odeme_turu'   => $tur,
        'odeme_etiket' => $odemeEtiketi,
        'odul_baslik'  => $odulBaslik,
        'odul_ikon'    => $odulIkon,
        'odul_etiket'  => $odulEtiket,
        'mesaj'        => 'Sürpriz Sandık açıldı (' . $odemeEtiketi . ')! Kazanılan: ' . $odulBaslik,
        'mesaj_tur'    => 'basari',
        'ses'          => $ses,
    ];
}

/**
 * kapanisNotuKaydetIslem — Pomodoro veya Ana Hedef bitişindeki kısa kapanış notunu kaydeder (son 15 kayıt)
 */
function kapanisNotuKaydetIslem(string $kaynak, string $baslik, string $not): array {
    $temizNot = trim($not);
    if ($temizNot === '') {
        return [
            'basarili'  => false,
            'mesaj'     => 'Kaydetmek için kısa bir not yazmalısın.',
            'mesaj_tur' => 'hata',
            'ses'       => null,
        ];
    }
    $temizNot = mb_substr($temizNot, 0, 240, 'UTF-8');
    $temizBaslik = mb_substr(trim($baslik) ?: 'Odak Oturumu', 0, 120, 'UTF-8');
    $temizKaynak = ($kaynak === 'ana_hedef') ? 'ana_hedef' : 'pomodoro';

    if (!isset($_SESSION['kapanis_notlari']) || !is_array($_SESSION['kapanis_notlari'])) {
        $_SESSION['kapanis_notlari'] = [];
    }

    $kayit = [
        'tarih'  => efektifBugunTarihi() . ' ' . date('H:i'),
        'kaynak' => $temizKaynak,
        'baslik' => $temizBaslik,
        'not'    => $temizNot,
    ];
    array_unshift($_SESSION['kapanis_notlari'], $kayit);
    $_SESSION['kapanis_notlari'] = array_slice($_SESSION['kapanis_notlari'], 0, 15);

    return [
        'basarili'  => true,
        'kayit'     => $kayit,
        'mesaj'     => 'Kapanış notun kaydedildi!',
        'mesaj_tur' => 'basari',
        'ses'       => 'basari',
    ];
}
