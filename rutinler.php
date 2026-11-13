<?php
// ============================================================
// rutinler.php — Duolingo Tarzı Rutin Takibi & Alışkanlık Yolu
// ============================================================
session_start();
require_once 'functions.php';
varsayilanVerileriYukle();

$bugun = date('Y-m-d');
$istekMetodu = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ---- RUTİN TAMAMLAMA / AKSİYONLAR (POST) ----
if ($istekMetodu === 'POST') {
    // Rutin tamamla (+1)
    if (isset($_POST['tamamla_rutin']) && isset($_POST['rutin_id'])) {
        $id = $_POST['rutin_id'];
        if (isset($_SESSION['rutinler']) && is_array($_SESSION['rutinler'])) {
            foreach ($_SESSION['rutinler'] as &$rutin){
                if (($rutin['id'] ?? '') === $id && empty($rutin['bugun_tamamlandi'])) {
                    $rutin['bugun_tamamlandi'] = true;
                    $rutin['toplam_tamamlama'] = (int)($rutin['toplam_tamamlama'] ?? 0) + 1;

                    // Yeni streak hesapla
                    $rutin['streak'] = rutinStreakHesapla($rutin, $bugun);

                    // En uzun streak güncelle
                    $mevcutEnUzun = (int)($rutin['en_uzun_streak'] ?? 0);
                    if ($rutin['streak'] > $mevcutEnUzun) {
                        $rutin['en_uzun_streak'] = $rutin['streak'];
                    }

                    $rutin['son_tamamlama'] = $bugun;

                    // XP kazandır (rutin tamamlama = Kolay görev + streak bonusu)
                    $kazanilanXP = xpHesapla('Kolay', true, $rutin['streak']);
                    $_SESSION['toplam_xp'] = (int)($_SESSION['toplam_xp'] ?? 0) + $kazanilanXP;

                    // Rozet kontrolü
                    $yeniRozetler = rozetKontrolEt($_SESSION);
                    $rozetEki = !empty($yeniRozetler) ? ' | 🏆 YENİ BAŞARIM AÇILDI!' : '';

                    $_SESSION['mesaj'] = '🔥 Harika! Rutini tamamladın: +' . $kazanilanXP . ' XP kazandın! (Serin: ' . $rutin['streak'] . ' gün)' . $rozetEki;
                    $_SESSION['mesaj_tur'] = 'basari';
                    break;
                }
            }
            unset($rutin);
        }
        header('Location: rutinler.php');
        exit;
    }

    // Streak Dondurma (Freeze) Kullanımı
    if (isset($_POST['streak_dondur']) && isset($_POST['rutin_id'])) {
        $id = $_POST['rutin_id'];
        $kalanKalkan = (int)($_SESSION['dondurma_hakki'] ?? 0);

        if ($kalanKalkan > 0 && isset($_SESSION['rutinler']) && is_array($_SESSION['rutinler'])) {
            foreach ($_SESSION['rutinler'] as &$rutin) {
                if (($rutin['id'] ?? '') === $id) {
                    $_SESSION['dondurma_hakki'] = $kalanKalkan - 1;
                    $rutin['son_tamamlama'] = date('Y-m-d', strtotime('-1 day'));
                    $_SESSION['mesaj'] = '❄️ Kalkan Aktif! "' . guvenliCikti($rutin['baslik'] ?? '') . '" serisi dondurularak korundu! Kalan Kalkan: ' . $_SESSION['dondurma_hakki'];
                    $_SESSION['mesaj_tur'] = 'bilgi';
                    break;
                }
            }
            unset($rutin);
        } else {
            $_SESSION['mesaj'] = '⚠️ Dondurma kalkanı hakkınız kalmadı!';
            $_SESSION['mesaj_tur'] = 'hata';
        }
        header('Location: rutinler.php');
        exit;
    }

    // Günlük sıfırlama (yeni gün simülasyonu)
    if (isset($_POST['gunluk_sifirla'])) {
        if (isset($_SESSION['rutinler']) && is_array($_SESSION['rutinler'])) {
            foreach ($_SESSION['rutinler'] as &$rutin) {
                $rutin['bugun_tamamlandi'] = false;
            }
            unset($rutin);
        }
        $_SESSION['mesaj'] = '🔄 Yeni gün başladı! Tüm alışkanlıklar sıfırlandı, hedeflerini tamamla!';
        $_SESSION['mesaj_tur'] = 'bilgi';
        header('Location: rutinler.php');
        exit;
    }
}

// ---- KATEGORİ FİLTRESİ (GET) ----
$kategoriFiltre = $_GET['kategori'] ?? 'tumu';
$tumRutinler = $_SESSION['rutinler'] ?? [];

$filtrelenmisRutinler = [];
$mevcutKategoriler = [];
$bugunTamamlanan = 0;
$enUzunStreak = 0;

if (is_array($tumRutinler)) {
    foreach ($tumRutinler as $r) {
        $kat = $r['kategori'] ?? 'Genel';
        if (!in_array($kat, $mevcutKategoriler)) {
            $mevcutKategoriler[] = $kat;
        }

        if (!empty($r['bugun_tamamlandi'])) {
            $bugunTamamlanan++;
        }

        $stk = (int)($r['en_uzun_streak'] ?? $r['streak'] ?? 0);
        if ($stk > $enUzunStreak) {
            $enUzunStreak = $stk;
        }

        if ($kategoriFiltre === 'tumu' || $kat === $kategoriFiltre) {
            $filtrelenmisRutinler[] = $r;
        }
    }
}

$toplamRutin = count($tumRutinler);
$gunlukYuzde = ($toplamRutin > 0) ? round(($bugunTamamlanan / $toplamRutin) * 100) : 0;
$seviyeBilgi = seviyeHesapla($_SESSION['toplam_xp'] ?? 0);
$dondurmaHakki = $_SESSION['dondurma_hakki'] ?? 0;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alışkanlıklar & Rutin Yolu — QuestBoard</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="sayfa-rutinler">

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <!-- Duolingo Maskot & Motivasyon Bannerı -->
        <section class="duo-banner-kart">
            <div class="duo-maskot-buyuk" role="img" aria-label="GLYPH" title="GLYPH">🧭</div>
            <div class="duo-konusma-kutusu">
                <div class="duo-konusma-baslik">GLYPH diyor ki:</div>
                <p class="duo-konusma-metni">
                    <?php if ($gunlukYuzde >= 100): ?>
                        🎉 <strong>İnanılmazsın!</strong> Bugünün tüm rutinlerini tamamladın ve serini güvenceye aldın!
                    <?php elseif ($bugunTamamlanan > 0): ?>
                        🔥 <strong>Harika ivme!</strong> <?php echo $bugunTamamlanan; ?> rutin bitti, kalan <?php echo ($toplamRutin - $bugunTamamlanan); ?> taneyi de tamamla ve alevi büyüt!
                    <?php else: ?>
                        ⚡ <strong>Ateşi söndürme!</strong> Günlük hedefini tamamlamak için ilk rutinine tıkla ve XP'leri topla!
                    <?php endif; ?>
                </p>
            </div>
        </section>

        <!-- DUOLINGO ÜST ÖZET PANEL -->
        <section class="ozet-panel">
            <div class="ozet-kart ozet-toplam">
                <span class="ozet-ikon">🔁</span>
                <span class="ozet-deger"><?php echo $toplamRutin; ?></span>
                <span class="ozet-etiket">Alışkanlık</span>
            </div>
            <div class="ozet-kart ozet-tamamlanan">
                <span class="ozet-ikon">✅</span>
                <span class="ozet-deger"><?php echo $bugunTamamlanan; ?> / <?php echo $toplamRutin; ?></span>
                <span class="ozet-etiket">Bugün Biten</span>
            </div>
            <div class="ozet-kart ozet-streak">
                <span class="ozet-ikon">🔥</span>
                <span class="ozet-deger"><?php echo $enUzunStreak; ?> Gün</span>
                <span class="ozet-etiket">Rekor Seri</span>
            </div>
            <div class="ozet-kart duo-stat-kalkan">
                <span class="ozet-ikon">🛡️</span>
                <span class="ozet-deger"><?php echo $dondurmaHakki; ?> Hak</span>
                <span class="ozet-etiket">Seri Kalkanı</span>
            </div>
        </section>

        <!-- Günlük İlerleme Çubuğu -->
        <div class="gunluk-ilerleme">
            <div class="gunluk-ilerleme-etiket">
                Günlük Hedef: <strong>%<?php echo $gunlukYuzde; ?></strong> tamamlandı (<?php echo $bugunTamamlanan; ?>/<?php echo $toplamRutin; ?>)
            </div>
            <div class="xp-ilerleme-cubuk">
                <div class="xp-ilerleme-dolgu gunluk-dolgu" style="width: <?php echo $gunlukYuzde; ?>%;">
                    %<?php echo $gunlukYuzde; ?>
                </div>
            </div>
        </div>

        <!-- KATEGORİ FİLTRESİ -->
        <div class="filtre-butonlar rutin-filtre">
            <a href="rutinler.php" class="filtre-buton <?php echo ($kategoriFiltre === 'tumu') ? 'filtre-aktif' : ''; ?>">
                Tümü (<?php echo $toplamRutin; ?>)
            </a>
            <?php foreach ($mevcutKategoriler as $kat): ?>
                <a href="rutinler.php?kategori=<?php echo urlencode($kat); ?>"
                   class="filtre-buton <?php echo ($kategoriFiltre === $kat) ? 'filtre-aktif' : ''; ?>">
                    <?php echo guvenliCikti($kat); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- DUOLINGO RUTİN KARTLARI (Yol Haritası Tarzı) -->
        <section class="rutin-grid">
            <?php if (empty($filtrelenmisRutinler)): ?>
                <div class="bos-durum">
                    <div class="bos-durum-ikon glyph-maskot" role="img" aria-label="GLYPH" title="GLYPH">🧭</div>
                    <h3>Henüz rutin bulunamadı!</h3>
                    <p>Kendine yeni bir alışkanlık hedefi koy ve macerayı başlat!</p>
                    <a href="ekle.php?tur=rutin" class="buton buton-birincil">➕ Yeni Rutin Ekle</a>
                </div>
            <?php else: ?>
                <?php foreach ($filtrelenmisRutinler as $rutin): ?>
                    <?php
                    $hedefGun = max(1, (int)($rutin['hedef_gun'] ?? 30));
                    $toplamTamam = (int)($rutin['toplam_tamamlama'] ?? 0);
                    $ilerlemeYuzde = min(round(($toplamTamam / $hedefGun) * 100), 100);
                    $tamamlandi = !empty($rutin['bugun_tamamlandi']);
                    $streak = (int)($rutin['streak'] ?? 0);

                    // SVG dairesel ilerleme matematiği
                    $yaricap = 50;
                    $cevre = 2 * M_PI * $yaricap; // ~314.16
                    $offset = $cevre - ($cevre * ($ilerlemeYuzde / 100));

                    // Seri seviyesine göre Duolingo renkleri
                    if ($streak >= 14) {
                        $cemberRenk = '#ffc800'; // Altın sarısı
                        $cemberGolge = '#e5b400';
                    } elseif ($streak >= 7) {
                        $cemberRenk = '#ff9600'; // Ateş turuncusu
                        $cemberGolge = '#d97f00';
                    } else {
                        $cemberRenk = '#ff4b4b'; // Duolingo kırmızısı
                        $cemberGolge = '#d32f2f';
                    }
                    ?>

                    <div class="rutin-kart <?php echo $tamamlandi ? 'rutin-kart-tamamlandi' : ''; ?>">
                        
                        <!-- Duolingo Ünite Dairesi / SVG Progress -->
                        <div class="duo-cember-sarmal">
                            <svg class="duo-svg-cember" viewBox="0 0 120 120">
                                <!-- Arka plan halkası -->
                                <circle cx="60" cy="60" r="<?php echo $yaricap; ?>"
                                        class="duo-cember-bg" stroke-width="10"/>
                                <!-- Dinamik İlerleme Halkası (Tepeden başlar) -->
                                <circle cx="60" cy="60" r="<?php echo $yaricap; ?>"
                                        class="duo-cember-bar"
                                        stroke="<?php echo $tamamlandi ? '#58cc02' : $cemberRenk; ?>"
                                        stroke-width="10"
                                        stroke-dasharray="<?php echo $cevre; ?>"
                                        stroke-dashoffset="<?php echo $offset; ?>"
                                        transform="rotate(-90 60 60)"/>
                            </svg>
                            <div class="duo-cember-dugme <?php echo $tamamlandi ? 'duo-dugme-tamam' : ''; ?>">
                                <span class="duo-dugme-ikon"><?php echo $rutin['ikon'] ?? '📋'; ?></span>
                            </div>
                        </div>

                        <!-- Rutin Bilgileri -->
                        <h3 class="rutin-baslik"><?php echo guvenliCikti($rutin['baslik'] ?? 'İsimsiz Rutin'); ?></h3>
                        <span class="rutin-kategori">📂 <?php echo guvenliCikti($rutin['kategori'] ?? 'Genel'); ?></span>

                        <!-- Seri Göstergesi -->
                        <div class="rutin-streak">
                            🔥 <strong><?php echo $streak; ?></strong> GÜN SERİ
                        </div>

                        <!-- İstatistik Bilgisi -->
                        <div class="rutin-istatistik">
                            <span>🎯 İlerleme: <strong>%<?php echo $ilerlemeYuzde; ?></strong> (<?php echo $toplamTamam; ?>/<?php echo $hedefGun; ?> Gün)</span>
                            <span>🏆 Rekor: <strong><?php echo (int)($rutin['en_uzun_streak'] ?? 0); ?></strong> Gün</span>
                        </div>

                        <!-- Aksiyon Butonları (Hatalar Giderildi) -->
                        <div class="rutin-aksiyonlar">
                            <?php if (!$tamamlandi): ?>
                                <form method="POST" action="rutinler.php" style="width: 100%;">
                                    <input type="hidden" name="rutin_id" value="<?php echo guvenliCikti($rutin['id'] ?? ''); ?>">
                                    <button type="submit" name="tamamla_rutin" class="buton buton-tamamla" onclick="calDuoSesi('basari')">
                                        ⚡ +1 TAMAMLA
                                    </button>
                                </form>
                            <?php else: ?>
                                <div class="rutin-tamamlandi-etiket">
                                    <span style="font-size: 1.2rem;">🌟</span> BUGÜN TAMAMLANDI!
                                </div>
                            <?php endif; ?>

                            <div class="rutin-ikincil-aksiyonlar">
                                <?php if ($dondurmaHakki > 0 && !$tamamlandi): ?>
                                    <form method="POST" action="rutinler.php">
                                        <input type="hidden" name="rutin_id" value="<?php echo guvenliCikti($rutin['id'] ?? ''); ?>">
                                        <button type="submit" name="streak_dondur" class="buton-ikon duo-btn-kalkan" title="Seriyi dondur ve koru">
                                            ❄️ Kalkan Kullan
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <!-- Silme Formu -->
                                <form method="POST" action="sil.php" onsubmit="return confirm('Bu rutini silmek istediğinize emin misiniz?');">
                                    <input type="hidden" name="tur" value="rutin">
                                    <input type="hidden" name="id" value="<?php echo guvenliCikti($rutin['id'] ?? ''); ?>">
                                    <input type="hidden" name="donus" value="rutinler.php">
                                    <button type="submit" class="buton-sil-kucuk" title="Rutini Sil">
                                        🗑️ Sil
                                    </button>
                                </form>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- Alt Aksiyonlar -->
        <div class="alt-aksiyon rutin-alt-aksiyonlar">
            <a href="ekle.php?tur=rutin" class="buton buton-birincil">➕ Yeni Rutin Ekle</a>
            <form method="POST" action="rutinler.php" style="display: inline;">
                <button type="submit" name="gunluk_sifirla" class="buton buton-ikincil"
                        onclick="return confirm('Tüm rutinlerin bugünkü tamamlama durumu sıfırlanacak. Yeni bir güne geçmek istiyor musunuz?');">
                    🔄 Günlük Durumu Sıfırla
                </button>
            </form>
        </div>

    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>