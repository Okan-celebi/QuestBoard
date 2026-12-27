<?php
// ============================================================
// liste.php — Görev Listesi, Hızlı Ekle, Filtreleme & Katlanan Tamamlananlar
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/inc/db.php';
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();
$_SESSION['aktif_alan'] = 'gorevler';
$aktifUid = aktifKullaniciId();

// ---- GET İLE SİLME DENEMESİ ENGELLEME ----
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && (isset($_GET['sil']) || isset($_GET['sil_id']) || (($_GET['islem'] ?? '') === 'sil'))) {
    $_SESSION['mesaj'] = 'Güvenlik uyarısı: Silme işlemi yalnızca POST isteğiyle gerçekleştirilebilir.';
    $_SESSION['mesaj_tur'] = 'hata';
    header('Location: liste.php');
    exit;
}

// ---- DURUM DEĞİŞTİRME / HIZLI EKLEME / SİLME (POST FALLBACK) ----
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
        $_SESSION['mesaj'] = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
        $_SESSION['mesaj_tur'] = 'hata';
        header('Location: liste.php');
        exit;
    }

    if (isset($_POST['hizli_gorev_ekle'])) {
        $hazir = hizliGorevHazirla($_POST);
        if (!empty($hazir['hata'])) {
            $_SESSION['mesaj'] = $hazir['hata'];
            $_SESSION['mesaj_tur'] = 'hata';
        } else {
            $yeniGorev = $hazir['gorev'];
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO gorevler (kullanici_id, baslik, kategori, oncelik, durum, hedef_tarih, ana_hedef)
                     VALUES (:kullanici_id, :baslik, :kategori, :oncelik, :durum, :hedef_tarih, :ana_hedef)'
                );
                $stmt->execute([
                    ':kullanici_id' => $aktifUid,
                    ':baslik'       => $yeniGorev['baslik'],
                    ':kategori'     => $yeniGorev['kategori'],
                    ':oncelik'      => $yeniGorev['oncelik'],
                    ':durum'        => $yeniGorev['durum'],
                    ':hedef_tarih'  => ($yeniGorev['hedef_tarih'] !== '') ? $yeniGorev['hedef_tarih'] : null,
                    ':ana_hedef'    => 0,
                ]);
                $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($pdo);
                $_SESSION['mesaj'] = '"' . $yeniGorev['baslik'] . '" hızlı eklendi!';
                $_SESSION['mesaj_tur'] = 'basari';
            } catch (PDOException $e) {
                $_SESSION['mesaj'] = 'Görev kaydedilirken bir veritabanı hatası oluştu.';
                $_SESSION['mesaj_tur'] = 'hata';
            }
        }
        header('Location: liste.php');
        exit;
    }

    if (isset($_POST['gorev_sil'])) {
        $hamSilId = $_POST['id'] ?? $_POST['gorev_id'] ?? null;
        $silId = filter_var($hamSilId, FILTER_VALIDATE_INT);

        if ($silId === false || $silId <= 0) {
            $_SESSION['mesaj'] = 'Geçersiz görev numarası. Silinecek görev kaydı bulunamadı.';
            $_SESSION['mesaj_tur'] = 'hata';
        } else {
            try {
                $secStmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = ? AND kullanici_id = ?');
                $secStmt->execute([$silId, $aktifUid]);
                $mevcutGorev = $secStmt->fetch() ?: null;

                $silStmt = $pdo->prepare('DELETE FROM gorevler WHERE id = ? AND kullanici_id = ?');
                $silStmt->execute([$silId, $aktifUid]);

                if ($silStmt->rowCount() === 0) {
                    $_SESSION['mesaj'] = 'Silinecek görev kaydı bulunamadı veya bu işlem için yetkiniz yok.';
                    $_SESSION['mesaj_tur'] = 'hata';
                } else {
                    if ($mevcutGorev && ($mevcutGorev['durum'] ?? '') === 'Tamamlandı') {
                        gorevTamamlamaGeriAl($mevcutGorev, true);
                    }
                    $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($pdo);
                    $silinenBaslik = (string)($mevcutGorev['baslik'] ?? ('#' . $silId));
                    $_SESSION['mesaj'] = '"' . $silinenBaslik . '" başlıklı görev başarıyla silindi.';
                    $_SESSION['mesaj_tur'] = 'bilgi';
                }
            } catch (PDOException $e) {
                $_SESSION['mesaj'] = 'Görev silinirken bir veritabanı hatası oluştu.';
                $_SESSION['mesaj_tur'] = 'hata';
            }
        }
        header('Location: liste.php');
        exit;
    }

    if (isset($_POST['durum_degistir']) && isset($_POST['gorev_id'])) {
        $gorevId = filter_var($_POST['gorev_id'], FILTER_VALIDATE_INT);
        $yeniDurum = isset($_POST['yeni_durum']) && $_POST['yeni_durum'] !== ''
            ? trim((string)$_POST['yeni_durum'])
            : null;
        $izinliDurumlar = ['Planlanan', 'Devam Ediyor', 'Tamamlandı', 'Ertelendi'];

        if ($gorevId === false || $gorevId <= 0) {
            $_SESSION['mesaj'] = 'Geçersiz görev numarası.';
            $_SESSION['mesaj_tur'] = 'hata';
        } else {
            try {
                $secStmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = ? AND kullanici_id = ?');
                $secStmt->execute([$gorevId, $aktifUid]);
                $gorev = $secStmt->fetch() ?: null;

                if ($gorev === null) {
                    $_SESSION['mesaj'] = 'Görev kaydı bulunamadı.';
                    $_SESSION['mesaj_tur'] = 'hata';
                } else {
                    $eskiDurum = (string)($gorev['durum'] ?? 'Planlanan');
                    if ($yeniDurum === null) {
                        $yeniDurum = ($eskiDurum === 'Tamamlandı') ? 'Planlanan' : 'Tamamlandı';
                    }

                    if (!in_array($yeniDurum, $izinliDurumlar, true)) {
                        $_SESSION['mesaj'] = 'Geçersiz görev durumu seçildi.';
                        $_SESSION['mesaj_tur'] = 'hata';
                    } else {
                        $gorev['durum'] = $yeniDurum;

                        if ($yeniDurum === 'Tamamlandı' && $eskiDurum !== 'Tamamlandı') {
                            $sonuc = gorevTamamlamaIsle($gorev, false);
                            $_SESSION['mesaj'] = $sonuc['mesaj'];
                            $_SESSION['mesaj_tur'] = $sonuc['mesaj_tur'];
                        } elseif ($eskiDurum === 'Tamamlandı' && $yeniDurum !== 'Tamamlandı') {
                            $iade = gorevTamamlamaGeriAl($gorev, false);
                            $_SESSION['mesaj'] = 'Görev durumu "' . $yeniDurum . '" olarak güncellendi (-' . $iade['eski_puan'] . ' Puan, -' . $iade['eski_elmas'] . ' 💎).';
                            $_SESSION['mesaj_tur'] = 'bilgi';
                        } else {
                            $_SESSION['mesaj'] = 'Görev durumu güncellendi.';
                            $_SESSION['mesaj_tur'] = 'bilgi';
                        }

                        $guncelleStmt = $pdo->prepare(
                            'UPDATE gorevler
                             SET durum = ?, puan = ?, elmas = ?, odul_verildi = ?, kanitli = ?, kanit_notu = ?, kanit_gorsel = ?, tamamlanma_tarihi = ?
                             WHERE id = ? AND kullanici_id = ?'
                        );
                        $guncelleStmt->execute([
                            $gorev['durum'],
                            (int)($gorev['puan'] ?? 0),
                            (int)($gorev['elmas'] ?? 0),
                            !empty($gorev['odul_verildi']) ? 1 : 0,
                            !empty($gorev['kanitli']) ? 1 : 0,
                            !empty($gorev['kanit_notu']) ? (string)$gorev['kanit_notu'] : null,
                            !empty($gorev['kanit_gorsel']) ? (string)$gorev['kanit_gorsel'] : null,
                            !empty($gorev['tamamlanma_tarihi']) ? (string)$gorev['tamamlanma_tarihi'] : null,
                            $gorevId,
                            $aktifUid,
                        ]);

                        $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($pdo);
                        rozetKontrolEt($_SESSION);
                    }
                }
            } catch (PDOException $e) {
                $_SESSION['mesaj'] = 'Görev durumu güncellenirken bir veritabanı hatası oluştu.';
                $_SESSION['mesaj_tur'] = 'hata';
            }
        }

        $paramDizisi = [];
        if (!empty($_GET['filtre'])) $paramDizisi['filtre'] = $_GET['filtre'];
        if (!empty($_GET['kategori'])) $paramDizisi['kategori'] = $_GET['kategori'];
        if (!empty($_GET['siralama'])) $paramDizisi['siralama'] = $_GET['siralama'];
        if (!empty($_GET['arama'])) $paramDizisi['arama'] = $_GET['arama'];
        $queryString = !empty($paramDizisi) ? '?' . http_build_query($paramDizisi) : '';

        header('Location: liste.php' . $queryString);
        exit;
    }
}

// ---- FİLTRELEME, ARAMA & SIRALAMA (GET -> MySQL PDO) ----
$aramaMetni = (isset($_GET['arama']) && is_string($_GET['arama'])) ? trim($_GET['arama']) : '';

$hamKategori = (isset($_GET['kategori']) && is_string($_GET['kategori'])) ? trim($_GET['kategori']) : '';
$secilenKat = ($hamKategori === 'tumu') ? '' : $hamKategori;

$hamFiltre = (isset($_GET['filtre']) && is_string($_GET['filtre'])) ? trim($_GET['filtre']) : 'tumu';
$izinliFiltreler = ['tumu', 'bekleyen', 'devam', 'tamamlanan', 'Planlanan', 'Devam Ediyor', 'Tamamlandı', 'Ertelendi'];
$filtre = in_array($hamFiltre, $izinliFiltreler, true) ? $hamFiltre : 'tumu';

// SQL Injection'a karşı beyaz liste sıralama haritası
$siralamaSecenekleri = [
    'id_desc'    => 'id DESC',
    'id_asc'     => 'id ASC',
    'tarih_asc'  => 'CASE WHEN hedef_tarih IS NULL THEN 1 ELSE 0 END ASC, hedef_tarih ASC, id DESC',
    'tarih_desc' => 'CASE WHEN hedef_tarih IS NULL THEN 1 ELSE 0 END ASC, hedef_tarih DESC, id DESC',
    'alfabe'     => 'baslik ASC, id DESC',
    'oncelik'    => "CASE oncelik WHEN 'Yüksek' THEN 1 WHEN 'Orta' THEN 2 WHEN 'Düşük' THEN 3 ELSE 4 END ASC, id DESC",
];
$hamSiralama = (isset($_GET['siralama']) && is_string($_GET['siralama'])) ? trim($_GET['siralama']) : '';
if ($hamSiralama === 'tarih') {
    $hamSiralama = 'tarih_asc';
}
if ($hamSiralama === '') {
    $siralama = '';
    $orderBySql = 'ana_hedef DESC, id DESC';
} elseif (array_key_exists($hamSiralama, $siralamaSecenekleri)) {
    $siralama = $hamSiralama;
    $orderBySql = $siralamaSecenekleri[$siralama];
} else {
    $siralama = 'id_desc';
    $orderBySql = $siralamaSecenekleri['id_desc'];
}

// Özet istatistik sayaçları için tüm kayıtları koru
$stmt = $pdo->prepare('SELECT * FROM gorevler WHERE kullanici_id = ? ORDER BY ana_hedef DESC, id DESC');
$stmt->execute([$aktifUid]);
$tumGorevler = $stmt->fetchAll();

// Listelenecek kayıtları dinamik WHERE + PDO prepare() / execute() ile çek
$kosullar = ['kullanici_id = :kullanici_id'];
$parametreler = [':kullanici_id' => $aktifUid];

if ($aramaMetni !== '') {
    $kosullar[] = 'baslik LIKE :arama';
    $parametreler[':arama'] = '%' . $aramaMetni . '%';
}

if ($secilenKat !== '') {
    $kosullar[] = 'kategori = :kategori';
    $parametreler[':kategori'] = $secilenKat;
}

switch ($filtre) {
    case 'tamamlanan':
    case 'Tamamlandı':
        $kosullar[] = 'durum = :durum';
        $parametreler[':durum'] = 'Tamamlandı';
        break;
    case 'devam':
    case 'Devam Ediyor':
        $kosullar[] = 'durum = :durum';
        $parametreler[':durum'] = 'Devam Ediyor';
        break;
    case 'bekleyen':
        $kosullar[] = 'durum IN (:durum_planlanan, :durum_ertelendi)';
        $parametreler[':durum_planlanan'] = 'Planlanan';
        $parametreler[':durum_ertelendi'] = 'Ertelendi';
        break;
    case 'Planlanan':
    case 'Ertelendi':
        $kosullar[] = 'durum = :durum';
        $parametreler[':durum'] = $filtre;
        break;
}

$filtreSql = 'SELECT * FROM gorevler';
if (!empty($kosullar)) {
    $filtreSql .= ' WHERE ' . implode(' AND ', $kosullar);
}
$filtreSql .= ' ORDER BY ' . $orderBySql;

$filtreStmt = $pdo->prepare($filtreSql);
$filtreStmt->execute($parametreler);
$filtrelenmisGorevler = $filtreStmt->fetchAll();

// Aktif ve Tamamlanan görevleri ayır (filtre !== 'tamamlanan' iken tamamlananlar altta katlanır)
$aktifGorevler = [];
$tamamlananGorevler = [];
foreach ($filtrelenmisGorevler as $g) {
    if (($g['durum'] ?? '') === 'Tamamlandı') {
        $tamamlananGorevler[] = $g;
    } else {
        $aktifGorevler[] = $g;
    }
}

odulLimitleriniKontrolEt();
$istatistik = ozetIstatistikHesapla($tumGorevler);
$tumKategoriler = kategorileriGetir();
foreach ($tumGorevler as $tg) {
    $katAdi = trim((string)($tg['kategori'] ?? ''));
    if ($katAdi !== '' && !in_array($katAdi, $tumKategoriler, true)) {
        $tumKategoriler[] = $katAdi;
    }
}
$bugunTarih = efektifBugunTarihi();
$yarinTarih = date('Y-m-d', strtotime($bugunTarih . ' +1 day'));
$aktifBekleyen = max(0, (int)$istatistik['toplam'] - (int)$istatistik['tamamlanan']);

$aramaAcik = ($aramaMetni !== '');
$filtreAktif = ($filtre !== 'tumu');
$kategoriAktif = ($secilenKat !== '');
$siralamaAktif = ($siralama !== '');
$aktifFiltreSayisi = ($filtreAktif ? 1 : 0) + ($kategoriAktif ? 1 : 0) + ($siralamaAktif ? 1 : 0);
$cekmeceAcik = ($aktifFiltreSayisi > 0);
$aramaVeyaFiltreAktif = ($aramaAcik || $filtreAktif || $kategoriAktif || $siralamaAktif);
$sadeceTamamlananGorunumu = in_array($filtre, ['tamamlanan', 'Tamamlandı'], true);
$aktifSekmeAnahtari = $sadeceTamamlananGorunumu
    ? 'tamamlanan'
    : (in_array($filtre, ['devam', 'Devam Ediyor'], true)
        ? 'devam'
        : (in_array($filtre, ['bekleyen', 'Planlanan', 'Ertelendi'], true) ? 'bekleyen' : 'tumu'));
$tamamlananKatlamaAcik = (($aramaAcik || $kategoriAktif) && empty($aktifGorevler) && !empty($tamamlananGorevler));

$listeUrlOlustur = static function (array $degisiklikler = []) use ($filtre, $secilenKat, $siralama, $aramaMetni): string {
    $durum = array_merge([
        'filtre'   => $filtre,
        'kategori' => $secilenKat,
        'siralama' => $siralama,
        'arama'    => $aramaMetni,
    ], $degisiklikler);

    $sorgu = [];
    if ($durum['filtre'] !== '' && $durum['filtre'] !== 'tumu') {
        $sorgu['filtre'] = $durum['filtre'];
    }
    if ($durum['kategori'] !== '' && $durum['kategori'] !== 'tumu') {
        $sorgu['kategori'] = $durum['kategori'];
    }
    if ($durum['siralama'] !== '') {
        $sorgu['siralama'] = $durum['siralama'];
    }
    if ($durum['arama'] !== '') {
        $sorgu['arama'] = $durum['arama'];
    }

    return empty($sorgu) ? 'liste.php' : ('liste.php?' . http_build_query($sorgu));
};

$mevcutSorgu = $listeUrlOlustur();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Görev Listesi — QuestBoard</title>
    <link rel="stylesheet" href="<?php echo guvenliCikti(varlikUrl('assets/style.css')); ?>">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <!-- KOMPAKT ARAÇ ÇUBUĞU + HIZLI EKLE + FİLTRE ÇEKMECESİ -->
        <section class="gorev-arac-alani">
            <div class="gorev-arac-cubugu">
                <form method="GET" action="liste.php" class="kompakt-arama-form">
                    <button type="button" class="arac-ikon-btn <?php echo $aramaAcik ? 'aktif' : ''; ?>" id="aramaToggleBtn"
                            aria-expanded="<?php echo $aramaAcik ? 'true' : 'false'; ?>" title="Görev Ara">Ara</button>
                    <div class="kompakt-arama-alan <?php echo $aramaAcik ? 'acik' : ''; ?>" id="kompaktAramaAlan">
                        <input type="text" name="arama" id="kompaktAramaInput" class="kompakt-arama-girdi"
                               placeholder="Görev ara..." value="<?php echo htmlspecialchars($aramaMetni, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php if (!empty($secilenKat)): ?>
                            <input type="hidden" name="kategori" value="<?php echo htmlspecialchars($secilenKat, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                        <?php if (!empty($filtre) && $filtre !== 'tumu'): ?>
                            <input type="hidden" name="filtre" value="<?php echo htmlspecialchars($filtre, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                        <?php if (!empty($siralama)): ?>
                            <input type="hidden" name="siralama" value="<?php echo htmlspecialchars($siralama, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                        <?php if ($aramaAcik): ?>
                            <a href="<?php echo htmlspecialchars($listeUrlOlustur(['arama' => '']), ENT_QUOTES, 'UTF-8'); ?>"
                               class="kompakt-arama-temizle" title="Aramayı Temizle">✕</a>
                        <?php endif; ?>
                        <button type="submit" class="kompakt-arama-gonder" title="Ara">↵</button>
                    </div>
                </form>

                <button type="button" class="arac-filtre-btn <?php echo ($aktifFiltreSayisi > 0) ? 'aktif' : ''; ?>"
                        id="filtreToggleBtn" aria-expanded="<?php echo $cekmeceAcik ? 'true' : 'false'; ?>">
                    <span>Filtrele</span>
                    <?php if ($aktifFiltreSayisi > 0): ?>
                        <span class="filtre-adet-rozet"><?php echo $aktifFiltreSayisi; ?></span>
                    <?php endif; ?>
                </button>

                <div class="gorunum-anahtar-grup" role="group" aria-label="Görünüm seçimi">
                    <button type="button" class="gorunum-anahtar-btn aktif" data-gorunum-sec="liste">Liste</button>
                    <button type="button" class="gorunum-anahtar-btn" data-gorunum-sec="matris">Matris</button>
                </div>

                <button type="button" class="arac-filtre-btn arac-rastgele-btn" id="rastgeleGorevBtn" title="Bekleyen görevlerden rastgele birini seçip Süper Odak modunu aç">
                    <span>Rastgele</span>
                </button>

                <button type="button" class="arac-filtre-btn arac-temizlik-btn" id="hizliTemizlikBtn" title="Tamamlanmamış görevleri tek tek hızlıca gözden geçir">
                    <span>⚡ Hızlı Temizlik</span>
                </button>

                <span class="kompakt-mini-sayac">
                    Bekleyen: <strong data-stat="gorev_aktif_bekleyen"><?php echo $aktifBekleyen; ?></strong> · Biten: <strong data-stat="gorev_tamamlanan"><?php echo $istatistik['tamamlanan']; ?></strong>
                </span>
            </div>

            <!-- HIZLI GÖREV EKLE (ÜSTTE İSTEĞE BAĞLI SEÇENEK ÇUBUĞU) -->
            <form method="POST" action="liste.php" id="hizli-ekle" class="gorev-hizli-kutu" data-ajax="gorev-hizli-ekle">
                <?php echo csrfAlaniHtml(); ?>
                <div class="gorev-hizli-secenekler" aria-label="Görev seçenekleri">
                    <div class="hizli-secenek-grup hizli-tarih-grup">
                        <span class="hizli-secenek-etiket">Son Tarih</span>
                        <button type="button" class="hizli-tarih-btn aktif" data-hizli-tarih="<?php echo $bugunTarih; ?>">Bugün</button>
                        <button type="button" class="hizli-tarih-btn" data-hizli-tarih="<?php echo $yarinTarih; ?>">Yarın</button>
                        <?php echo qbTarihSeciciHtmlOlustur([
                            'name'        => 'hedef_tarih',
                            'id'          => 'hizliHedefTarih',
                            'value'       => $bugunTarih,
                            'placeholder' => 'Tarih Seç',
                            'kompakt'     => true,
                            'data_bugun'  => $bugunTarih,
                            'aria_label'  => 'Son Tarih',
                        ]); ?>
                    </div>

                    <label class="hizli-secenek-grup">
                        <span class="hizli-secenek-etiket">Öncelik</span>
                        <select name="oncelik" id="hizliOncelik" class="hizli-secenek-select" aria-label="Öncelik">
                            <option value="Düşük">Düşük</option>
                            <option value="Orta" selected>Orta</option>
                            <option value="Yüksek">Yüksek</option>
                        </select>
                    </label>

                    <label class="hizli-secenek-grup">
                        <span class="hizli-secenek-etiket">Kategori</span>
                        <select name="kategori" id="hizliKategori" class="hizli-secenek-select" aria-label="Kategori">
                            <?php foreach ($tumKategoriler as $kat): ?>
                                <option value="<?php echo htmlspecialchars((string)$kat, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($kat === 'Genel') ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string)$kat, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>

                <div class="gorev-hizli-satir">
                    <input type="text"
                           name="baslik"
                           id="hizliGorevInput"
                           class="gorev-hizli-girdi"
                           placeholder="Görev ekle..."
                           maxlength="150"
                           autocomplete="off"
                           required>
                    <button type="button"
                            id="sesliGorevBtn"
                            class="gorev-sesli-btn"
                            aria-label="Sesli görev ekle"
                            aria-pressed="false"
                            title="Sesle görev yazdır">
                        <svg class="sesli-mikrofon-ikon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="9" y="2" width="6" height="12" rx="3"></rect>
                            <path d="M5 10a7 7 0 0 0 14 0"></path>
                            <line x1="12" y1="17" x2="12" y2="21"></line>
                            <line x1="8" y1="21" x2="16" y2="21"></line>
                        </svg>
                    </button>
                    <button type="submit" name="hizli_gorev_ekle" class="gorev-hizli-btn" title="Görev Ekle">Ekle ↑</button>
                </div>
            </form>

            <div class="gorev-filtre-cekmece" id="gorevFiltreCekmece"<?php echo $cekmeceAcik ? '' : ' hidden'; ?>>
                <div class="filtre-butonlar">
                    <a href="<?php echo htmlspecialchars($listeUrlOlustur(['filtre' => 'tumu']), ENT_QUOTES, 'UTF-8'); ?>"
                       class="filtre-buton <?php echo ($aktifSekmeAnahtari === 'tumu') ? 'filtre-aktif' : ''; ?>">
                        Tümü (<span data-stat="gorev_toplam"><?php echo $istatistik['toplam']; ?></span>)
                    </a>
                    <a href="<?php echo htmlspecialchars($listeUrlOlustur(['filtre' => 'bekleyen']), ENT_QUOTES, 'UTF-8'); ?>"
                       class="filtre-buton <?php echo ($aktifSekmeAnahtari === 'bekleyen') ? 'filtre-aktif' : ''; ?>">
                        Bekleyen (<span data-stat="gorev_bekleyen"><?php echo $istatistik['bekleyen']; ?></span>)
                    </a>
                    <a href="<?php echo htmlspecialchars($listeUrlOlustur(['filtre' => 'devam']), ENT_QUOTES, 'UTF-8'); ?>"
                       class="filtre-buton <?php echo ($aktifSekmeAnahtari === 'devam') ? 'filtre-aktif' : ''; ?>">
                        Devam Eden (<span data-stat="gorev_devam"><?php echo $istatistik['devam_eden']; ?></span>)
                    </a>
                    <a href="<?php echo htmlspecialchars($listeUrlOlustur(['filtre' => 'tamamlanan']), ENT_QUOTES, 'UTF-8'); ?>"
                       class="filtre-buton <?php echo ($aktifSekmeAnahtari === 'tamamlanan') ? 'filtre-aktif' : ''; ?>">
                        Tamamlanan (<span data-stat="gorev_tamamlanan"><?php echo $istatistik['tamamlanan']; ?></span>)
                    </a>
                </div>

                <div class="cekmece-alt-satir">
                    <form method="GET" action="liste.php" class="cekmece-kat-form">
                        <?php if ($filtreAktif): ?>
                            <input type="hidden" name="filtre" value="<?php echo htmlspecialchars($filtre, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                        <?php if ($aramaAcik): ?>
                            <input type="hidden" name="arama" value="<?php echo htmlspecialchars($aramaMetni, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                        <select name="kategori" class="durum-select cekmece-kat-select" onchange="this.form.submit()" aria-label="Kategori filtresi">
                            <option value="">Tüm Kategoriler</option>
                            <?php foreach ($tumKategoriler as $kat): ?>
                                <option value="<?php echo htmlspecialchars((string)$kat, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($secilenKat === $kat) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string)$kat, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="siralama" class="durum-select cekmece-kat-select" onchange="this.form.submit()" aria-label="Sıralama ölçütü">
                            <option value="" <?php echo ($siralama === '') ? 'selected' : ''; ?>>Varsayılan Sıralama</option>
                            <option value="tarih_asc" <?php echo ($siralama === 'tarih_asc') ? 'selected' : ''; ?>>Tarih: Artan (En Yakın)</option>
                            <option value="tarih_desc" <?php echo ($siralama === 'tarih_desc') ? 'selected' : ''; ?>>Tarih: Azalan (En Uzak)</option>
                            <option value="id_desc" <?php echo ($siralama === 'id_desc') ? 'selected' : ''; ?>>ID: Azalan (En Yeni)</option>
                            <option value="id_asc" <?php echo ($siralama === 'id_asc') ? 'selected' : ''; ?>>ID: Artan (En Eski)</option>
                            <option value="alfabe" <?php echo ($siralama === 'alfabe') ? 'selected' : ''; ?>>Başlık: A-Z</option>
                            <?php if ($siralama === 'oncelik'): ?>
                                <option value="oncelik" selected>Öncelik</option>
                            <?php endif; ?>
                        </select>
                    </form>

                    <div class="siralama-butonlar">
                        <span class="siralama-etiket">Sırala:</span>
                        <a href="<?php echo htmlspecialchars($listeUrlOlustur(['siralama' => 'tarih_asc']), ENT_QUOTES, 'UTF-8'); ?>"
                           class="siralama-link <?php echo ($siralama === 'tarih_asc') ? 'siralama-aktif' : ''; ?>">Tarih ↑</a>
                        <a href="<?php echo htmlspecialchars($listeUrlOlustur(['siralama' => 'tarih_desc']), ENT_QUOTES, 'UTF-8'); ?>"
                           class="siralama-link <?php echo ($siralama === 'tarih_desc') ? 'siralama-aktif' : ''; ?>">Tarih ↓</a>
                        <a href="<?php echo htmlspecialchars($listeUrlOlustur(['siralama' => 'id_desc']), ENT_QUOTES, 'UTF-8'); ?>"
                           class="siralama-link <?php echo ($siralama === 'id_desc') ? 'siralama-aktif' : ''; ?>">ID ↓</a>
                        <a href="<?php echo htmlspecialchars($listeUrlOlustur(['siralama' => 'id_asc']), ENT_QUOTES, 'UTF-8'); ?>"
                           class="siralama-link <?php echo ($siralama === 'id_asc') ? 'siralama-aktif' : ''; ?>">ID ↑</a>
                        <?php if ($aramaVeyaFiltreAktif): ?>
                            <a href="liste.php" class="siralama-link cekmece-sifirla">✕ Sıfırla</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- ANA HEDEF TAMAMLAMA SONRASI İSTEĞE BAĞLI KISA KAPANIŞ NOTU -->
        <form method="POST" action="liste.php"
              class="kapanis-notu-kutu"
              id="gorevKapanisNotuForm"
              data-ajax="kapanis-notu-kaydet"
              data-kapanis-aktif="<?php echo !empty($_SESSION['ayarlar']['kapanis_notu_aktif']) ? '1' : '0'; ?>"
              hidden>
            <?php echo csrfAlaniHtml(); ?>
            <input type="hidden" name="kaynak" value="ana_hedef">
            <input type="hidden" name="baslik" id="gorevKapanisBaslik" value="">
            <span class="kapanis-notu-etiket">🐸 Ana Hedef Bitti:</span>
            <input type="text" name="not" id="gorevKapanisInput" class="form-girdi kapanis-notu-girdi" maxlength="240" placeholder="Nasıl geçti? (İsteğe bağlı kısa not...)">
            <button type="submit" class="buton buton-birincil kapanis-notu-btn">Kaydet</button>
            <button type="button" class="buton buton-ikincil kapanis-notu-kapat" data-kapanis-kapat title="Kapat">✕</button>
        </form>

        <!-- GÖREV LİSTESİ & EISENHOWER MATRİSİ -->
        <section class="gorev-listesi" data-aktif-filtre="<?php echo htmlspecialchars($aktifSekmeAnahtari, ENT_QUOTES, 'UTF-8'); ?>">
            <?php
            $matrisKutular = [
                'acil_onemli' => ['baslik' => 'Acil & Önemli (Hemen Yap)', 'sinif' => 'matris-acil-onemli', 'gorevler' => []],
                'onemli'      => ['baslik' => 'Planla (Önemli)', 'sinif' => 'matris-onemli', 'gorevler' => []],
                'acil'        => ['baslik' => 'Hızlı Bitir (Acil)', 'sinif' => 'matris-acil', 'gorevler' => []],
                'beklet'      => ['baslik' => 'Beklet / Ele', 'sinif' => 'matris-beklet', 'gorevler' => []],
            ];
            foreach ($aktifGorevler as $mg) {
                $kutuKod = gorevMatrisKutusuBelirle($mg, $bugunTarih);
                $matrisKutular[$kutuKod]['gorevler'][] = $mg;
            }
            ?>
            <div class="eisenhower-matris" id="eisenhowerMatris" data-efektif-bugun="<?php echo guvenliCikti($bugunTarih); ?>" hidden>
                <?php foreach ($matrisKutular as $kutuKod => $kutuVeri): ?>
                    <div class="matris-kutu <?php echo $kutuVeri['sinif']; ?>" data-matris-kutu="<?php echo guvenliCikti($kutuKod); ?>">
                        <div class="matris-kutu-ust">
                            <h3 class="matris-kutu-baslik"><?php echo guvenliCikti($kutuVeri['baslik']); ?></h3>
                            <span class="matris-kutu-sayi" data-matris-sayi><?php echo count($kutuVeri['gorevler']); ?></span>
                        </div>
                        <div class="matris-kutu-liste" data-matris-liste="<?php echo guvenliCikti($kutuKod); ?>">
                            <?php if (empty($kutuVeri['gorevler'])): ?>
                                <div class="matris-bos">Bu kutuda görev yok.</div>
                            <?php else: ?>
                                <?php foreach ($kutuVeri['gorevler'] as $mg): ?>
                                    <?php echo matrisGorevKartiHtmlOlustur($mg, $mevcutSorgu); ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div id="gorevListeGorunumu">
            <?php if ($sadeceTamamlananGorunumu): ?>
                <div class="gorev-kart-grubu" id="aktifGorevListe">
                    <?php if (empty($filtrelenmisGorevler)): ?>
                        <div class="bos-durum-mini">
                            <div class="bos-durum-mini-metin">
                                <?php if ($aramaVeyaFiltreAktif): ?>
                                    <strong>Arama ve filtre kriterlerine uygun sonuç bulunamadı.</strong>
                                    <span>Farklı bir arama terimi veya filtre seçebilir ya da tüm görevlere dönebilirsin.</span>
                                <?php else: ?>
                                    <strong>Henüz tamamlanan görev yok.</strong>
                                    <span>İlk görevini tamamladığında burada görünecek!</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($aramaVeyaFiltreAktif): ?>
                                <a href="liste.php" class="buton buton-ikincil bos-filtre-temizle-btn">Filtreleri Temizle</a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php foreach ($filtrelenmisGorevler as $gorev): ?>
                            <?php echo gorevKartiHtmlOlustur($gorev, $mevcutSorgu); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="gorev-kart-grubu" id="aktifGorevListe">
                    <?php if (empty($aktifGorevler)): ?>
                        <?php if ($aramaVeyaFiltreAktif && empty($filtrelenmisGorevler)): ?>
                            <div class="bos-durum-mini">
                                <div class="bos-durum-mini-metin">
                                    <strong>Arama ve filtre kriterlerine uygun sonuç bulunamadı.</strong>
                                    <span>Farklı bir arama terimi veya filtre seçebilir ya da tüm görevlere dönebilirsin.</span>
                                </div>
                                <a href="liste.php" class="buton buton-ikincil bos-filtre-temizle-btn">Filtreleri Temizle</a>
                            </div>
                        <?php else: ?>
                            <div class="bos-durum-mini <?php echo !empty($tamamlananGorevler) ? 'bos-durum-tamam' : ''; ?>">
                                <div class="bos-durum-mini-metin">
                                    <strong><?php echo !empty($tamamlananGorevler) ? 'Bugünlük her şey tamam!' : 'Aktif görev listen tertemiz!'; ?></strong>
                                    <span>
                                        <?php if ($aramaAcik || $kategoriAktif): ?>
                                            Seçili kriterlerde yalnızca tamamlanan görevler bulundu.
                                        <?php elseif (!empty($tamamlananGorevler)): ?>
                                            Tüm bekleyen görevlerini bitirdin, harika gidiyorsun.
                                        <?php else: ?>
                                            Yukarıdaki hızlı ekle kutusundan hemen yeni bir hedef ekle.
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <?php if ($aramaVeyaFiltreAktif): ?>
                                    <a href="liste.php" class="buton buton-ikincil bos-filtre-temizle-btn">Filtreleri Temizle</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php foreach ($aktifGorevler as $gorev): ?>
                            <?php echo gorevKartiHtmlOlustur($gorev, $mevcutSorgu); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- TAMAMLANANLAR ALTA KATLAMA BÖLÜMÜ -->
                <div class="tamamlanan-katlama" id="tamamlananKatlama" <?php echo empty($tamamlananGorevler) ? 'hidden' : ''; ?>>
                    <button type="button" class="tamamlanan-katlama-btn" id="tamamlananKatlamaBtn" aria-expanded="<?php echo $tamamlananKatlamaAcik ? 'true' : 'false'; ?>">
                        <span>Tamamlananlar (<span id="tamamlananKatlamaSayi"><?php echo count($tamamlananGorevler); ?></span>)</span>
                        <span class="tamamlanan-katlama-ok" aria-hidden="true">▾</span>
                    </button>
                    <div class="tamamlanan-katlama-icerik" id="tamamlananGorevListe"<?php echo $tamamlananKatlamaAcik ? '' : ' hidden'; ?>>
                        <?php foreach ($tamamlananGorevler as $gorev): ?>
                            <?php echo gorevKartiHtmlOlustur($gorev, $mevcutSorgu); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            </div>
        </section>

    </main>

    <!-- KANIT EKLEME MODALI -->
    <div class="qb-modal-arkaplan" id="kanitModal" hidden role="dialog" aria-modal="true" aria-labelledby="kanitModalBaslik">
        <div class="qb-modal-kutu">
            <div class="qb-modal-ust">
                <h2 class="qb-modal-baslik" id="kanitModalBaslik">Görevi Kanıtla (+%25 Bonus)</h2>
                <button type="button" class="qb-modal-kapat" data-modal-kapat aria-label="Kapat">✕</button>
            </div>
            <p class="kanit-gorev-adi" id="kanitModalGorevAdi"></p>
            <form id="kanitForm" data-ajax="gorev-kanitli" enctype="multipart/form-data">
                <?php echo csrfAlaniHtml(); ?>
                <input type="hidden" name="gorev_id" id="kanitGorevId" value="">
                <div class="form-grup" style="margin-bottom: 14px;">
                    <label for="kanitNotu" class="form-etiket">Kısa Kanıt Notu</label>
                    <textarea name="kanit_notu" id="kanitNotu" class="form-girdi form-textarea" rows="3" maxlength="500"
                              style="min-height: 82px;"
                              placeholder="Neler yaptığını kısaca yaz (veya aşağıdan fotoğraf yükle)..."></textarea>
                </div>
                <div class="form-grup" style="margin-bottom: 10px;">
                    <label for="kanitGorsel" class="form-etiket">Fotoğraf (İsteğe Bağlı)</label>
                    <input type="file" name="kanit_gorsel" id="kanitGorsel" class="form-girdi" accept="image/jpeg,image/png,image/webp">
                </div>
                <p class="kanit-ipucu">Not veya görselden (JPG, PNG, WEBP — maks 3 MB, otomatik küçültülür) en az birini eklemelisin.</p>
                <div class="kanit-uyari" id="kanitUyari" hidden></div>
                <div class="form-aksiyon" style="margin-top: 16px;">
                    <button type="submit" class="buton buton-tamamla">Kanıtla ve Tamamla (+%25)</button>
                    <button type="button" class="buton buton-ikincil" data-modal-kapat>İptal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- KANIT ÖNİZLEME MODALI -->
    <div class="qb-modal-arkaplan" id="kanitOnizlemeModal" hidden role="dialog" aria-modal="true" aria-labelledby="kanitOnizlemeBaslik">
        <div class="qb-modal-kutu">
            <div class="qb-modal-ust">
                <h2 class="qb-modal-baslik" id="kanitOnizlemeBaslik">Kanıt Detayı</h2>
                <button type="button" class="qb-modal-kapat" data-modal-kapat aria-label="Kapat">✕</button>
            </div>
            <p class="kanit-gorev-adi" id="kanitOnizlemeGorev"></p>
            <div class="kanit-onizleme-not" id="kanitOnizlemeNot" hidden></div>
            <div class="kanit-onizleme-gorsel-sarmal" id="kanitOnizlemeGorselSarmal" hidden>
                <img id="kanitOnizlemeImg" class="kanit-onizleme-gorsel" src="" alt="Görev Kanıtı">
            </div>
        </div>
    </div>

    <!-- SÜPER ODAK MODU MODALI (GÖREV KAVANOZU) -->
    <div class="qb-modal-arkaplan" id="superOdakModal" hidden role="dialog" aria-modal="true" aria-labelledby="superOdakModalBaslik">
        <div class="qb-modal-kutu super-odak-kutu">
            <div class="qb-modal-ust">
                <h2 class="qb-modal-baslik" id="superOdakModalBaslik">Süper Odak Modu</h2>
                <button type="button" class="qb-modal-kapat" data-modal-kapat aria-label="Kapat">✕</button>
            </div>
            <div class="super-odak-govde">
                <h3 class="super-odak-gorev-baslik" id="superOdakGorevBaslik"></h3>
                <div class="super-odak-meta" id="superOdakMeta"></div>
            </div>
            <div class="super-odak-aksiyonlar">
                <button type="button" class="buton buton-tamamla" id="superOdakTamamlaBtn">✓ Tamamla</button>
                <a href="pomodoro.php" class="buton buton-birincil" id="superOdakPomodoroLink">Pomodoro Başlat</a>
                <button type="button" class="buton buton-ikincil" id="superOdakBaskaBtn">Başka Seç</button>
            </div>
        </div>
    </div>

    <!-- HIZLI TEMİZLİK MODU MODALI (SPEED RUN) -->
    <div class="qb-modal-arkaplan" id="hizliTemizlikModal" hidden role="dialog" aria-modal="true" aria-labelledby="hizliTemizlikModalBaslik">
        <div class="qb-modal-kutu hizli-temizlik-kutu">
            <div class="qb-modal-ust">
                <h2 class="qb-modal-baslik" id="hizliTemizlikModalBaslik">⚡ Hızlı Temizlik Modu</h2>
                <button type="button" class="qb-modal-kapat" data-modal-kapat aria-label="Kapat">✕</button>
            </div>

            <div class="ht-siralama-cubuk" role="group" aria-label="Görev sıralama modu">
                <button type="button" class="ht-sira-btn aktif" data-ht-sira="kolaydan_zora">Kolaydan Zora</button>
                <button type="button" class="ht-sira-btn" data-ht-sira="zordan_kolaya">Zordan Kolaya</button>
                <button type="button" class="ht-sira-btn" data-ht-sira="rastgele">Rastgele</button>
            </div>

            <div class="ht-ilerleme-alan">
                <div class="ht-ilerleme-ust">
                    <span class="ht-ilerleme-metin" id="htIlerlemeMetin">0 / 0 görev</span>
                    <span class="ht-temizlenen-bilgi">Bu turda temizlenen: <strong id="htTemizlenenSayac">0</strong></span>
                </div>
                <div class="ht-ilerleme-cubuk">
                    <div class="ht-ilerleme-dolgu" id="htIlerlemeBar" style="width: 0%;"></div>
                </div>
            </div>

            <div id="htAktifAlan">
                <div class="ht-gorev-kart">
                    <div class="ht-rozet-satir">
                        <span class="badge badge-kategori" id="htGorevKategori">Genel</span>
                        <span class="badge badge-orta" id="htGorevOncelik">Orta</span>
                        <span class="badge-kurbaga-etiket" id="htGorevAnaHedef" hidden>🐸 Ana Hedef</span>
                        <span class="ht-atlandi-etiket" id="htGorevAtlandiEtiket" hidden>Sonraya atlandı</span>
                    </div>
                    <h3 class="ht-gorev-baslik" id="htGorevBaslik"></h3>
                    <div class="ht-gorev-tarih" id="htGorevTarih"></div>
                </div>

                <div class="ht-aksiyon-grid">
                    <button type="button" class="buton buton-tamamla ht-aksiyon-btn" id="htTamamlaBtn">✓ Tamamla</button>
                    <button type="button" class="buton buton-ikincil ht-aksiyon-btn ht-ertele-btn" id="htErteleBtn">📅 Yarına Ertele</button>
                    <button type="button" class="buton buton-ikincil ht-aksiyon-btn ht-atla-btn" id="htAtlaBtn">⏭ Atla</button>
                    <button type="button" class="buton buton-ikincil ht-aksiyon-btn ht-sil-btn" id="htSilBtn">🗑 Sil</button>
                </div>
            </div>

            <div class="ht-bitis-alan" id="htBitisAlan" hidden>
                <div class="ht-bitis-ikon" aria-hidden="true">🎉</div>
                <h3 class="ht-bitis-baslik">Tüm görevler gözden geçirildi!</h3>
                <p class="ht-bitis-ozet" id="htBitisOzet"></p>
                <button type="button" class="buton buton-birincil" data-modal-kapat>Kapat</button>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
