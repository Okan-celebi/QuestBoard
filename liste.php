<?php
// ============================================================
// liste.php — Görev Listesi, Filtreleme, Arama, Sıralama ve Özet Panel
// ============================================================
session_start();
require_once 'functions.php';
varsayilanVerileriYukle();

// ---- DURUM DEĞİŞTİRME / HIZLI TAMAMLAMA (POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Tek tıkla tamamlama / geri alma veya dropdown ile durum değiştirme
    if (isset($_POST['durum_degistir']) && isset($_POST['gorev_id'])) {
        $id = $_POST['gorev_id'];
        
        // Hızlı toggle (tamamla / geri al) mi yoksa dropdown mı?
        $yeniDurum = $_POST['yeni_durum'] ?? null;
        $izinliDurumlar = ['Planlanan', 'Devam Ediyor', 'Tamamlandı', 'Ertelendi'];

        foreach ($_SESSION['gorevler'] as &$gorev) {
            if ($gorev['id'] === $id) {
                $eskiDurum = $gorev['durum'];

                // Eğer yeni durum belirtilmemişse toggle et (Tamamlandı <-> Planlanan)
                if ($yeniDurum === null) {
                    $yeniDurum = ($eskiDurum === 'Tamamlandı') ? 'Planlanan' : 'Tamamlandı';
                }

                if (in_array($yeniDurum, $izinliDurumlar)) {
                    $gorev['durum'] = $yeniDurum;

                    // Tamamlandı olarak işaretleniyorsa XP ver
                    if ($yeniDurum === 'Tamamlandı' && $eskiDurum !== 'Tamamlandı') {
                        $zamaninda = (!empty($gorev['hedef_tarih']) && date('Y-m-d') <= $gorev['hedef_tarih']);
                        $kazanilanXP = xpHesapla($gorev['zorluk'], $zamaninda, 0);
                        $gorev['xp'] = $kazanilanXP;
                        $_SESSION['toplam_xp'] += $kazanilanXP;

                        // Rozet kontrolü
                        $yeniRozetler = rozetKontrolEt($_SESSION);
                        if (!empty($yeniRozetler)) {
                            $rozetIsimleri = [];
                            foreach ($yeniRozetler as $r) {
                                $rozetIsimleri[] = $r['ikon'] . ' ' . $r['isim'];
                            }
                            $_SESSION['mesaj'] = '🎉 Görev tamamlandı! +' . $kazanilanXP . ' XP | Yeni Rozet: ' . implode(', ', $rozetIsimleri);
                        } else {
                            $_SESSION['mesaj'] = '🎉 Görev tamamlandı! +' . $kazanilanXP . ' XP kazandın!';
                        }
                        $_SESSION['mesaj_tur'] = 'basari';

                    } elseif ($eskiDurum === 'Tamamlandı' && $yeniDurum !== 'Tamamlandı') {
                        // Tamamlandıdan geri alınıyorsa XP düş
                        $eskiXP = $gorev['xp'] ?? 0;
                        $_SESSION['toplam_xp'] = max(0, $_SESSION['toplam_xp'] - $eskiXP);
                        $gorev['xp'] = 0;
                        $_SESSION['mesaj'] = 'Görev durumu "' . $yeniDurum . '" olarak güncellendi.';
                        $_SESSION['mesaj_tur'] = 'bilgi';
                    } else {
                        $_SESSION['mesaj'] = 'Görev durumu güncellendi.';
                        $_SESSION['mesaj_tur'] = 'bilgi';
                    }
                }
                break;
            }
        }
        unset($gorev);

        // Mevcut filtre ve aramayı koruyarak geri yönlendir
        $paramDizisi = [];
        if (!empty($_GET['filtre'])) $paramDizisi['filtre'] = $_GET['filtre'];
        if (!empty($_GET['siralama'])) $paramDizisi['siralama'] = $_GET['siralama'];
        if (!empty($_GET['arama'])) $paramDizisi['arama'] = $_GET['arama'];
        $queryString = !empty($paramDizisi) ? '?' . http_build_query($paramDizisi) : '';

        header('Location: liste.php' . $queryString);
        exit;
    }
}

// ---- FİLTRELEME & ARAMA (GET) ----
$filtre     = isset($_GET['filtre']) ? $_GET['filtre'] : 'tumu';
$siralama   = isset($_GET['siralama']) ? $_GET['siralama'] : 'tarih';
$aramaMetni = isset($_GET['arama']) ? trim($_GET['arama']) : '';
$secilenKat = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';

// Görevleri al
$gorevler = $_SESSION['gorevler'];

// 1. Arama uygula
if (!empty($aramaMetni)) {
    $gorevler = gorevAra($gorevler, $aramaMetni);
}

// 2. Kategori filtresi
if (!empty($secilenKat) && $secilenKat !== 'tumu') {
    $gorevler = array_filter($gorevler, function($g) use ($secilenKat) {
        return ($g['kategori'] ?? '') === $secilenKat;
    });
}

// 3. Durum filtresi
$filtrelenmisGorevler = [];
foreach ($gorevler as $gorev) {
    switch ($filtre) {
        case 'tamamlanan':
            if ($gorev['durum'] === 'Tamamlandı') $filtrelenmisGorevler[] = $gorev;
            break;
        case 'bekleyen':
            if ($gorev['durum'] === 'Planlanan' || $gorev['durum'] === 'Ertelendi') $filtrelenmisGorevler[] = $gorev;
            break;
        case 'devam':
            if ($gorev['durum'] === 'Devam Ediyor') $filtrelenmisGorevler[] = $gorev;
            break;
        case 'tumu':
        default:
            $filtrelenmisGorevler[] = $gorev;
            break;
    }
}

// 4. Sırala (usort)
usort($filtrelenmisGorevler, function($a, $b) use ($siralama) {
    switch ($siralama) {
        case 'oncelik':
            $agirlik = ['Yüksek' => 3, 'Orta' => 2, 'Düşük' => 1];
            $agirlikA = $agirlik[$a['oncelik']] ?? 0;
            $agirlikB = $agirlik[$b['oncelik']] ?? 0;
            return $agirlikB - $agirlikA; // Yüksek öncelik önce
        case 'zorluk':
            $zAgirlik = ['Zor' => 3, 'Orta' => 2, 'Kolay' => 1];
            $zA = $zAgirlik[$a['zorluk']] ?? 0;
            $zB = $zAgirlik[$b['zorluk']] ?? 0;
            return $zB - $zA;
        case 'alfabe':
            return strcmp(mb_strtolower($a['baslik'], 'UTF-8'), mb_strtolower($b['baslik'], 'UTF-8'));
        case 'tarih':
        default:
            $tarihA = !empty($a['hedef_tarih']) ? $a['hedef_tarih'] : '9999-12-31';
            $tarihB = !empty($b['hedef_tarih']) ? $b['hedef_tarih'] : '9999-12-31';
            return strcmp($tarihA, $tarihB);
    }
});

// Özet istatistikler (tüm görevlerden hesaplanır)
$istatistik = ozetIstatistikHesapla($_SESSION['gorevler']);
$seviyeBilgi = seviyeHesapla($_SESSION['toplam_xp']);
$tumKategoriler = kategorileriGetir();

// O anki sorgu dizesini oluştur (silme/yönlendirme dönüşleri için)
$mevcutSorgu = $_SERVER['QUERY_STRING'] ? 'liste.php?' . $_SERVER['QUERY_STRING'] : 'liste.php';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Görev Listesi — QuestBoard</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <h1 class="sayfa-baslik">📋 Görev Paneli</h1>

        <!-- ÜST ÖZET PANEL -->
        <section class="ozet-panel">
            <div class="ozet-kart ozet-toplam">
                <span class="ozet-ikon">📋</span>
                <span class="ozet-deger"><?php echo $istatistik['toplam']; ?></span>
                <span class="ozet-etiket">Toplam Görev</span>
            </div>
            <div class="ozet-kart ozet-tamamlanan">
                <span class="ozet-ikon">✅</span>
                <span class="ozet-deger"><?php echo $istatistik['tamamlanan']; ?></span>
                <span class="ozet-etiket">Tamamlanan</span>
            </div>
            <div class="ozet-kart ozet-bekleyen">
                <span class="ozet-ikon">⏳</span>
                <span class="ozet-deger"><?php echo $istatistik['bekleyen']; ?></span>
                <span class="ozet-etiket">Bekleyen</span>
            </div>
            <div class="ozet-kart ozet-devam">
                <span class="ozet-ikon">🔄</span>
                <span class="ozet-deger"><?php echo $istatistik['devam_eden']; ?></span>
                <span class="ozet-etiket">Devam Eden</span>
            </div>
            <div class="ozet-kart ozet-xp">
                <span class="ozet-ikon">✨</span>
                <span class="ozet-deger"><?php echo $_SESSION['toplam_xp']; ?> XP</span>
                <span class="ozet-etiket">Lv.<?php echo $seviyeBilgi['seviye']; ?></span>
            </div>
        </section>

        <!-- XP İLERLEME ÇUBUĞU -->
        <div class="xp-ilerleme-container xp-ilerleme-kucuk">
            <div class="xp-ilerleme-cubuk">
                <div class="xp-ilerleme-dolgu" style="width: <?php echo $seviyeBilgi['yuzde']; ?>%;">
                    <?php echo $seviyeBilgi['mevcutXP']; ?>/<?php echo $seviyeBilgi['gerekliXP']; ?> XP (%<?php echo $seviyeBilgi['yuzde']; ?>)
                </div>
            </div>
        </div>

        <!-- ARAMA VE FİLTRE -->
        <section class="filtre-panel">
            <!-- Arama Kutusu & Kategori Seçimi -->
            <form method="GET" action="liste.php" class="arama-form">
                <input type="text" name="arama" class="arama-girdi"
                       placeholder="🔍 Başlık, detay veya kategori ara..."
                       value="<?php echo guvenliCikti($aramaMetni); ?>">
                
                <select name="kategori" class="durum-select" onchange="this.form.submit()">
                    <option value="">📂 Tüm Kategoriler</option>
                    <?php foreach ($tumKategoriler as $kat): ?>
                        <option value="<?php echo guvenliCikti($kat); ?>" <?php echo ($secilenKat === $kat) ? 'selected' : ''; ?>>
                            <?php echo guvenliCikti($kat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <?php if (!empty($filtre) && $filtre !== 'tumu'): ?>
                    <input type="hidden" name="filtre" value="<?php echo guvenliCikti($filtre); ?>">
                <?php endif; ?>
                <?php if (!empty($siralama) && $siralama !== 'tarih'): ?>
                    <input type="hidden" name="siralama" value="<?php echo guvenliCikti($siralama); ?>">
                <?php endif; ?>

                <button type="submit" class="buton buton-kucuk">Ara</button>
                <?php if (!empty($aramaMetni) || !empty($secilenKat)): ?>
                    <a href="liste.php?filtre=<?php echo guvenliCikti($filtre); ?>" class="buton buton-kucuk buton-temizle" title="Filtreleri Temizle">✕</a>
                <?php endif; ?>
            </form>

            <!-- Durum Filtresi Butonları -->
            <div class="filtre-butonlar">
                <a href="liste.php?siralama=<?php echo guvenliCikti($siralama); ?>"
                   class="filtre-buton <?php echo ($filtre === 'tumu') ? 'filtre-aktif' : ''; ?>">
                    Tümü (<?php echo $istatistik['toplam']; ?>)
                </a>
                <a href="liste.php?filtre=tamamlanan&siralama=<?php echo guvenliCikti($siralama); ?>"
                   class="filtre-buton <?php echo ($filtre === 'tamamlanan') ? 'filtre-aktif' : ''; ?>">
                    ✅ Tamamlanan (<?php echo $istatistik['tamamlanan']; ?>)
                </a>
                <a href="liste.php?filtre=devam&siralama=<?php echo guvenliCikti($siralama); ?>"
                   class="filtre-buton <?php echo ($filtre === 'devam') ? 'filtre-aktif' : ''; ?>">
                    🔄 Devam Eden (<?php echo $istatistik['devam_eden']; ?>)
                </a>
                <a href="liste.php?filtre=bekleyen&siralama=<?php echo guvenliCikti($siralama); ?>"
                   class="filtre-buton <?php echo ($filtre === 'bekleyen') ? 'filtre-aktif' : ''; ?>">
                    ⏳ Bekleyen (<?php echo $istatistik['bekleyen']; ?>)
                </a>
            </div>

            <!-- Sıralama Seçenekleri -->
            <div class="siralama-butonlar">
                <span class="siralama-etiket">Sırala:</span>
                <a href="liste.php?filtre=<?php echo guvenliCikti($filtre); ?>&siralama=tarih&kategori=<?php echo urlencode($secilenKat); ?>"
                   class="siralama-link <?php echo ($siralama === 'tarih') ? 'siralama-aktif' : ''; ?>">📅 Tarih</a>
                <a href="liste.php?filtre=<?php echo guvenliCikti($filtre); ?>&siralama=oncelik&kategori=<?php echo urlencode($secilenKat); ?>"
                   class="siralama-link <?php echo ($siralama === 'oncelik') ? 'siralama-aktif' : ''; ?>">🎯 Öncelik</a>
                <a href="liste.php?filtre=<?php echo guvenliCikti($filtre); ?>&siralama=zorluk&kategori=<?php echo urlencode($secilenKat); ?>"
                   class="siralama-link <?php echo ($siralama === 'zorluk') ? 'siralama-aktif' : ''; ?>">⚡ Zorluk</a>
                <a href="liste.php?filtre=<?php echo guvenliCikti($filtre); ?>&siralama=alfabe&kategori=<?php echo urlencode($secilenKat); ?>"
                   class="siralama-link <?php echo ($siralama === 'alfabe') ? 'siralama-aktif' : ''; ?>">🔤 A-Z</a>
            </div>
        </section>

        <!-- GÖREV LİSTESİ -->
        <section class="gorev-listesi">
            <?php if (empty($filtrelenmisGorevler)): ?>
                <!-- Boş Durum -->
                <div class="bos-durum">
                    <div class="bos-durum-ikon">📭</div>
                    <h3>Henüz görev bulunamadı!</h3>
                    <p>
                        <?php if (!empty($aramaMetni) || !empty($secilenKat)): ?>
                            Arama kriterlerinize uygun görev bulunamadı.
                        <?php else: ?>
                            İlk görevini ekleyerek maceraya başla! 🚀
                        <?php endif; ?>
                    </p>
                    <a href="ekle.php" class="buton buton-birincil">➕ Yeni Görev Ekle</a>
                </div>
            <?php else: ?>
                <!-- Görev Kartları (PHP foreach döngüsü) -->
                <?php foreach ($filtrelenmisGorevler as $gorev): ?>
                    <?php
                    $tarihDurum = tarihDurumunuBelirle($gorev['hedef_tarih']);
                    $tamamlandi = ($gorev['durum'] === 'Tamamlandı');
                    ?>
                    <div class="gorev-kart <?php echo $tamamlandi ? 'gorev-kart-tamamlandi' : ''; ?> <?php echo $tarihDurum['sinif']; ?>">
                        
                        <!-- Sol: Hızlı Tamamla Butonu -->
                        <div class="gorev-kart-sol">
                            <form method="POST" action="<?php echo guvenliCikti($mevcutSorgu); ?>" style="display:inline;">
                                <input type="hidden" name="gorev_id" value="<?php echo guvenliCikti($gorev['id']); ?>">
                                <input type="hidden" name="durum_degistir" value="1">
                                <button type="submit" 
                                        class="hizli-tamamla-btn <?php echo $tamamlandi ? 'tamamlandi' : ''; ?>" 
                                        title="<?php echo $tamamlandi ? 'Geri Al' : 'Tamamlandı Olarak İşaretle'; ?>">
                                    <?php echo $tamamlandi ? '✓' : ''; ?>
                                </button>
                            </form>
                        </div>

                        <!-- Orta: Görev Bilgileri -->
                        <div class="gorev-kart-orta">
                            <h3 class="gorev-baslik <?php echo $tamamlandi ? 'ustu-cizili' : ''; ?>">
                                <?php echo guvenliCikti($gorev['baslik']); ?>
                            </h3>
                            <div class="gorev-rozetler">
                                <?php echo oncelikRozetiOlustur($gorev['oncelik']); ?>
                                <?php echo zorlukRozetiOlustur($gorev['zorluk']); ?>
                                <span class="badge badge-kategori">📂 <?php echo guvenliCikti($gorev['kategori']); ?></span>
                                <?php echo durumRozetiOlustur($gorev['durum']); ?>
                            </div>
                            <?php if (!empty($gorev['detay'])): ?>
                                <p class="gorev-detay"><?php echo guvenliCikti($gorev['detay']); ?></p>
                            <?php endif; ?>
                            <div class="gorev-meta">
                                <?php if (!empty($gorev['hedef_tarih'])): ?>
                                    <span class="gorev-tarih <?php echo $tarihDurum['sinif']; ?>">
                                        📅 <?php echo guvenliCikti($gorev['hedef_tarih']); ?>
                                        <?php if (!empty($tarihDurum['mesaj'])): ?>
                                            — <strong><?php echo guvenliCikti($tarihDurum['mesaj']); ?></strong>
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($gorev['xp']) && $gorev['xp'] > 0): ?>
                                    <span class="gorev-xp">✨ +<?php echo $gorev['xp']; ?> XP</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Sağ: Durum Değiştirme, Düzenle ve Silme Aksiyonları -->
                        <div class="gorev-kart-sag">
                            <!-- Durum Dropdown Formu -->
                            <form method="POST" action="<?php echo guvenliCikti($mevcutSorgu); ?>" class="durum-form">
                                <input type="hidden" name="gorev_id" value="<?php echo guvenliCikti($gorev['id']); ?>">
                                <input type="hidden" name="durum_degistir" value="1">
                                <select name="yeni_durum" class="durum-select" onchange="this.form.submit()" title="Durumu Değiştir">
                                    <option value="Planlanan" <?php echo ($gorev['durum'] === 'Planlanan') ? 'selected' : ''; ?>>📌 Planlanan</option>
                                    <option value="Devam Ediyor" <?php echo ($gorev['durum'] === 'Devam Ediyor') ? 'selected' : ''; ?>>🔄 Devam Ediyor</option>
                                    <option value="Tamamlandı" <?php echo ($gorev['durum'] === 'Tamamlandı') ? 'selected' : ''; ?>>✔️ Tamamlandı</option>
                                    <option value="Ertelendi" <?php echo ($gorev['durum'] === 'Ertelendi') ? 'selected' : ''; ?>>⏸️ Ertelendi</option>
                                </select>
                            </form>

                            <div class="gorev-kart-butonlar">
                                <!-- Düzenle Butonu -->
                                <a href="duzenle.php?id=<?php echo guvenliCikti($gorev['id']); ?>" class="buton-ikon" title="Görevi Düzenle">
                                    ✏️
                                </a>

                                <!-- Silme Formu (Doğrudan sil.php üzerinden POST ile çalışır) -->
                                <form method="POST" action="sil.php"
                                      onsubmit="return confirm('Bu görevi silmek istediğinize emin misiniz?');">
                                    <input type="hidden" name="tur" value="gorev">
                                    <input type="hidden" name="id" value="<?php echo guvenliCikti($gorev['id']); ?>">
                                    <input type="hidden" name="donus" value="<?php echo guvenliCikti($mevcutSorgu); ?>">
                                    <button type="submit" class="buton-sil" title="Görevi Sil">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- Alt Aksiyon -->
        <div class="alt-aksiyon">
            <a href="ekle.php" class="buton buton-birincil buton-buyuk">➕ Yeni Görev Ekle</a>
        </div>

    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
