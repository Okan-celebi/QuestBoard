<?php
// ============================================================
// duzenle.php — Görev Güncelleme / Düzenleme Ekranı
// ============================================================
session_start();
require_once 'functions.php';
varsayilanVerileriYukle();

$hatalar = [];
$gorevId = $_GET['id'] ?? $_POST['id'] ?? '';

// Görevi bul
$bulunan = gorevBulById($gorevId, $_SESSION['gorevler']);

if (!$bulunan) {
    $_SESSION['mesaj'] = '⚠️ Düzenlenecek görev bulunamadı.';
    $_SESSION['mesaj_tur'] = 'hata';
    header('Location: liste.php');
    exit;
}

$gorevIndex = $bulunan['index'];
$mevcutGorev = $bulunan['gorev'];

// POST ile form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['duzenle_gorev'])) {
    $baslik     = trim($_POST['baslik'] ?? '');
    $kategori   = trim($_POST['kategori'] ?? '');
    $detay      = trim($_POST['detay'] ?? '');
    $zorluk     = $_POST['zorluk'] ?? 'Orta';
    $oncelik    = $_POST['oncelik'] ?? 'Orta';
    $durum      = $_POST['durum'] ?? 'Planlanan';
    $hedefTarih = $_POST['hedef_tarih'] ?? '';

    // Doğrulama
    if (empty($baslik)) {
        $hatalar[] = 'Başlık alanı boş bırakılamaz.';
    } elseif (mb_strlen($baslik) < 3) {
        $hatalar[] = 'Başlık en az 3 karakter olmalıdır.';
    } elseif (mb_strlen($baslik) > 150) {
        $hatalar[] = 'Başlık en fazla 150 karakter olabilir.';
    }

    if (empty($kategori)) {
        $hatalar[] = 'Kategori seçimi zorunludur.';
    }

    $izinliZorluklar = ['Kolay', 'Orta', 'Zor'];
    if (!in_array($zorluk, $izinliZorluklar)) {
        $hatalar[] = 'Geçersiz zorluk derecesi seçildi.';
    }

    $izinliOncelikler = ['Yüksek', 'Orta', 'Düşük'];
    if (!in_array($oncelik, $izinliOncelikler)) {
        $hatalar[] = 'Geçersiz öncelik seviyesi seçildi.';
    }

    $izinliDurumlar = ['Planlanan', 'Devam Ediyor', 'Tamamlandı', 'Ertelendi'];
    if (!in_array($durum, $izinliDurumlar)) {
        $hatalar[] = 'Geçersiz durum seçildi.';
    }

    if (!empty($hedefTarih)) {
        $parcalar = explode('-', $hedefTarih);
        if (count($parcalar) !== 3 || !checkdate((int)$parcalar[1], (int)$parcalar[2], (int)$parcalar[0])) {
            $hatalar[] = 'Geçerli bir tarih giriniz.';
        }
    }

    if (empty($hatalar)) {
        $eskiDurum = $_SESSION['gorevler'][$gorevIndex]['durum'];
        
        // Görevi güncelle
        $_SESSION['gorevler'][$gorevIndex]['baslik']      = $baslik;
        $_SESSION['gorevler'][$gorevIndex]['kategori']    = $kategori;
        $_SESSION['gorevler'][$gorevIndex]['detay']       = $detay;
        $_SESSION['gorevler'][$gorevIndex]['zorluk']      = $zorluk;
        $_SESSION['gorevler'][$gorevIndex]['oncelik']     = $oncelik;
        $_SESSION['gorevler'][$gorevIndex]['durum']       = $durum;
        $_SESSION['gorevler'][$gorevIndex]['hedef_tarih'] = $hedefTarih;

        // Durum değişikliğine bağlı XP yönetimi
        if ($durum === 'Tamamlandı' && $eskiDurum !== 'Tamamlandı') {
            $zamaninda = (!empty($hedefTarih) && date('Y-m-d') <= $hedefTarih);
            $kazanilanXP = xpHesapla($zorluk, $zamaninda, 0);
            $_SESSION['gorevler'][$gorevIndex]['xp'] = $kazanilanXP;
            $_SESSION['toplam_xp'] += $kazanilanXP;
            rozetKontrolEt($_SESSION);
        } elseif ($eskiDurum === 'Tamamlandı' && $durum !== 'Tamamlandı') {
            $eskiXP = $_SESSION['gorevler'][$gorevIndex]['xp'] ?? 0;
            $_SESSION['toplam_xp'] = max(0, $_SESSION['toplam_xp'] - $eskiXP);
            $_SESSION['gorevler'][$gorevIndex]['xp'] = 0;
        }

        $_SESSION['mesaj'] = '✏️ "' . $baslik . '" başlıklı görev başarıyla güncellendi!';
        $_SESSION['mesaj_tur'] = 'basari';
        header('Location: liste.php');
        exit;
    } else {
        // Hata durumunda form alanlarını doldurmak için mevcutGorev'i güncelle
        $mevcutGorev['baslik']      = $baslik;
        $mevcutGorev['kategori']    = $kategori;
        $mevcutGorev['detay']       = $detay;
        $mevcutGorev['zorluk']      = $zorluk;
        $mevcutGorev['oncelik']     = $oncelik;
        $mevcutGorev['durum']       = $durum;
        $mevcutGorev['hedef_tarih'] = $hedefTarih;
    }
}

$kategoriler = kategorileriGetir();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Görevi Düzenle — QuestBoard</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">
        <h1 class="sayfa-baslik">✏️ Görevi Düzenle</h1>

        <?php if (!empty($hatalar)): ?>
            <div class="bildirim bildirim-hata">
                <strong>⚠️ Lütfen aşağıdaki hataları düzeltin:</strong>
                <ul class="hata-listesi">
                    <?php foreach ($hatalar as $hata): ?>
                        <li><?php echo guvenliCikti($hata); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="duzenle.php?id=<?php echo guvenliCikti($gorevId); ?>" class="form-kart">
            <input type="hidden" name="id" value="<?php echo guvenliCikti($gorevId); ?>">

            <div class="form-grup">
                <label for="baslik" class="form-etiket">📌 Görev Başlığı <span class="zorunlu">*</span></label>
                <input type="text" id="baslik" name="baslik" class="form-girdi"
                       value="<?php echo guvenliCikti($mevcutGorev['baslik']); ?>"
                       maxlength="150" required>
            </div>

            <div class="form-satir">
                <div class="form-grup">
                    <label for="kategori" class="form-etiket">📂 Kategori <span class="zorunlu">*</span></label>
                    <select id="kategori" name="kategori" class="form-girdi" required>
                        <?php foreach ($kategoriler as $kat): ?>
                            <option value="<?php echo guvenliCikti($kat); ?>"
                                <?php echo ($mevcutGorev['kategori'] === $kat) ? 'selected' : ''; ?>>
                                <?php echo guvenliCikti($kat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="durum" class="form-etiket">🔄 Durum <span class="zorunlu">*</span></label>
                    <select id="durum" name="durum" class="form-girdi" required>
                        <option value="Planlanan" <?php echo ($mevcutGorev['durum'] === 'Planlanan') ? 'selected' : ''; ?>>📌 Planlanan</option>
                        <option value="Devam Ediyor" <?php echo ($mevcutGorev['durum'] === 'Devam Ediyor') ? 'selected' : ''; ?>>🔄 Devam Ediyor</option>
                        <option value="Tamamlandı" <?php echo ($mevcutGorev['durum'] === 'Tamamlandı') ? 'selected' : ''; ?>>✔️ Tamamlandı</option>
                        <option value="Ertelendi" <?php echo ($mevcutGorev['durum'] === 'Ertelendi') ? 'selected' : ''; ?>>⏸️ Ertelendi</option>
                    </select>
                </div>
            </div>

            <div class="form-satir">
                <div class="form-grup">
                    <label for="oncelik" class="form-etiket">🎯 Öncelik <span class="zorunlu">*</span></label>
                    <select id="oncelik" name="oncelik" class="form-girdi" required>
                        <option value="Yüksek" <?php echo ($mevcutGorev['oncelik'] === 'Yüksek') ? 'selected' : ''; ?>>🔴 Yüksek</option>
                        <option value="Orta" <?php echo ($mevcutGorev['oncelik'] === 'Orta') ? 'selected' : ''; ?>>🟡 Orta</option>
                        <option value="Düşük" <?php echo ($mevcutGorev['oncelik'] === 'Düşük') ? 'selected' : ''; ?>>🟢 Düşük</option>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="zorluk" class="form-etiket">⚡ Zorluk Derecesi <span class="zorunlu">*</span></label>
                    <select id="zorluk" name="zorluk" class="form-girdi" required>
                        <option value="Kolay" <?php echo ($mevcutGorev['zorluk'] === 'Kolay') ? 'selected' : ''; ?>>✅ Kolay (+10 XP)</option>
                        <option value="Orta" <?php echo ($mevcutGorev['zorluk'] === 'Orta') ? 'selected' : ''; ?>>🔶 Orta (+25 XP)</option>
                        <option value="Zor" <?php echo ($mevcutGorev['zorluk'] === 'Zor') ? 'selected' : ''; ?>>⚡ Zor (+50 XP)</option>
                    </select>
                </div>
            </div>

            <div class="form-grup">
                <label for="hedef_tarih" class="form-etiket">📅 Hedef Tarih</label>
                <input type="date" id="hedef_tarih" name="hedef_tarih" class="form-girdi"
                       value="<?php echo guvenliCikti($mevcutGorev['hedef_tarih']); ?>">
            </div>

            <div class="form-grup">
                <label for="detay" class="form-etiket">📝 Detay / Açıklama</label>
                <textarea id="detay" name="detay" class="form-girdi form-textarea"
                          rows="4"><?php echo guvenliCikti($mevcutGorev['detay']); ?></textarea>
            </div>

            <div class="form-aksiyon">
                <button type="submit" name="duzenle_gorev" class="buton buton-birincil">
                    💾 Değişiklikleri Kaydet
                </button>
                <a href="liste.php" class="buton buton-ikincil">← İptal</a>
            </div>
        </form>
    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
