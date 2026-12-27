<?php
// ============================================================
// inc/yardimcilar/temel.php — Temel Yardımcılar & Tarih/Zaman
// ============================================================

/**
 * guvenliCikti — htmlspecialchars() sarmalayıcısı
 * Kullanıcı girdisini güvenli biçimde ekrana yazdırır.
 * XSS (Cross-Site Scripting) saldırılarını önler.
 */
function guvenliCikti($metin) {
    return htmlspecialchars((string)$metin, ENT_QUOTES, 'UTF-8');
}

/**
 * varlikUrl — Statik varlık yoluna filemtime tabanlı önbellek kırıcı sürüm ekler
 */
function varlikUrl(string $yol): string {
    $tamYol = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($yol, '/\\'));
    $versiyon = is_file($tamYol) ? (string)filemtime($tamYol) : '1';
    return $yol . '?v=' . $versiyon;
}

/**
 * basHarfleriAl — Yarışmacı adından Türkçe uyumlu baş harf (avatar) üretir
 */
function basHarfleriAl($isim) {
    $parcalar = preg_split('/\s+/u', trim((string)$isim), -1, PREG_SPLIT_NO_EMPTY);
    if (empty($parcalar)) {
        return 'QB';
    }
    $ilk = mb_substr($parcalar[0], 0, 1, 'UTF-8');
    $son = (count($parcalar) > 1) ? mb_substr($parcalar[count($parcalar) - 1], 0, 1, 'UTF-8') : '';
    $ham = $ilk . $son;
    $trDuzeltme = str_replace(['i', 'ı'], ['İ', 'I'], $ham);
    return mb_strtoupper($trDuzeltme, 'UTF-8');
}

/**
 * mesajGoster — Session'daki flash mesajı gösterir ve temizler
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
 * kategorileriGetir — Benzersiz kategori listesi
 */
function kategorileriGetir() {
    $temelKategoriler = ['Genel', 'Eğitim', 'Sağlık', 'Kişisel Gelişim', 'Spor', 'Günlük', 'İş', 'Hobi', 'Sosyal'];
    if (isset($_SESSION['ozel_kategoriler']) && is_array($_SESSION['ozel_kategoriler'])) {
        foreach ($_SESSION['ozel_kategoriler'] as $kat) {
            $temiz = trim((string)$kat);
            if ($temiz !== '' && !in_array($temiz, $temelKategoriler, true)) {
                $temelKategoriler[] = $temiz;
            }
        }
    }
    if (isset($_SESSION['yetenekler']) && is_array($_SESSION['yetenekler'])) {
        foreach (array_keys($_SESSION['yetenekler']) as $kat) {
            $temiz = trim((string)$kat);
            if ($temiz !== '' && !in_array($temiz, $temelKategoriler, true)) {
                $temelKategoriler[] = $temiz;
            }
        }
    }
    if (isset($_SESSION['gorevler']) && is_array($_SESSION['gorevler'])) {
        foreach ($_SESSION['gorevler'] as $g) {
            $kat = trim((string)($g['kategori'] ?? ''));
            if ($kat !== '' && !in_array($kat, $temelKategoriler, true)) {
                $temelKategoriler[] = $kat;
            }
        }
    }
    if (isset($_SESSION['rutinler']) && is_array($_SESSION['rutinler'])) {
        foreach ($_SESSION['rutinler'] as $r) {
            $kat = trim((string)($r['kategori'] ?? ''));
            if ($kat !== '' && !in_array($kat, $temelKategoriler, true)) {
                $temelKategoriler[] = $kat;
            }
        }
    }
    return $temelKategoriler;
}

/**
 * tarihiFormatlaTR — YYYY-MM-DD formatındaki tarihi GG.AA.YYYY biçimine çevirir
 */
function tarihiFormatlaTR(string $ymd): string {
    $temiz = trim($ymd);
    if ($temiz === '' || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $temiz, $es)) {
        return '';
    }
    if (!checkdate((int)$es[2], (int)$es[3], (int)$es[1])) {
        return '';
    }
    return $es[3] . '.' . $es[2] . '.' . $es[1];
}

/**
 * geceKusuBekleyenKontrolEt — Bekleyen Gece Kuşu saati aktif tarihine ulaştıysa devreye alır
 */
function geceKusuBekleyenKontrolEt(?int $zamanDamgasi = null): void {
    if (!isset($_SESSION['ayarlar']) || !is_array($_SESSION['ayarlar'])) {
        return;
    }

    $bekleyenSaat = $_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati'] ?? null;
    $aktifTarih = trim((string)($_SESSION['ayarlar']['bekleyen_aktif_tarih'] ?? ''));

    if ($bekleyenSaat === null || $bekleyenSaat === '' || $aktifTarih === '') {
        return;
    }

    $ts = $zamanDamgasi ?? time();
    $takvimBugun = date('Y-m-d', $ts);

    if ($takvimBugun >= $aktifTarih) {
        $_SESSION['ayarlar']['gun_sifirlama_saati'] = max(0, min(5, (int)$bekleyenSaat));
        $_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati'] = null;
        $_SESSION['ayarlar']['bekleyen_aktif_tarih'] = '';
    }
}

/**
 * geceKusuSaatiKaydet — Gece Kuşu saatini ertesi takvim günü devreye girecek şekilde beklemeye alır
 */
function geceKusuSaatiKaydet(int $secilenSaat, ?int $zamanDamgasi = null): array {
    $ts = $zamanDamgasi ?? time();
    geceKusuBekleyenKontrolEt($ts);

    $yeniSaat = max(0, min(5, $secilenSaat));
    $aktifSaat = max(0, min(5, (int)($_SESSION['ayarlar']['gun_sifirlama_saati'] ?? 0)));

    if ($yeniSaat === $aktifSaat) {
        $bekleyenVardi = (($_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati'] ?? null) !== null);
        $_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati'] = null;
        $_SESSION['ayarlar']['bekleyen_aktif_tarih'] = '';

        return [
            'aktif_saat'            => $aktifSaat,
            'bekleyen_saat'         => null,
            'bekleyen_tarih'        => '',
            'bekleyen_tarih_tr'     => '',
            'mesaj'                 => $bekleyenVardi
                ? ('Bekleyen saat değişikliği iptal edildi. Aktif saat ' . sprintf('%02d:00', $aktifSaat) . ' olarak korundu.')
                : ('Gün sıfırlama saati zaten ' . sprintf('%02d:00', $aktifSaat) . ' olarak aktif.'),
            'mesaj_tur'             => 'bilgi',
        ];
    }

    $yarin = date('Y-m-d', strtotime(date('Y-m-d', $ts) . ' +1 day'));
    $yarinTr = tarihiFormatlaTR($yarin);
    $_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati'] = $yeniSaat;
    $_SESSION['ayarlar']['bekleyen_aktif_tarih'] = $yarin;

    return [
        'aktif_saat'            => $aktifSaat,
        'bekleyen_saat'         => $yeniSaat,
        'bekleyen_tarih'        => $yarin,
        'bekleyen_tarih_tr'     => $yarinTr,
        'mesaj'                 => 'Yeni saat (' . sprintf('%02d:00', $yeniSaat) . ') yarın (' . $yarinTr . ') itibarıyla aktif olacak.',
        'mesaj_tur'             => 'basari',
    ];
}

/**
 * efektifBugunTarihi — Gece kuşu ayarına göre efektif bugünün tarihini (Y-m-d) döndürür
 */
function efektifBugunTarihi(?int $zamanDamgasi = null): string {
    $ts = $zamanDamgasi ?? time();
    geceKusuBekleyenKontrolEt($ts);

    $sifirlamaSaati = max(0, min(5, (int)($_SESSION['ayarlar']['gun_sifirlama_saati'] ?? 0)));
    $mevcutSaat = (int)date('G', $ts);

    if ($sifirlamaSaati > 0 && $mevcutSaat < $sifirlamaSaati) {
        return date('Y-m-d', strtotime(date('Y-m-d', $ts) . ' -1 day'));
    }

    return date('Y-m-d', $ts);
}

/**
 * sonrakiGunSifirlamaZamani — Bir sonraki gün sıfırlama zaman damgasını döndürür
 */
function sonrakiGunSifirlamaZamani(?int $zamanDamgasi = null): int {
    $ts = $zamanDamgasi ?? time();
    geceKusuBekleyenKontrolEt($ts);

    $saat = max(0, min(5, (int)($_SESSION['ayarlar']['gun_sifirlama_saati'] ?? 0)));
    $bugunSifirlama = strtotime(date('Y-m-d', $ts) . sprintf(' %02d:00:00', $saat));

    return ($ts < $bugunSifirlama) ? $bugunSifirlama : strtotime('+1 day', $bugunSifirlama);
}

/**
 * geriSayimDurumuGetir — Ayarlı büyük tarih geri sayım bilgisini döndürür
 */
function geriSayimDurumuGetir(): ?array {
    $gs = $_SESSION['ayarlar']['geri_sayim'] ?? [];
    $baslik = trim((string)($gs['baslik'] ?? ''));
    $tarih = trim((string)($gs['tarih'] ?? ''));

    if ($baslik === '' || $tarih === '') {
        return null;
    }

    try {
        $bugun = new DateTime(efektifBugunTarihi());
        $hedef = new DateTime($tarih);
        $kalanGun = (int)$bugun->diff($hedef)->format('%r%a');

        if ($kalanGun > 0) {
            $durum = 'kalan';
            $etiket = $kalanGun . ' gün kaldı';
        } elseif ($kalanGun === 0) {
            $durum = 'bugun';
            $etiket = 'Bugün!';
        } else {
            $durum = 'gecti';
            $etiket = 'Tamamlandı';
        }

        return [
            'baslik'    => $baslik,
            'tarih'     => $tarih,
            'kalan_gun' => $kalanGun,
            'durum'     => $durum,
            'etiket'    => $etiket,
        ];
    } catch (Exception $e) {
        return null;
    }
}

/**
 * gorevGecikmeGunSayisi — Efektif bugüne göre görevin gecikme gününü döndürür
 */
function gorevGecikmeGunSayisi(array $gorev): int {
    $hedef = trim((string)($gorev['hedef_tarih'] ?? ''));
    $bugun = efektifBugunTarihi();

    if ($hedef === '' || $hedef >= $bugun) {
        return 0;
    }

    try {
        $hedefDt = new DateTime($hedef);
        $bugunDt = new DateTime($bugun);
        $fark = (int)$hedefDt->diff($bugunDt)->format('%r%a');
        return max(0, $fark);
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * tarihDurumunuBelirle — Hedef tarihe göre durum bilgisi döndürür
 */
function tarihDurumunuBelirle($hedefTarih) {
    if (empty($hedefTarih)) {
        return ['sinif' => 'tarih-normal', 'mesaj' => '', 'gun' => null];
    }

    try {
        $bugun = new DateTime(efektifBugunTarihi());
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
 * haftaBaslangicTarihi — Verilen tarihin (Y-m-d) Pazartesi tarihini döndürür
 */
function haftaBaslangicTarihi(string $ymd): string {
    $ts = strtotime($ymd);
    if ($ts === false) {
        $ts = time();
    }
    $gunNo = (int)date('N', $ts); // 1=Pazartesi .. 7=Pazar
    if ($gunNo > 1) {
        $ts = strtotime('-' . ($gunNo - 1) . ' days', $ts);
    }
    return date('Y-m-d', $ts);
}

/**
 * beklemeSuresiFormatla — Saniye cinsinden süreyi okunaklı Türkçe metne çevirir
 */
function beklemeSuresiFormatla($saniye) {
    $sn = max(1, (int)$saniye);
    if ($sn >= 60) {
        $dk = intdiv($sn, 60);
        $kalan = $sn % 60;
        return ($kalan > 0) ? ($dk . ' dk ' . $kalan . ' sn') : ($dk . ' dk');
    }
    return $sn . ' sn';
}
