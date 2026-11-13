<?php
// ============================================================
// ekle.php — Yeni Görev / Rutin Ekleme Formu (POST Veri Doğrulamalı)
// ============================================================
session_start();
require_once 'functions.php';
varsayilanVerileriYukle();

$hatalar = [];
$tur = isset($_GET['tur']) ? $_GET['tur'] : 'gorev'; // gorev veya rutin

// Formdan eski değerleri korumak için
$eski = [
    'baslik'      => '',
    'kategori'    => '',
    'yeni_kat'    => '',
    'detay'       => '',
    'zorluk'      => 'Orta',
    'oncelik'     => 'Orta',
    'hedef_tarih' => '',
    'ikon'        => '📋',
    'hedef_gun'   => 30
];

// POST ile form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ===================== GÖREV EKLEME =====================
    if (isset($_POST['ekle_gorev'])) {

        $baslik     = trim($_POST['baslik'] ?? '');
        $kategori   = trim($_POST['kategori'] ?? '');
        $yeniKat    = trim($_POST['yeni_kategori'] ?? '');
        $detay      = trim($_POST['detay'] ?? '');
        $zorluk     = $_POST['zorluk'] ?? 'Orta';
        $oncelik    = $_POST['oncelik'] ?? 'Orta';
        $hedefTarih = $_POST['hedef_tarih'] ?? '';

        // Yeni kategori girilmişse onu öncelikli al
        if (!empty($yeniKat)) {
            $kategori = $yeniKat;
        }

        // Eski değerleri sakla
        $eski = [
            'baslik'      => $baslik,
            'kategori'    => $kategori,
            'yeni_kat'    => $yeniKat,
            'detay'       => $detay,
            'zorluk'      => $zorluk,
            'oncelik'     => $oncelik,
            'hedef_tarih' => $hedefTarih
        ];

        // ---- VERİ DOĞRULAMA (Validation) ----
        if (empty($baslik)) {
            $hatalar[] = 'Görev başlığı boş bırakılamaz.';
        } elseif (mb_strlen($baslik, 'UTF-8') < 3) {
            $hatalar[] = 'Görev başlığı en az 3 karakter olmalıdır.';
        } elseif (mb_strlen($baslik, 'UTF-8') > 150) {
            $hatalar[] = 'Görev başlığı en fazla 150 karakter olabilir.';
        }

        if (empty($kategori)) {
            $hatalar[] = 'Lütfen bir kategori seçiniz veya yeni bir kategori adı giriniz.';
        }

        $izinliZorluklar = ['Kolay', 'Orta', 'Zor'];
        if (!in_array($zorluk, $izinliZorluklar)) {
            $hatalar[] = 'Geçersiz zorluk derecesi seçildi.';
        }

        $izinliOncelikler = ['Yüksek', 'Orta', 'Düşük'];
        if (!in_array($oncelik, $izinliOncelikler)) {
            $hatalar[] = 'Geçersiz öncelik seviyesi seçildi.';
        }

        if (!empty($hedefTarih)) {
            $tarihParcalari = explode('-', $hedefTarih);
            if (count($tarihParcalari) !== 3 || !checkdate((int)$tarihParcalari[1], (int)$tarihParcalari[2], (int)$tarihParcalari[0])) {
                $hatalar[] = 'Geçerli bir hedef tarih giriniz.';
            }
        }

        // Hata yoksa ekle
        if (empty($hatalar)) {
            $yeniGorev = [
                'id'               => uniqid('g_'),
                'baslik'           => $baslik,
                'kategori'         => $kategori,
                'detay'            => $detay,
                'zorluk'           => $zorluk,
                'oncelik'          => $oncelik,
                'durum'            => 'Planlanan',
                'hedef_tarih'      => $hedefTarih,
                'olusturma_tarihi' => date('Y-m-d'),
                'xp'               => 0
            ];

            $_SESSION['gorevler'][] = $yeniGorev;

            // PRG Pattern: Başarı mesajı session'a yaz ve yönlendir
            $_SESSION['mesaj'] = '✅ "' . $baslik . '" başlıklı yeni görev başarıyla eklendi!';
            $_SESSION['mesaj_tur'] = 'basari';
            header('Location: liste.php');
            exit;
        }

    // ===================== RUTİN EKLEME =====================
    } elseif (isset($_POST['ekle_rutin'])) {

        $baslik   = trim($_POST['baslik'] ?? '');
        $kategori = trim($_POST['kategori'] ?? '');
        $yeniKat  = trim($_POST['yeni_kategori'] ?? '');
        $ikon     = trim($_POST['ikon'] ?? '📋');
        $hedefGun = intval($_POST['hedef_gun'] ?? 30);

        if (!empty($yeniKat)) {
            $kategori = $yeniKat;
        }

        $eski['baslik']    = $baslik;
        $eski['kategori']  = $kategori;
        $eski['ikon']      = $ikon;
        $eski['hedef_gun'] = $hedefGun;

        if (empty($baslik)) {
            $hatalar[] = 'Rutin başlığı boş bırakılamaz.';
        } elseif (mb_strlen($baslik, 'UTF-8') < 2) {
            $hatalar[] = 'Rutin başlığı en az 2 karakter olmalıdır.';
        }

        if (empty($kategori)) {
            $hatalar[] = 'Kategori seçimi zorunludur.';
        }

        if ($hedefGun < 1 || $hedefGun > 365) {
            $hatalar[] = 'Hedef gün 1 ile 365 arasında olmalıdır.';
        }

        if (empty($hatalar)) {
            $yeniRutin = [
                'id'                => uniqid('r_'),
                'baslik'            => $baslik,
                'ikon'              => $ikon,
                'kategori'          => $kategori,
                'streak'            => 0,
                'en_uzun_streak'    => 0,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => null,
                'toplam_tamamlama'  => 0,
                'hedef_gun'         => $hedefGun
            ];

            $_SESSION['rutinler'][] = $yeniRutin;

            $_SESSION['mesaj'] = '✅ "' . $baslik . '" rutini başarıyla oluşturuldu!';
            $_SESSION['mesaj_tur'] = 'basari';
            header('Location: rutinler.php');
            exit;
        }
    }
}

// İkon ve Kategori seçenekleri
$ikonlar = ['📋','🏋️','📖','💧','💻','🧘','🚶','🎵','✍️','🍎','💤','🧹','📸','🎨','🏃','🧠','🎯','🔥'];
$kategoriler = kategorileriGetir();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Kayıt Ekle — QuestBoard</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <h1 class="sayfa-baslik">➕ Yeni Kayıt Ekle</h1>

        <!-- Tür Seçim Tabları -->
        <div class="tab-kontrol">
            <a href="ekle.php?tur=gorev" class="tab-buton <?php echo ($tur === 'gorev') ? 'tab-aktif' : ''; ?>">
                📝 Görev Ekle
            </a>
            <a href="ekle.php?tur=rutin" class="tab-buton <?php echo ($tur === 'rutin') ? 'tab-aktif' : ''; ?>">
                🔁 Rutin Ekle
            </a>
        </div>

        <!-- Hata Mesajları Paneli -->
        <?php if (!empty($hatalar)): ?>
            <div class="bildirim bildirim-hata">
                <strong>⚠️ Lütfen aşağıdaki alanları kontrol ediniz:</strong>
                <ul class="hata-listesi">
                    <?php foreach ($hatalar as $hata): ?>
                        <li><?php echo guvenliCikti($hata); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($tur === 'gorev'): ?>
        <!-- ===================== GÖREV FORMU (POST) ===================== -->
        <form method="POST" action="ekle.php?tur=gorev" class="form-kart">
            <div class="form-grup">
                <label for="baslik" class="form-etiket">📌 Görev Başlığı <span class="zorunlu">*</span></label>
                <input type="text" id="baslik" name="baslik" class="form-girdi"
                       placeholder="Ör: PHP Proje Ödevini Tamamla"
                       value="<?php echo guvenliCikti($eski['baslik']); ?>"
                       maxlength="150" required>
            </div>

            <div class="form-satir">
                <div class="form-grup">
                    <label for="kategori" class="form-etiket">📂 Kategori Seç <span class="zorunlu">*</span></label>
                    <select id="kategori" name="kategori" class="form-girdi">
                        <option value="">-- Kategori Seçiniz --</option>
                        <?php foreach ($kategoriler as $kat): ?>
                            <option value="<?php echo guvenliCikti($kat); ?>"
                                <?php echo ($eski['kategori'] === $kat) ? 'selected' : ''; ?>>
                                <?php echo guvenliCikti($kat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="yeni_kategori" class="form-etiket">✨ Veya Yeni Kategori Yaz</label>
                    <input type="text" id="yeni_kategori" name="yeni_kategori" class="form-girdi"
                           placeholder="Ör: Yazılım, Finans..."
                           value="<?php echo guvenliCikti($eski['yeni_kat'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-satir">
                <div class="form-grup">
                    <label for="oncelik" class="form-etiket">🎯 Öncelik <span class="zorunlu">*</span></label>
                    <select id="oncelik" name="oncelik" class="form-girdi" required>
                        <option value="Yüksek" <?php echo ($eski['oncelik'] === 'Yüksek') ? 'selected' : ''; ?>>🔴 Yüksek Öncelik</option>
                        <option value="Orta" <?php echo ($eski['oncelik'] === 'Orta') ? 'selected' : ''; ?>>🟡 Orta Öncelik</option>
                        <option value="Düşük" <?php echo ($eski['oncelik'] === 'Düşük') ? 'selected' : ''; ?>>🟢 Düşük Öncelik</option>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="zorluk" class="form-etiket">⚡ Zorluk Derecesi <span class="zorunlu">*</span></label>
                    <select id="zorluk" name="zorluk" class="form-girdi" required>
                        <option value="Kolay" <?php echo ($eski['zorluk'] === 'Kolay') ? 'selected' : ''; ?>>✅ Kolay (+10 XP)</option>
                        <option value="Orta" <?php echo ($eski['zorluk'] === 'Orta') ? 'selected' : ''; ?>>🔶 Orta (+25 XP)</option>
                        <option value="Zor" <?php echo ($eski['zorluk'] === 'Zor') ? 'selected' : ''; ?>>⚡ Zor (+50 XP)</option>
                    </select>
                </div>
            </div>

            <div class="form-grup">
                <label for="hedef_tarih" class="form-etiket">📅 Hedef Tarih (Son Teslim)</label>
                <input type="date" id="hedef_tarih" name="hedef_tarih" class="form-girdi"
                       value="<?php echo guvenliCikti($eski['hedef_tarih']); ?>">
            </div>

            <div class="form-grup">
                <label for="detay" class="form-etiket">📝 Detay / Açıklama</label>
                <textarea id="detay" name="detay" class="form-girdi form-textarea"
                          placeholder="Görevle ilgili ayrıntılı notlarınızı buraya yazabilirsiniz..."
                          rows="4"><?php echo guvenliCikti($eski['detay']); ?></textarea>
            </div>

            <div class="form-aksiyon">
                <button type="submit" name="ekle_gorev" class="buton buton-birincil">
                    ✅ Görevi Kaydet
                </button>
                <a href="liste.php" class="buton buton-ikincil">← Görev Listesine Dön</a>
            </div>
        </form>

        <?php else: ?>
        <!-- ===================== RUTİN FORMU (POST) ===================== -->
        <form method="POST" action="ekle.php?tur=rutin" class="form-kart">
            <div class="form-grup">
                <label for="baslik" class="form-etiket">📌 Rutin / Alışkanlık Adı <span class="zorunlu">*</span></label>
                <input type="text" id="baslik" name="baslik" class="form-girdi"
                       placeholder="Ör: Her Gün 20 Sayfa Kitap Oku"
                       value="<?php echo guvenliCikti($eski['baslik']); ?>"
                       maxlength="100" required>
            </div>

            <div class="form-satir">
                <div class="form-grup">
                    <label for="kategori" class="form-etiket">📂 Kategori Seç <span class="zorunlu">*</span></label>
                    <select id="kategori" name="kategori" class="form-girdi">
                        <option value="">-- Kategori Seçiniz --</option>
                        <?php foreach ($kategoriler as $kat): ?>
                            <option value="<?php echo guvenliCikti($kat); ?>"
                                <?php echo ($eski['kategori'] === $kat) ? 'selected' : ''; ?>>
                                <?php echo guvenliCikti($kat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="hedef_gun" class="form-etiket">🎯 Hedef Gün Sayısı</label>
                    <input type="number" id="hedef_gun" name="hedef_gun" class="form-girdi"
                       min="1" max="365"
                       value="<?php echo intval($eski['hedef_gun']); ?>">
                </div>
            </div>

            <div class="form-grup">
                <label class="form-etiket">😀 İkon Seçimi</label>
                <div class="ikon-secim">
                    <?php foreach ($ikonlar as $i): ?>
                        <label class="ikon-secim-item">
                            <input type="radio" name="ikon" value="<?php echo $i; ?>"
                                <?php echo ($eski['ikon'] === $i) ? 'checked' : ''; ?>>
                            <span class="ikon-secim-gosterge"><?php echo $i; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-aksiyon">
                <button type="submit" name="ekle_rutin" class="buton buton-birincil">
                    ✅ Rutini Kaydet
                </button>
                <a href="rutinler.php" class="buton buton-ikincil">← Rutinler Paneline Dön</a>
            </div>
        </form>
        <?php endif; ?>

    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
