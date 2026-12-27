<?php
// ============================================================
// inc/challenge.php — Dönen Günlük Challenge Havuzu & Büyük Sandık
// ============================================================

if (!defined('CHALLENGE_BONUS_ELMAS')) {
    define('CHALLENGE_BONUS_ELMAS', 40);
}

/**
 * gunlukChallengeHavuzuGetir — 3 grupta toplam 10 dönen günlük challenge tanımı
 */
function gunlukChallengeHavuzuGetir() {
    return [
        'puan' => [
            [
                'id'         => 'puan_40',
                'grup'       => 'puan',
                'tip'        => 'puan',
                'ikon'       => '⚡',
                'baslik'     => 'Puan Avcısı',
                'aciklama'   => 'Bugün en az 40 Puan topla',
                'hedef'      => 40,
                'odul_elmas' => 20,
            ],
            [
                'id'         => 'puan_70',
                'grup'       => 'puan',
                'tip'        => 'puan',
                'ikon'       => '🔥',
                'baslik'     => 'Puan Fırtınası',
                'aciklama'   => 'Bugün en az 70 Puan topla',
                'hedef'      => 70,
                'odul_elmas' => 30,
            ],
        ],
        'gorev_kanit' => [
            [
                'id'         => 'gorev_1',
                'grup'       => 'gorev_kanit',
                'tip'        => 'gorev',
                'ikon'       => '✅',
                'baslik'     => 'İlk Zafer',
                'aciklama'   => 'Bugün en az 1 görev bitir',
                'hedef'      => 1,
                'odul_elmas' => 15,
            ],
            [
                'id'         => 'gorev_2',
                'grup'       => 'gorev_kanit',
                'tip'        => 'gorev',
                'ikon'       => '📋',
                'baslik'     => 'Görev Bitirici',
                'aciklama'   => 'Bugün en az 2 görev bitir',
                'hedef'      => 2,
                'odul_elmas' => 25,
            ],
            [
                'id'         => 'gorev_3',
                'grup'       => 'gorev_kanit',
                'tip'        => 'gorev',
                'ikon'       => '🚀',
                'baslik'     => 'Durdurulamaz',
                'aciklama'   => 'Bugün en az 3 görev bitir',
                'hedef'      => 3,
                'odul_elmas' => 35,
            ],
            [
                'id'         => 'kanit_1',
                'grup'       => 'gorev_kanit',
                'tip'        => 'kanit',
                'ikon'       => '📸',
                'baslik'     => 'Kanıtlı Başarı',
                'aciklama'   => 'Bugün en az 1 görevi kanıtla bitir',
                'hedef'      => 1,
                'odul_elmas' => 25,
            ],
        ],
        'rutin_pomodoro' => [
            [
                'id'         => 'rutin_1',
                'grup'       => 'rutin_pomodoro',
                'tip'        => 'rutin',
                'ikon'       => '🔁',
                'baslik'     => 'Zincir Başlangıcı',
                'aciklama'   => 'Bugün en az 1 alışkanlık yap',
                'hedef'      => 1,
                'odul_elmas' => 15,
            ],
            [
                'id'         => 'rutin_3',
                'grup'       => 'rutin_pomodoro',
                'tip'        => 'rutin',
                'ikon'       => '🌿',
                'baslik'     => 'Rutin Ustası',
                'aciklama'   => 'Bugün en az 3 alışkanlık yap',
                'hedef'      => 3,
                'odul_elmas' => 25,
            ],
            [
                'id'         => 'pomodoro_1',
                'grup'       => 'rutin_pomodoro',
                'tip'        => 'pomodoro',
                'ikon'       => '🍅',
                'baslik'     => 'Odak Kıvılcımı',
                'aciklama'   => 'Bugün en az 1 Pomodoro bitir',
                'hedef'      => 1,
                'odul_elmas' => 20,
            ],
            [
                'id'         => 'pomodoro_2',
                'grup'       => 'rutin_pomodoro',
                'tip'        => 'pomodoro',
                'ikon'       => '🧠',
                'baslik'     => 'Derin Odak',
                'aciklama'   => 'Bugün en az 2 Pomodoro bitir',
                'hedef'      => 2,
                'odul_elmas' => 30,
            ],
        ],
    ];
}

/**
 * gunlukChallengeKontrolEt — Tarih değiştiğinde günlük challenge verilerini sıfırlar
 */
function gunlukChallengeKontrolEt() {
    $bugun = efektifBugunTarihi();
    if (($_SESSION['challenge_tarih'] ?? '') !== $bugun) {
        $_SESSION['challenge_tarih'] = $bugun;
        $_SESSION['bugun_puan'] = 0;
        $_SESSION['bugun_kanitli_gorev'] = 0;
        $_SESSION['challenge_alindi'] = [];
        $_SESSION['challenge_bonus_alindi'] = false;
        $_SESSION['challenge_test_offset'] = 0;
    }
    if (!isset($_SESSION['bugun_puan'])) {
        $_SESSION['bugun_puan'] = 0;
    }
    if (!isset($_SESSION['bugun_kanitli_gorev'])) {
        $_SESSION['bugun_kanitli_gorev'] = 0;
    }
    if (!isset($_SESSION['challenge_alindi']) || !is_array($_SESSION['challenge_alindi'])) {
        $_SESSION['challenge_alindi'] = [];
    }
    if (!isset($_SESSION['challenge_bonus_alindi'])) {
        $_SESSION['challenge_bonus_alindi'] = false;
    }
    if (!isset($_SESSION['challenge_test_offset'])) {
        $_SESSION['challenge_test_offset'] = 0;
    }
}

/**
 * gunlukChallengeSecilenlerGetir — Tarihe bağlı deterministik olarak 3 farklı gruptan 1'er görev seçer
 */
function gunlukChallengeSecilenlerGetir($tarih = null, $offset = null) {
    $havuz = gunlukChallengeHavuzuGetir();
    $bugun = $tarih ?: efektifBugunTarihi();
    $off = ($offset !== null) ? max(0, (int)$offset) : max(0, (int)($_SESSION['challenge_test_offset'] ?? 0));
    $seed = (int)sprintf('%u', crc32('qb_ch_' . $bugun));

    $idx1 = ($seed + $off) % count($havuz['puan']);
    $idx2 = (intdiv($seed, 2) + ($off * 3)) % count($havuz['gorev_kanit']);
    $idx3 = (intdiv($seed, 8) + $off) % count($havuz['rutin_pomodoro']);

    return [
        $havuz['puan'][$idx1],
        $havuz['gorev_kanit'][$idx2],
        $havuz['rutin_pomodoro'][$idx3],
    ];
}

/**
 * gunlukChallengeHavuzuYenile — Test modu için günün 3 görevini ve bonus durumunu yeniler
 */
function gunlukChallengeHavuzuYenile() {
    gunlukChallengeKontrolEt();
    $_SESSION['challenge_test_offset'] = (int)($_SESSION['challenge_test_offset'] ?? 0) + 1;
    $_SESSION['challenge_alindi'] = [];
    $_SESSION['challenge_bonus_alindi'] = false;
    return gunlukChallengeDurumuGetir();
}

/**
 * gunlukChallengeDurumuGetir — Seçilen 3 günlük challenge hedefi ve canlı ilerlemesini döndürür
 */
function gunlukChallengeDurumuGetir() {
    gunlukChallengeKontrolEt();
    if (function_exists('pomodoroGunlukKontrolEt')) {
        pomodoroGunlukKontrolEt();
    }
    $bugun = efektifBugunTarihi();

    $bugunPuan = max(0, (int)($_SESSION['bugun_puan'] ?? 0));
    $bugunGorev = 0;
    foreach (($_SESSION['gorevler'] ?? []) as $g) {
        if (($g['durum'] ?? '') === 'Tamamlandı' && ($g['tamamlanma_tarihi'] ?? '') === $bugun) {
            $bugunGorev++;
        }
    }

    $bugunKanit = max(0, (int)($_SESSION['bugun_kanitli_gorev'] ?? 0));

    $bugunRutin = 0;
    foreach (($_SESSION['rutinler'] ?? []) as $r) {
        if (!empty($r['bugun_tamamlandi'])) {
            $bugunRutin++;
        }
    }

    $bugunPomodoro = max(0, (int)($_SESSION['pomodoro_bugun_tamamlanan'] ?? 0));

    $metrikler = [
        'puan'     => $bugunPuan,
        'gorev'    => $bugunGorev,
        'kanit'    => $bugunKanit,
        'rutin'    => $bugunRutin,
        'pomodoro' => $bugunPomodoro,
    ];

    $secilenler = gunlukChallengeSecilenlerGetir($bugun);
    $sonuc = [];
    foreach ($secilenler as $item) {
        $id = $item['id'];
        $tip = $item['tip'] ?? 'puan';
        $mevcut = (int)($metrikler[$tip] ?? 0);
        $hedef = max(1, (int)$item['hedef']);
        $tamamlandi = ($mevcut >= $hedef);
        $alindi = !empty($_SESSION['challenge_alindi'][$id]);

        $item['mevcut'] = $mevcut;
        $item['yuzde'] = (int)min(100, round(($mevcut / $hedef) * 100));
        $item['tamamlandi'] = $tamamlandi;
        $item['alindi'] = $alindi;
        $item['alinabilir'] = ($tamamlandi && !$alindi);
        $sonuc[] = $item;
    }

    return $sonuc;
}

/**
 * gunlukChallengeBonusDurumuGetir — 3/3 Günlük Büyük Sandık (+40 💎) durumunu döndürür
 */
function gunlukChallengeBonusDurumuGetir($challenges = null) {
    gunlukChallengeKontrolEt();
    if ($challenges === null) {
        $challenges = gunlukChallengeDurumuGetir();
    }

    $toplam = count($challenges);
    $tamamlanan = 0;
    foreach ($challenges as $ch) {
        if (!empty($ch['tamamlandi'])) {
            $tamamlanan++;
        }
    }

    $hepsiTamam = ($toplam > 0 && $tamamlanan >= $toplam);
    $alindi = !empty($_SESSION['challenge_bonus_alindi']);

    return [
        'tamamlanan' => $tamamlanan,
        'toplam'     => $toplam,
        'tamamlandi' => $hepsiTamam,
        'alindi'     => $alindi,
        'alinabilir' => ($hepsiTamam && !$alindi),
        'odul_elmas' => CHALLENGE_BONUS_ELMAS,
    ];
}

/**
 * hazirChallengeSayisiGetir — Henüz açılmamış hazır challenge sandığı + büyük sandık sayısı
 */
function hazirChallengeSayisiGetir($challenges = null, $bonus = null) {
    if ($challenges === null) {
        $challenges = gunlukChallengeDurumuGetir();
    }
    if ($bonus === null) {
        $bonus = gunlukChallengeBonusDurumuGetir($challenges);
    }

    $sayi = 0;
    foreach ($challenges as $ch) {
        if (!empty($ch['alinabilir'])) {
            $sayi++;
        }
    }
    if (!empty($bonus['alinabilir'])) {
        $sayi++;
    }
    return $sayi;
}
