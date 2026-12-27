<?php
// ============================================================
// index.php — Günlük Kontrol Paneli (Dashboard)
// ============================================================
session_start();
require_once __DIR__ . '/inc/db.php';
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();

$stmt = $pdo->prepare('SELECT * FROM gorevler WHERE kullanici_id = ? ORDER BY ana_hedef DESC, id DESC');
$stmt->execute([aktifKullaniciId()]);
$tumGorevler  = $stmt->fetchAll();
$tumRutinler  = $_SESSION['rutinler'] ?? [];
$istatistik   = ozetIstatistikHesapla($tumGorevler);
$haftalikPuan = (int)($_SESSION['haftalik_puan'] ?? 0);

// En uzun seri (rekor)
$enUzunSeri = 0;
foreach ($tumRutinler as $r) {
    $enUzunSeri = max($enUzunSeri, (int)($r['en_uzun_streak'] ?? $r['streak'] ?? 0));
}

// Bekleyen görevler: tamamlanmamış, hedef tarihe göre sıralı ilk 4
$bekleyenGorevler = array_values(array_filter($tumGorevler, function($g) {
    return ($g['durum'] ?? '') !== 'Tamamlandı';
}));
usort($bekleyenGorevler, function($a, $b) {
    $aAna = !empty($a['ana_hedef']) ? 1 : 0;
    $bAna = !empty($b['ana_hedef']) ? 1 : 0;
    if ($aAna !== $bAna) {
        return $bAna <=> $aAna;
    }
    $ta = !empty($a['hedef_tarih']) ? $a['hedef_tarih'] : '9999-12-31';
    $tb = !empty($b['hedef_tarih']) ? $b['hedef_tarih'] : '9999-12-31';
    return strcmp($ta, $tb);
});
$toplamBekleyen   = count($bekleyenGorevler);
$bekleyenGorevler = array_slice($bekleyenGorevler, 0, 4);

// Bugün henüz tamamlanmamış rutinler
$bugunRutinler = array_values(array_filter($tumRutinler, function($r) {
    return empty($r['bugun_tamamlandi']);
}));
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuestBoard — Günlük Panom</title>
    <link rel="stylesheet" href="<?php echo guvenliCikti(varlikUrl('assets/style.css')); ?>">
</head>
<body class="sayfa-anasayfa">

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <!-- 4 Özet Mini Kart -->
        <section class="ozet-panel">
            <div class="ozet-kart ozet-toplam">
                <span class="ozet-deger" data-stat="gorev_toplam"><?php echo $istatistik['toplam']; ?></span>
                <span class="ozet-etiket">Toplam Görev</span>
            </div>
            <div class="ozet-kart ozet-tamamlanan">
                <span class="ozet-deger" data-stat="gorev_tamamlanan"><?php echo $istatistik['tamamlanan']; ?></span>
                <span class="ozet-etiket">Tamamlanan</span>
            </div>
            <div class="ozet-kart ozet-xp">
                <span class="ozet-deger" data-stat="haftalik_puan"><?php echo $haftalikPuan; ?></span>
                <span class="ozet-etiket">Haftalık Puan</span>
            </div>
            <div class="ozet-kart ozet-streak">
                <span class="ozet-deger">🔥 <span data-stat="rekor_seri"><?php echo $enUzunSeri; ?></span> Gün</span>
                <span class="ozet-etiket">En Uzun Seri</span>
            </div>
        </section>

        <!-- Bugün Bekleyen Görevler -->
        <section class="pano-kart">
            <div class="pano-kart-ust">
                <h2 class="pano-kart-baslik">Bugün Bekleyen Görevler</h2>
                <div class="pano-kart-linkler">
                    <a href="liste.php?filtre=bekleyen" class="pano-link">Tümünü Gör →</a>
                    <a href="liste.php#hizli-ekle" class="pano-link pano-link-ekle">+ Ekle</a>
                </div>
            </div>

            <?php if (empty($bekleyenGorevler)): ?>
                <div class="pano-bos">Bekleyen görevin yok. Yeni bir hedef ekleyerek puan kazanmaya devam et!</div>
            <?php else: ?>
                <ul class="pano-liste">
                    <?php foreach ($bekleyenGorevler as $g):
                        $tarihDurum = tarihDurumunuBelirle($g['hedef_tarih'] ?? '');
                    ?>
                        <li class="pano-satir">
                            <div class="pano-satir-sol">
                                <span class="pano-satir-baslik"><?php echo htmlspecialchars((string)($g['baslik'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                <div class="pano-satir-meta">
                                    <?php echo oncelikRozetiOlustur($g['oncelik'] ?? ''); ?>
                                    <?php if (!empty($g['hedef_tarih'])): ?>
                                        <span class="pano-tarih <?php echo htmlspecialchars((string)($tarihDurum['sinif'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars((string)$g['hedef_tarih'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?php if (!empty($tarihDurum['mesaj'])): ?>
                                                · <?php echo htmlspecialchars((string)$tarihDurum['mesaj'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="pano-puan">+<?php echo haftalikPuanHesapla(); ?> Puan</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <!-- Bugünün Alışkanlıkları -->
        <section class="pano-kart">
            <div class="pano-kart-ust">
                <h2 class="pano-kart-baslik">Bugünün Alışkanlıkları</h2>
                <div class="pano-kart-linkler">
                    <a href="rutinler.php" class="pano-link">Alışkanlıklara Git →</a>
                </div>
            </div>

            <?php if (empty($bugunRutinler)): ?>
                <div class="pano-bos">Bugünün tüm alışkanlıklarını tamamladın. Serin güvende!</div>
            <?php else: ?>
                <ul class="pano-liste">
                    <?php foreach ($bugunRutinler as $r): ?>
                        <li class="pano-satir">
                            <div class="pano-satir-sol pano-rutin">
                                <span class="pano-rutin-ikon"><?php echo guvenliCikti($r['ikon'] ?? '📋'); ?></span>
                                <div>
                                    <span class="pano-satir-baslik"><?php echo guvenliCikti($r['baslik'] ?? 'İsimsiz Rutin'); ?></span>
                                    <div class="pano-satir-meta">
                                        <span class="badge badge-kategori"><?php echo guvenliCikti($r['kategori'] ?? 'Genel'); ?></span>
                                    </div>
                                </div>
                            </div>
                            <span class="pano-seri">🔥 <?php echo (int)($r['streak'] ?? 0); ?> gün</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
