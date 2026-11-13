<?php
// ============================================================
// functions.php — Tüm Kullanıcı Tanımlı Fonksiyonlar (Duolingo Edition)
// ============================================================

/**
 * 1) guvenliCikti — htmlspecialchars() sarmalayıcısı
 *    Kullanıcı girdisini güvenli biçimde ekrana yazdırır.
 *    XSS (Cross-Site Scripting) saldırılarını önler.
 */
function guvenliCikti($metin) {
    return htmlspecialchars((string)$metin, ENT_QUOTES, 'UTF-8');
}

/**
 * 2) xpHesapla — Zorluk, zamanlama ve streak'e göre XP hesaplar
 *    Kolay: 10, Orta: 25, Zor: 50 temel XP
 *    Zamanında tamamlama bonusu ve streak çarpanı eklenir.
 */
function xpHesapla($zorluk, $zamaninda = false, $streakGunu = 0) {
    $temelXP = [
        'Kolay' => 10,
        'Orta'  => 25,
        'Zor'   => 50
    ];

    $zamanBonus = [
        'Kolay' => 5,
        'Orta'  => 10,
        'Zor'   => 20
    ];

    $streakCarpan = [
        'Kolay' => 2,
        'Orta'  => 5,
        'Zor'   => 10
    ];

    $xp = $temelXP[$zorluk] ?? 10;

    if ($zamaninda && isset($zamanBonus[$zorluk])) {
        $xp += $zamanBonus[$zorluk];
    }

    if ($streakGunu > 0 && isset($streakCarpan[$zorluk])) {
        $xp += $streakCarpan[$zorluk] * $streakGunu;
    }

    return $xp;
}

/**
 * 3) seviyeHesapla — Toplam XP'den seviye, kalan XP ve yüzde hesaplar
 *    Alt-doğrusal formül: GerekenXP = 100 × Seviye^1.5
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
 * 4) duolingoLigBelirle — Kullanıcının XP'sine göre Duolingo Ligi döndürür
 */
function duolingoLigBelirle($toplamXP) {
    if ($toplamXP >= 800) {
        return ['ad' => 'Elmas Ligi', 'ikon' => '💎', 'renk' => '#00cd9c', 'seviye' => 5];
    } elseif ($toplamXP >= 400) {
        return ['ad' => 'Yakut Ligi', 'ikon' => '♦️', 'renk' => '#ff4b4b', 'seviye' => 4];
    } elseif ($toplamXP >= 200) {
        return ['ad' => 'Altın Ligi', 'ikon' => '🥇', 'renk' => '#ffc800', 'seviye' => 3];
    } elseif ($toplamXP >= 100) {
        return ['ad' => 'Gümüş Ligi', 'ikon' => '🥈', 'renk' => '#a5b6c0', 'seviye' => 2];
    } else {
        return ['ad' => 'Bronz Ligi', 'ikon' => '🥉', 'renk' => '#cd7f32', 'seviye' => 1];
    }
}

/**
 * 5) oncelikRozetiOlustur — Önceliğe göre renkli HTML rozet döndürür
 */
function oncelikRozetiOlustur($oncelik) {
    switch ($oncelik) {
        case 'Yüksek':
            return '<span class="badge badge-yuksek">🔴 Yüksek</span>';
        case 'Orta':
            return '<span class="badge badge-orta">🟡 Orta</span>';
        case 'Düşük':
            return '<span class="badge badge-dusuk">🟢 Düşük</span>';
        default:
            return '<span class="badge">' . guvenliCikti($oncelik) . '</span>';
    }
}

/**
 * 6) tarihDurumunuBelirle — Hedef tarihe göre durum bilgisi döndürür
 */
function tarihDurumunuBelirle($hedefTarih) {
    if (empty($hedefTarih)) {
        return ['sinif' => 'tarih-normal', 'mesaj' => '', 'gun' => null];
    }

    try {
        $bugun = new DateTime(date('Y-m-d'));
        $hedef = new DateTime($hedefTarih);
        $fark = $bugun->diff($hedef);
        $kalanGun = (int)$fark->format('%r%a');

        if ($kalanGun < 0) {
            return [
                'sinif' => 'tarih-gecikmiş',
                'mesaj' => abs($kalanGun) . ' gün gecikti!',
                'gun'   => $kalanGun
            ];
        } elseif ($kalanGun === 0) {
            return [
                'sinif' => 'tarih-acil',
                'mesaj' => 'Bugün son gün!',
                'gun'   => 0
            ];
        } elseif ($kalanGun <= 3) {
            return [
                'sinif' => 'tarih-uyari',
                'mesaj' => $kalanGun . ' gün kaldı',
                'gun'   => $kalanGun
            ];
        } else {
            return [
                'sinif' => 'tarih-normal',
                'mesaj' => $kalanGun . ' gün kaldı',
                'gun'   => $kalanGun
            ];
        }
    } catch (Exception $e) {
        return ['sinif' => 'tarih-normal', 'mesaj' => '', 'gun' => null];
    }
}

/**
 * 7) ozetIstatistikHesapla — Görev dizisinden özet sayıları hesaplar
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

    $bugun = date('Y-m-d');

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
 * 8) rozetKontrolEt — Başarım rozetlerini kontrol eder
 */
function rozetKontrolEt(&$session) {
    $yeniRozetler = [];

    if (!isset($session['rozetler']) || !is_array($session['rozetler'])) {
        $session['rozetler'] = [];
    }

    $tamamlanan = 0;
    $zorTamamlanan = 0;

    if (isset($session['gorevler']) && is_array($session['gorevler'])) {
        foreach ($session['gorevler'] as $gorev) {
            if (($gorev['durum'] ?? '') === 'Tamamlandı') {
                $tamamlanan++;
                if (($gorev['zorluk'] ?? '') === 'Zor') {
                    $zorTamamlanan++;
                }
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
        ['savasci',        '💪 Zorlu Savaşçı',   '💪', $zorTamamlanan >= 10],
        ['zor_basla',      '🎖️ Cesur Hamle',     '🎖️', $zorTamamlanan >= 3],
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
 * 9) gorevAra — Görev dizisinde arama yapar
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
 * 10) varsayilanVerileriYukle — Session başlatma ve örnek veriler
 */
function varsayilanVerileriYukle() {
    if (!isset($_SESSION['gorevler'])) {
        $_SESSION['gorevler'] = [
            [
                'id'               => 'g_1',
                'baslik'           => 'PHP Proje Ödevini Tamamla',
                'kategori'         => 'Eğitim',
                'detay'            => 'İnternet Programcılığı I dersi 3 haftalık proje ödevi. XAMPP ortamında çalışan PHP uygulaması.',
                'zorluk'           => 'Zor',
                'oncelik'          => 'Yüksek',
                'durum'            => 'Devam Ediyor',
                'hedef_tarih'      => '2026-11-08',
                'olusturma_tarihi' => date('Y-m-d'),
                'xp'               => 0
            ],
            [
                'id'               => 'g_2',
                'baslik'           => 'Matematik Ödev Çöz',
                'kategori'         => 'Eğitim',
                'detay'            => 'Bölüm 5 alıştırma soruları. Integral ve türev konuları.',
                'zorluk'           => 'Orta',
                'oncelik'          => 'Orta',
                'durum'            => 'Planlanan',
                'hedef_tarih'      => '2026-11-10',
                'olusturma_tarihi' => date('Y-m-d'),
                'xp'               => 0
            ],
            [
                'id'               => 'g_3',
                'baslik'           => 'Spor Salonu - Kardiyo',
                'kategori'         => 'Sağlık',
                'detay'            => 'Haftalık antrenman programı. 30 dk koşu + 15 dk bisiklet.',
                'zorluk'           => 'Kolay',
                'oncelik'          => 'Düşük',
                'durum'            => 'Planlanan',
                'hedef_tarih'      => '2026-11-07',
                'olusturma_tarihi' => date('Y-m-d'),
                'xp'               => 0
            ],
            [
                'id'               => 'g_4',
                'baslik'           => 'Kitap Oku - Atomic Habits',
                'kategori'         => 'Kişisel Gelişim',
                'detay'            => 'Her gün 20 sayfa okuma hedefi. Şu an sayfa 145.',
                'zorluk'           => 'Kolay',
                'oncelik'          => 'Orta',
                'durum'            => 'Devam Ediyor',
                'hedef_tarih'      => '2026-11-15',
                'olusturma_tarihi' => date('Y-m-d'),
                'xp'               => 0
            ],
            [
                'id'               => 'g_5',
                'baslik'           => 'Proje Sunumu Hazırla',
                'kategori'         => 'Eğitim',
                'detay'            => 'Slayt hazırla, demo senaryosu planla, soru-cevap hazırlığı yap.',
                'zorluk'           => 'Zor',
                'oncelik'          => 'Yüksek',
                'durum'            => 'Planlanan',
                'hedef_tarih'      => '2026-11-12',
                'olusturma_tarihi' => date('Y-m-d'),
                'xp'               => 0
            ],
            [
                'id'               => 'g_6',
                'baslik'           => 'Haftalık Market Alışverişi',
                'kategori'         => 'Günlük',
                'detay'            => 'Meyve, sebze, süt ürünleri ve temizlik malzemeleri.',
                'zorluk'           => 'Kolay',
                'oncelik'          => 'Düşük',
                'durum'            => 'Tamamlandı',
                'hedef_tarih'      => '2026-11-04',
                'olusturma_tarihi' => '2026-11-01',
                'xp'               => 15
            ]
        ];
    }

    if (!isset($_SESSION['rutinler'])) {
        $_SESSION['rutinler'] = [
            [
                'id'                => 'r_1',
                'baslik'            => 'Sabah Egzersizi',
                'ikon'              => '🏋️',
                'kategori'          => 'Sağlık',
                'streak'            => 5,
                'en_uzun_streak'    => 12,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => date('Y-m-d', strtotime('-1 day')),
                'toplam_tamamlama'  => 28,
                'hedef_gun'         => 30
            ],
            [
                'id'                => 'r_2',
                'baslik'            => 'Kitap Okuma',
                'ikon'              => '📖',
                'kategori'          => 'Kişisel Gelişim',
                'streak'            => 12,
                'en_uzun_streak'    => 15,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => date('Y-m-d', strtotime('-1 day')),
                'toplam_tamamlama'  => 45,
                'hedef_gun'         => 60
            ],
            [
                'id'                => 'r_3',
                'baslik'            => 'Su İçme (2L)',
                'ikon'              => '💧',
                'kategori'          => 'Sağlık',
                'streak'            => 3,
                'en_uzun_streak'    => 20,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => date('Y-m-d', strtotime('-1 day')),
                'toplam_tamamlama'  => 60,
                'hedef_gun'         => 90
            ],
            [
                'id'                => 'r_4',
                'baslik'            => 'Kod Yazma Pratiği',
                'ikon'              => '💻',
                'kategori'          => 'Eğitim',
                'streak'            => 8,
                'en_uzun_streak'    => 10,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => date('Y-m-d', strtotime('-1 day')),
                'toplam_tamamlama'  => 35,
                'hedef_gun'         => 50
            ],
            [
                'id'                => 'r_5',
                'baslik'            => 'Meditasyon',
                'ikon'              => '🧘',
                'kategori'          => 'Kişisel Gelişim',
                'streak'            => 0,
                'en_uzun_streak'    => 7,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => date('Y-m-d', strtotime('-3 day')),
                'toplam_tamamlama'  => 15,
                'hedef_gun'         => 30
            ],
            [
                'id'                => 'r_6',
                'baslik'            => 'Günlük Yürüyüş',
                'ikon'              => '🚶',
                'kategori'          => 'Sağlık',
                'streak'            => 14,
                'en_uzun_streak'    => 14,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => date('Y-m-d', strtotime('-1 day')),
                'toplam_tamamlama'  => 40,
                'hedef_gun'         => 60
            ]
        ];
    }

    if (!isset($_SESSION['toplam_xp'])) {
        $_SESSION['toplam_xp'] = 75;
    }
    if (!isset($_SESSION['rozetler'])) {
        $_SESSION['rozetler'] = ['ilk_adim'];
    }
    if (!isset($_SESSION['mod'])) {
        $_SESSION['mod'] = 'hibrit';
    }
    if (!isset($_SESSION['tema'])) {
        $_SESSION['tema'] = 'koyu';
    }
    if (!isset($_SESSION['dondurma_hakki'])) {
        $_SESSION['dondurma_hakki'] = 2;
    }
    if (!isset($_SESSION['canlar'])) {
        $_SESSION['canlar'] = 5; // Duolingo Can/Kalp Sistemi (5 Kalp)
    }
}

/**
 * 11) zorlukRozetiOlustur — Zorluk derecesine göre badge döndürür
 */
function zorlukRozetiOlustur($zorluk) {
    switch ($zorluk) {
        case 'Zor':
            return '<span class="badge badge-zor">⚡ Zor</span>';
        case 'Orta':
            return '<span class="badge badge-orta-z">🔶 Orta</span>';
        case 'Kolay':
            return '<span class="badge badge-kolay">✅ Kolay</span>';
        default:
            return '<span class="badge">' . guvenliCikti($zorluk) . '</span>';
    }
}

/**
 * 12) durumRozetiOlustur — Görev durumuna göre badge döndürür
 */
function durumRozetiOlustur($durum) {
    switch ($durum) {
        case 'Tamamlandı':
            return '<span class="badge badge-tamamlandi">✔️ Tamamlandı</span>';
        case 'Devam Ediyor':
            return '<span class="badge badge-devam">🔄 Devam Ediyor</span>';
        case 'Planlanan':
            return '<span class="badge badge-planlanan">📌 Planlanan</span>';
        case 'Ertelendi':
            return '<span class="badge badge-ertelendi">⏸️ Ertelendi</span>';
        default:
            return '<span class="badge">' . guvenliCikti($durum) . '</span>';
    }
}

/**
 * 13) mesajGoster — Session'daki flash mesajı gösterir ve temizler
 */
function mesajGoster() {
    if (isset($_SESSION['mesaj']) && !empty($_SESSION['mesaj'])) {
        $tur = $_SESSION['mesaj_tur'] ?? 'bilgi';
        $mesaj = $_SESSION['mesaj'];
        unset($_SESSION['mesaj'], $_SESSION['mesaj_tur']);
        return '<div class="bildirim bildirim-' . guvenliCikti($tur) . '">' . guvenliCikti($mesaj) . '</div>';
    }
    return '';
}

/**
 * 14) gorevBulById — ID'ye göre görev bulur
 */
function gorevBulById($id, $gorevler) {
    if (!is_array($gorevler)) return null;
    foreach ($gorevler as $index => $gorev) {
        if (($gorev['id'] ?? '') === $id) {
            return ['index' => $index, 'gorev' => $gorev];
        }
    }
    return null;
}

/**
 * 15) kategorileriGetir — Benzersiz kategori listesi
 */
function kategorileriGetir() {
    $temelKategoriler = ['Eğitim', 'Sağlık', 'Kişisel Gelişim', 'Spor', 'Günlük', 'İş', 'Hobi', 'Sosyal'];
    if (isset($_SESSION['gorevler']) && is_array($_SESSION['gorevler'])) {
        foreach ($_SESSION['gorevler'] as $g) {
            if (!empty($g['kategori']) && !in_array($g['kategori'], $temelKategoriler)) {
                $temelKategoriler[] = $g['kategori'];
            }
        }
    }
    return $temelKategoriler;
}

/**
 * 16) rutinStreakHesapla — Streak hesaplama mantığı
 */
function rutinStreakHesapla($rutin, $bugunTarihStr) {
    $yeniStreak = (int)($rutin['streak'] ?? 0);
    $sonTamamlama = $rutin['son_tamamlama'] ?? null;

    if (empty($sonTamamlama)) {
        return 1;
    }

    try {
        $son = new DateTime($sonTamamlama);
        $bugun = new DateTime($bugunTarihStr);
        $fark = (int)$son->diff($bugun)->format('%r%a');

        if ($fark === 1) {
            return $yeniStreak + 1;
        } elseif ($fark === 0) {
            return max(1, $yeniStreak);
        } else {
            return 1;
        }
    } catch (Exception $e) {
        return 1;
    }
}
?>
