<?php
// ============================================================
// istatistik.php — Duolingo Ligleri, Başarımlar & İstatistik Paneli
// ============================================================
session_start();
require_once 'functions.php';
varsayilanVerileriYukle();

$tumGorevler = $_SESSION['gorevler'] ?? [];
$tumRutinler = $_SESSION['rutinler'] ?? [];
$toplamXP = (int)($_SESSION['toplam_xp'] ?? 0);

$istatistik = ozetIstatistikHesapla($tumGorevler);
$seviyeBilgi = seviyeHesapla($toplamXP);
$ligBilgi = duolingoLigBelirle($toplamXP);

// Kategori bazlı dağılımı hesapla
$kategoriDagilim = [];
if (is_array($tumGorevler)) {
    foreach ($tumGorevler as $g) {
        $kat = !empty($g['kategori']) ? $g['kategori'] : 'Genel';
        if (!isset($kategoriDagilim[$kat])) {
            $kategoriDagilim[$kat] = 0;
        }
        $kategoriDagilim[$kat]++;
    }
}

// Zorluk bazlı dağılım
$zorlukDagilim = ['Kolay' => 0, 'Orta' => 0, 'Zor' => 0];
if (is_array($tumGorevler)) {
    foreach ($tumGorevler as $g) {
        $z = $g['zorluk'] ?? 'Orta';
        if (isset($zorlukDagilim[$z])) {
            $zorlukDagilim[$z]++;
        }
    }
}

// Rutin istatistikleri
$toplamRutin = is_array($tumRutinler) ? count($tumRutinler) : 0;
$bugunBitenRutin = 0;
$enYuksekStreak = 0;
$toplamTamamlama = 0;

if (is_array($tumRutinler)) {
    foreach ($tumRutinler as $r) {
        if (!empty($r['bugun_tamamlandi'])) {
            $bugunBitenRutin++;
        }
        $stk = (int)($r['en_uzun_streak'] ?? $r['streak'] ?? 0);
        if ($stk > $enYuksekStreak) {
            $enYuksekStreak = $stk;
        }
        $toplamTamamlama += (int)($r['toplam_tamamlama'] ?? 0);
    }
}

$tamamlanmaOrani = ($istatistik['toplam'] > 0) 
    ? round(($istatistik['tamamlanan'] / $istatistik['toplam']) * 100) 
    : 0;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ligler & İstatistikler — QuestBoard</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">
        <h1 class="sayfa-baslik">🏆 Ligler & İstatistik Paneli</h1>

        <!-- DUOLINGO LİG KARTI (Hero Banner) -->
        <section class="duo-lig-kart">
            <div class="duo-lig-ikon"><?php echo $ligBilgi['ikon']; ?></div>
            <div class="duo-lig-bilgi">
                <div class="duo-lig-etiket">ŞU ANKİ LİGİN</div>
                <h2 class="duo-lig-baslik"><?php echo $ligBilgi['ad']; ?></h2>
                <p class="duo-lig-aciklama">
                    Toplam <strong><?php echo $toplamXP; ?> XP</strong> topladın. Seviye <strong><?php echo $seviyeBilgi['seviye']; ?></strong> savaşçısısın!
                </p>
                <div class="duo-lig-asamalar">
                    <span class="lig-adimi <?php echo ($ligBilgi['seviye'] >= 1) ? 'aktif' : ''; ?>">🥉 Bronz</span>
                    <span class="lig-ok">→</span>
                    <span class="lig-adimi <?php echo ($ligBilgi['seviye'] >= 2) ? 'aktif' : ''; ?>">🥈 Gümüş</span>
                    <span class="lig-ok">→</span>
                    <span class="lig-adimi <?php echo ($ligBilgi['seviye'] >= 3) ? 'aktif' : ''; ?>">🥇 Altın</span>
                    <span class="lig-ok">→</span>
                    <span class="lig-adimi <?php echo ($ligBilgi['seviye'] >= 4) ? 'aktif' : ''; ?>">♦️ Yakut</span>
                    <span class="lig-ok">→</span>
                    <span class="lig-adimi <?php echo ($ligBilgi['seviye'] >= 5) ? 'aktif' : ''; ?>">💎 Elmas</span>
                </div>
            </div>
        </section>

        <!-- GENEL ÖZET METRİKLER (Duolingo Stili) -->
        <section class="ozet-panel">
            <div class="ozet-kart ozet-xp">
                <span class="ozet-ikon">⚔️</span>
                <span class="ozet-deger">Seviye <?php echo $seviyeBilgi['seviye']; ?></span>
                <span class="ozet-etiket"><?php echo $toplamXP; ?> Toplam XP</span>
            </div>
            <div class="ozet-kart ozet-tamamlanan">
                <span class="ozet-ikon">📈</span>
                <span class="ozet-deger">%<?php echo $tamamlanmaOrani; ?></span>
                <span class="ozet-etiket">Görev Başarısı</span>
            </div>
            <div class="ozet-kart ozet-streak">
                <span class="ozet-ikon">🔥</span>
                <span class="ozet-deger"><?php echo $enYuksekStreak; ?> Gün</span>
                <span class="ozet-etiket">En Uzun Seri</span>
            </div>
            <div class="ozet-kart ozet-toplam">
                <span class="ozet-ikon">🔁</span>
                <span class="ozet-deger"><?php echo $toplamTamamlama; ?> Kez</span>
                <span class="ozet-etiket">Rutin Yapıldı</span>
            </div>
        </section>

        <!-- KATEGORİ DAĞILIMI (CSS İLE ÇUBUK GRAFİK) -->
        <section class="form-kart" style="margin-bottom: 24px;">
            <h2 class="bolum-baslik" style="text-align: left; margin-bottom: 16px;">📂 Kategori Dağılımı</h2>
            <?php if (empty($kategoriDagilim)): ?>
                <p style="color: var(--metin-soluk);">Henüz kayıtlı kategori bulunmuyor.</p>
            <?php else: ?>
                <?php foreach ($kategoriDagilim as $katAdi => $adet): 
                    $yuzde = ($istatistik['toplam'] > 0) ? round(($adet / $istatistik['toplam']) * 100) : 0;
                ?>
                    <div style="margin-bottom: 14px;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.95rem; font-weight: 900; margin-bottom: 6px;">
                            <span><?php echo guvenliCikti($katAdi); ?> (<?php echo $adet; ?> Görev)</span>
                            <span style="color: var(--kirmizi-ana);">%<?php echo $yuzde; ?></span>
                        </div>
                        <div class="xp-ilerleme-cubuk" style="height: 16px;">
                            <div class="xp-ilerleme-dolgu" style="width: <?php echo $yuzde; ?>%; font-size: 0; min-width: 0;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- ZORLUK DERECESİ DAĞILIMI -->
        <section class="form-kart" style="margin-bottom: 24px;">
            <h2 class="bolum-baslik" style="text-align: left; margin-bottom: 16px;">⚡ Zorluk Derecesine Göre Görevler</h2>
            <div style="display: flex; gap: 16px; flex-wrap: wrap;">
                <div class="mini-kart" style="flex: 1; border-color: #58cc02;">
                    <span class="mini-kart-ikon">✅</span>
                    <span class="mini-kart-deger" style="color: #58cc02;"><?php echo $zorlukDagilim['Kolay']; ?></span>
                    <span class="mini-kart-etiket">Kolay (+10 XP)</span>
                </div>
                <div class="mini-kart" style="flex: 1; border-color: #ff9600;">
                    <span class="mini-kart-ikon">🔶</span>
                    <span class="mini-kart-deger" style="color: #ff9600;"><?php echo $zorlukDagilim['Orta']; ?></span>
                    <span class="mini-kart-etiket">Orta (+25 XP)</span>
                </div>
                <div class="mini-kart" style="flex: 1; border-color: #ff4b4b;">
                    <span class="mini-kart-ikon">⚡</span>
                    <span class="mini-kart-deger" style="color: #ff4b4b;"><?php echo $zorlukDagilim['Zor']; ?></span>
                    <span class="mini-kart-etiket">Zor (+50 XP)</span>
                </div>
            </div>
        </section>

        <!-- TÜM BAŞARIM ROZETLERİ VİTRİNİ -->
        <section class="form-kart">
            <h2 class="bolum-baslik" style="text-align: left; margin-bottom: 16px;">🏆 Başarımlarım</h2>
            <div class="rozet-listesi" style="justify-content: flex-start;">
                <?php
                $tumRozetler = [
                    'ilk_adim'    => ['🌟', 'İlk Adım', 'İlk görevini başarıyla tamamla'],
                    'bes_gorev'   => ['📋', 'Beşli Görev', 'Toplamda 5 görev tamamla'],
                    'on_gorev'    => ['📚', 'Düzenli Çalışkan', 'Toplamda 10 görev tamamla'],
                    'elli_gorev'  => ['🏅', 'Görev Ustası', 'Toplamda 50 görev tamamla'],
                    'savasci'     => ['💪', 'Zorlu Savaşçı', '10 adet zor görev tamamla'],
                    'zor_basla'   => ['🎖️', 'Cesur Hamle', '3 adet zor görev tamamla'],
                    'ates_serisi' => ['🔥', 'Ateş Serisi', 'Bir rutinde 7 günlük seriye ulaş'],
                    'seviye5'     => ['⚔️', 'Deneyimli Savaşçı', '5. Seviyeye ulaş'],
                    'efsane'      => ['🏆', 'QuestBoard Efsanesi', '10. Seviyeye ulaş']
                ];

                $kazanilanlar = $_SESSION['rozetler'] ?? [];

                foreach ($tumRozetler as $key => $rBilgi):
                    $kazandiMi = in_array($key, $kazanilanlar);
                ?>
                    <div class="rozet-item <?php echo $kazandiMi ? 'rozet-kazanildi' : 'rozet-kilitli'; ?>">
                        <span class="rozet-ikon"><?php echo $rBilgi[0]; ?></span>
                        <div>
                            <div class="rozet-isim">
                                <?php echo guvenliCikti($rBilgi[1]); ?>
                                <?php if ($kazandiMi): ?>
                                    <span style="color: #58cc02; font-size: 0.8rem;">✓ AÇIK</span>
                                <?php else: ?>
                                    <span style="color: var(--metin-soluk); font-size: 0.8rem;">🔒 KİLİTLİ</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.8rem; color: var(--metin-ikincil); font-weight: 700;">
                                <?php echo guvenliCikti($rBilgi[2]); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
