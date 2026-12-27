<?php
// ============================================================
// inc/lig.php — Haftalık Lig Motoru ve Sıralama Fonksiyonları
// ============================================================

/**
 * ligBilgisiGetir — Lig numarasına (1-5) göre lig bilgilerini döndürür
 */
function ligBilgisiGetir($ligNo) {
    $ligNo = max(1, min(5, (int)$ligNo));
    $ligler = [
        1 => ['seviye' => 1, 'ad' => 'Bronz Ligi', 'ikon' => '🥉', 'renk' => '#cd7f32'],
        2 => ['seviye' => 2, 'ad' => 'Gümüş Ligi', 'ikon' => '🥈', 'renk' => '#a5b6c0'],
        3 => ['seviye' => 3, 'ad' => 'Altın Ligi', 'ikon' => '🥇', 'renk' => '#ffc800'],
        4 => ['seviye' => 4, 'ad' => 'Yakut Ligi', 'ikon' => '♦️', 'renk' => '#ff4b4b'],
        5 => ['seviye' => 5, 'ad' => 'Elmas Ligi', 'ikon' => '💎', 'renk' => '#00cd9c'],
    ];
    return $ligler[$ligNo];
}

/**
 * duolingoLigBelirle — Geriye dönük uyumluluk için mevcut ligi döndürür
 */
function duolingoLigBelirle($toplamXP = 0) {
    return ligBilgisiGetir($_SESSION['mevcut_lig'] ?? 1);
}

/**
 * ligRakipleriOlustur — Bulunulan lig seviyesine uygun 9 adet Türkçe rakip üretir
 */
function ligRakipleriOlustur($ligNo) {
    $ligNo = max(1, min(5, (int)$ligNo));
    $araliklar = [
        1 => [15, 110],
        2 => [60, 220],
        3 => [120, 350],
        4 => [220, 520],
        5 => [350, 750],
    ];
    [$minPuan, $maxPuan] = $araliklar[$ligNo];

    $isimHavuzu = [
        'Zeynep Kaya', 'Emre Demir', 'Elif Yılmaz', 'Burak Çelik', 'Selin Arslan',
        'Mert Aydın', 'Defne Koç', 'Kerem Şahin', 'Ayşe Öztürk', 'Deniz Aksoy',
        'Kaan Yıldız', 'İrem Karahan', 'Arda Polat', 'Ece Doğan', 'Umut Güneş',
        'Bora Yalçın', 'Ceren Tekin', 'Onur Erdem', 'Melis Soylu', 'Yiğit Kılıç',
        'Yağmur Baş', 'Alperen Taş', 'Eylül Bulut', 'Sinan Avcı', 'Kuzey Karaca'
    ];
    shuffle($isimHavuzu);
    $secilenIsimler = array_slice($isimHavuzu, 0, 9);

    $renkPaleti = [
        '#1cb0f6', '#58cc02', '#ff9600', '#ce82ff', '#ff4b4b',
        '#00cd9c', '#eab308', '#ec4899', '#6366f1'
    ];
    shuffle($renkPaleti);

    $rakipler = [];
    $bantGenisligi = ($maxPuan - $minPuan) / 9;

    for ($i = 0; $i < 9; $i++) {
        $ustSinir = (int)round($maxPuan - ($i * $bantGenisligi));
        $altSinir = (int)round($maxPuan - (($i + 1) * $bantGenisligi)) + 1;
        if ($i === 8) {
            $altSinir = $minPuan;
        }
        if ($altSinir > $ustSinir) {
            $altSinir = $ustSinir;
        }
        $puan = mt_rand($altSinir, $ustSinir);
        $isim = $secilenIsimler[$i];

        $rakipler[] = [
            'isim'     => $isim,
            'puan'     => $puan,
            'bas_harf' => basHarfleriAl($isim),
            'renk'     => $renkPaleti[$i]
        ];
    }

    return $rakipler;
}

/**
 * ligSiralamasiGetir — Sabit 9 rakip + mevcut kullanıcıyı haftalık puana göre sıralar
 */
function ligSiralamasiGetir() {
    $mevcutLig = (int)($_SESSION['mevcut_lig'] ?? 1);
    if (!isset($_SESSION['lig_rakipler']) || !is_array($_SESSION['lig_rakipler']) || count($_SESSION['lig_rakipler']) !== 9) {
        $_SESSION['lig_rakipler'] = ligRakipleriOlustur($mevcutLig);
    }

    $liste = [];
    foreach ($_SESSION['lig_rakipler'] as $rakip) {
        $isim = $rakip['isim'] ?? 'Yarışmacı';
        $liste[] = [
            'isim'         => $isim,
            'puan'         => (int)($rakip['puan'] ?? 0),
            'bas_harf'     => $rakip['bas_harf'] ?? basHarfleriAl($isim),
            'renk'         => $rakip['renk'] ?? '#1cb0f6',
            'kullanici_mi' => false,
            'usta'         => false
        ];
    }

    $ustaMi = !empty($_SESSION['usta_unvani']);
    $liste[] = [
        'isim'         => 'Sen',
        'puan'         => (int)($_SESSION['haftalik_puan'] ?? 0),
        'bas_harf'     => 'SN',
        'renk'         => '#1cb0f6',
        'kullanici_mi' => true,
        'usta'         => $ustaMi
    ];

    usort($liste, function($a, $b) {
        if ($b['puan'] === $a['puan']) {
            return ($b['kullanici_mi'] ? 1 : 0) <=> ($a['kullanici_mi'] ? 1 : 0);
        }
        return $b['puan'] <=> $a['puan'];
    });

    foreach ($liste as $index => &$satir) {
        $sira = $index + 1;
        $satir['sira'] = $sira;
        if ($sira <= 3) {
            $satir['bolge'] = 'yukselme';
        } elseif ($sira >= 8) {
            $satir['bolge'] = 'dusme';
        } else {
            $satir['bolge'] = 'normal';
        }
    }
    unset($satir);

    return $liste;
}

/**
 * ligKalanSureFormatla — Bitiş zaman damgasına kalan süreyi biçimlendirir
 */
function ligKalanSureFormatla($bitisTimestamp) {
    $kalanSaniye = max(0, (int)$bitisTimestamp - time());
    $gun = intdiv($kalanSaniye, 86400);
    $saat = intdiv($kalanSaniye % 86400, 3600);
    $dakika = intdiv($kalanSaniye % 3600, 60);

    if ($gun === 0) {
        return $saat . ' Saat ' . $dakika . ' Dk';
    }
    return $gun . ' Gün ' . $saat . ' Saat';
}

/**
 * ligHaftaKontrolEt — Haftalık lig bitişini değerlendirir (otomatik veya test butonuyla)
 */
function ligHaftaKontrolEt($zorlaBitir = false) {
    $bitis = (int)($_SESSION['lig_bitis_tarihi'] ?? 0);
    if (!$zorlaBitir && time() < $bitis) {
        return false;
    }

    $siralama = ligSiralamasiGetir();
    $kullaniciSirasi = 10;
    $toplananPuan = (int)($_SESSION['haftalik_puan'] ?? 0);

    foreach ($siralama as $satir) {
        if (!empty($satir['kullanici_mi'])) {
            $kullaniciSirasi = (int)$satir['sira'];
            $toplananPuan = (int)$satir['puan'];
            break;
        }
    }

    $eskiLig = max(1, min(5, (int)($_SESSION['mevcut_lig'] ?? 1)));
    $eskiHafta = max(1, (int)($_SESSION['lig_hafta_no'] ?? 1));

    if ($kullaniciSirasi <= 3) {
        $yeniLig = min(5, $eskiLig + 1);
        $yeniLigBilgi = ligBilgisiGetir($yeniLig);
        if ($eskiLig < 5) {
            $_SESSION['mesaj'] = 'Tebrikler! Hafta #' . $eskiHafta . ' sonunda ' . $toplananPuan . ' Puan ile #' . $kullaniciSirasi . '. oldun ve ' . $yeniLigBilgi['ikon'] . ' ' . $yeniLigBilgi['ad'] . '\'ne yükseldin!';
        } else {
            $_SESSION['mesaj'] = 'Muhteşem! Hafta #' . $eskiHafta . ' sonunda ' . $toplananPuan . ' Puan ile #' . $kullaniciSirasi . '. olarak Elmas Ligi zirvesini korudun!';
        }
        $_SESSION['mesaj_tur'] = 'basari';
    } elseif ($kullaniciSirasi >= 8) {
        $yeniLig = max(1, $eskiLig - 1);
        $yeniLigBilgi = ligBilgisiGetir($yeniLig);
        if ($eskiLig > 1) {
            $_SESSION['mesaj'] = 'Hafta #' . $eskiHafta . ' sona erdi! #' . $kullaniciSirasi . '. sırada kaldığın için ' . $yeniLigBilgi['ikon'] . ' ' . $yeniLigBilgi['ad'] . '\'ne düştün. Yeni haftada daha güçlü dön!';
        } else {
            $_SESSION['mesaj'] = 'Hafta #' . $eskiHafta . ' sona erdi! #' . $kullaniciSirasi . '. sırada tamamladın (Bronz Ligi\'nde kaldın). Yeni haftada yükselme zamanı!';
        }
        $_SESSION['mesaj_tur'] = 'hata';
    } else {
        $yeniLig = $eskiLig;
        $mevcutBilgi = ligBilgisiGetir($yeniLig);
        $_SESSION['mesaj'] = 'Hafta #' . $eskiHafta . ' tamamlandı! ' . $toplananPuan . ' Puan ile #' . $kullaniciSirasi . '. sırada yer alarak ' . $mevcutBilgi['ikon'] . ' ' . $mevcutBilgi['ad'] . '\'nde kaldın.';
        $_SESSION['mesaj_tur'] = 'bilgi';
    }

    $_SESSION['mevcut_lig'] = $yeniLig;
    $_SESSION['haftalik_puan'] = 0;
    $_SESSION['lig_hafta_no'] = $eskiHafta + 1;
    $_SESSION['lig_bitis_tarihi'] = time() + (7 * 24 * 60 * 60);
    $_SESSION['lig_rakipler'] = ligRakipleriOlustur($yeniLig);

    return true;
}

/**
 * ligHedefGostergesiHesapla — Kullanıcının anlık sırasına göre üst sıra veya liderlik farkını hesaplar
 */
function ligHedefGostergesiHesapla($siralama) {
    if (!is_array($siralama) || empty($siralama)) {
        return [
            'lider_mi' => false,
            'metin'    => 'Sıralamada yükselmek için puan topla',
        ];
    }

    $kullaniciIndex = null;
    foreach ($siralama as $idx => $satir) {
        if (!empty($satir['kullanici_mi'])) {
            $kullaniciIndex = $idx;
            break;
        }
    }

    if ($kullaniciIndex === null) {
        return [
            'lider_mi' => false,
            'metin'    => 'Sıralamada yükselmek için puan topla',
        ];
    }

    $kullaniciSatir = $siralama[$kullaniciIndex];
    $kullaniciPuan  = (int)($kullaniciSatir['puan'] ?? 0);
    $kullaniciSira  = (int)($kullaniciSatir['sira'] ?? ($kullaniciIndex + 1));

    if ($kullaniciSira === 1 || $kullaniciIndex === 0) {
        $ikinciPuan = isset($siralama[1]) ? (int)($siralama[1]['puan'] ?? 0) : 0;
        $fark = max(0, $kullaniciPuan - $ikinciPuan);
        return [
            'lider_mi' => true,
            'metin'    => 'Lider sensin! 2. sırayla arandaki fark: ' . $fark . ' Puan',
        ];
    }

    $ustSatir = $siralama[$kullaniciIndex - 1];
    $hedefSira = (int)($ustSatir['sira'] ?? $kullaniciIndex);
    $ustPuan = (int)($ustSatir['puan'] ?? 0);
    $kalanPuan = max(1, ($ustPuan - $kullaniciPuan) + 1);

    return [
        'lider_mi' => false,
        'metin'    => '#' . $hedefSira . ' sıraya yükselmek için ' . $kalanPuan . ' Puan kaldı',
    ];
}
