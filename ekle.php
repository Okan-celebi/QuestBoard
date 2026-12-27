<?php
// ============================================================
// ekle.php — Yeni Görev / Rutin Ekleme Formu (POST Veri Doğrulamalı)
// ============================================================
session_start();
require_once __DIR__ . '/inc/db.php';
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();

$hatalar = [];
$tur = (isset($_GET['tur']) && $_GET['tur'] === 'rutin') || isset($_POST['ekle_rutin']) ? 'rutin' : 'gorev';
$_SESSION['aktif_alan'] = ($tur === 'rutin') ? 'rutinler' : 'gorevler';

// Formdan eski değerleri korumak için
$eski = [
    'baslik'      => '',
    'kategori'    => 'Genel',
    'yeni_kat'    => '',
    'oncelik'     => 'Orta',
    'hedef_tarih' => efektifBugunTarihi(),
    'ikon'        => '📋',
    'hedef_gun'   => 30
];

// POST ile form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
        if (!headers_sent()) {
            http_response_code(403);
        }
        $hatalar[] = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
    } elseif (isset($_POST['ekle_gorev'])) {

    // ===================== GÖREV EKLEME =====================

        $baslik     = trim((string)($_POST['baslik'] ?? ''));
        $kategori   = trim((string)($_POST['kategori'] ?? ''));
        $yeniKat    = trim((string)($_POST['yeni_kategori'] ?? ''));
        $oncelik    = trim((string)($_POST['oncelik'] ?? 'Orta'));
        $hedefTarih = trim((string)($_POST['hedef_tarih'] ?? ''));

        $seciliKategori = $kategori;
        // Yeni kategori girilmişse onu öncelikli al
        if ($yeniKat !== '') {
            $kategori = $yeniKat;
        }

        // Eski değerleri sakla
        $eski = [
            'baslik'      => $baslik,
            'kategori'    => ($seciliKategori !== '') ? $seciliKategori : 'Genel',
            'yeni_kat'    => $yeniKat,
            'oncelik'     => $oncelik,
            'hedef_tarih' => $hedefTarih
        ];

        // ---- VERİ DOĞRULAMA (Validation) ----
        if ($baslik === '') {
            $hatalar[] = 'Görev başlığı boş bırakılamaz.';
        } elseif (mb_strlen($baslik, 'UTF-8') < 2) {
            $hatalar[] = 'Görev başlığı en az 2 karakter olmalıdır.';
        } elseif (mb_strlen($baslik, 'UTF-8') > 150) {
            $hatalar[] = 'Görev başlığı en fazla 150 karakter olabilir.';
        }

        if ($kategori === '') {
            $hatalar[] = 'Kategori alanı boş bırakılamaz.';
        } elseif (mb_strlen($kategori, 'UTF-8') > 50) {
            $hatalar[] = 'Kategori en fazla 50 karakter olabilir.';
        }

        $izinliOncelikler = ['Yüksek', 'Orta', 'Düşük'];
        if (!in_array($oncelik, $izinliOncelikler, true)) {
            $hatalar[] = 'Geçersiz öncelik seviyesi seçildi.';
        }

        if ($hedefTarih !== '') {
            $tarihParcalari = explode('-', $hedefTarih);
            if (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hedefTarih)
                || count($tarihParcalari) !== 3
                || !checkdate((int)$tarihParcalari[1], (int)$tarihParcalari[2], (int)$tarihParcalari[0])
            ) {
                $hatalar[] = 'Geçerli bir son tarih giriniz.';
            }
        }

        // Hata yoksa PDO hazırlanan sorgu ile MySQL'e kaydet
        if (empty($hatalar)) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO gorevler (kullanici_id, baslik, kategori, oncelik, durum, hedef_tarih, ana_hedef)
                     VALUES (:kullanici_id, :baslik, :kategori, :oncelik, :durum, :hedef_tarih, :ana_hedef)'
                );
                $stmt->execute([
                    ':kullanici_id' => aktifKullaniciId(),
                    ':baslik'       => $baslik,
                    ':kategori'     => $kategori,
                    ':oncelik'      => $oncelik,
                    ':durum'        => 'Planlanan',
                    ':hedef_tarih'  => ($hedefTarih !== '') ? $hedefTarih : null,
                    ':ana_hedef'    => 0,
                ]);

                // PRG Pattern: Başarı mesajı session'a yaz ve yönlendir
                $_SESSION['mesaj'] = '"' . $baslik . '" görevi başarıyla eklendi!';
                $_SESSION['mesaj_tur'] = 'basari';
                header('Location: liste.php');
                exit;
            } catch (PDOException $e) {
                $hatalar[] = 'Görev kaydedilirken bir veritabanı hatası oluştu.';
            }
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
        if ($kategori === '') {
            $kategori = 'Genel';
        }

        $eski['baslik']    = $baslik;
        $eski['kategori']  = $kategori;
        $eski['ikon']      = $ikon;
        $eski['hedef_gun'] = $hedefGun;

        if (empty($baslik)) {
            $hatalar[] = 'Alışkanlık adı boş bırakılamaz.';
        } elseif (mb_strlen($baslik, 'UTF-8') < 2) {
            $hatalar[] = 'Alışkanlık adı en az 2 karakter olmalıdır.';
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

            $_SESSION['mesaj'] = '"' . $baslik . '" alışkanlığı başarıyla oluşturuldu!';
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
    <link rel="stylesheet" href="<?php echo guvenliCikti(varlikUrl('assets/style.css')); ?>">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <!-- Tür Seçim Tabları -->
        <div class="tab-kontrol">
            <a href="ekle.php?tur=gorev" class="tab-buton <?php echo ($tur === 'gorev') ? 'tab-aktif' : ''; ?>">
                Görev Ekle
            </a>
            <a href="ekle.php?tur=rutin" class="tab-buton <?php echo ($tur === 'rutin') ? 'tab-aktif' : ''; ?>">
                Rutin Ekle
            </a>
        </div>

        <!-- Hata Mesajları Paneli -->
        <?php if (!empty($hatalar)): ?>
            <div class="bildirim bildirim-hata">
                <strong>Lütfen aşağıdaki alanları kontrol ediniz:</strong>
                <ul class="hata-listesi">
                    <?php foreach ($hatalar as $hata): ?>
                        <li><?php echo htmlspecialchars((string)$hata, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($tur === 'gorev'): ?>
        <!-- ===================== GÖREV FORMU (POST) ===================== -->
        <form method="POST" action="ekle.php?tur=gorev" class="form-kart">
            <?php echo csrfAlaniHtml(); ?>
            <div class="form-grup">
                <label for="baslik" class="form-etiket">Görev <span class="zorunlu">*</span></label>
                <input type="text" id="baslik" name="baslik" class="form-girdi"
                       placeholder="Ör: PHP Proje Ödevini Tamamla"
                       value="<?php echo htmlspecialchars((string)$eski['baslik'], ENT_QUOTES, 'UTF-8'); ?>"
                       maxlength="150" required>
            </div>

            <div class="form-satir">
                <div class="form-grup">
                    <label for="kategori" class="form-etiket">Kategori</label>
                    <select id="kategori" name="kategori" class="form-girdi">
                        <?php foreach ($kategoriler as $kat): ?>
                            <option value="<?php echo htmlspecialchars((string)$kat, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo ($eski['kategori'] === $kat) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars((string)$kat, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="yeni_kategori" class="form-etiket">Veya Yeni Kategori Yaz</label>
                    <input type="text" id="yeni_kategori" name="yeni_kategori" class="form-girdi"
                           placeholder="Ör: Yazılım, Finans..."
                           value="<?php echo htmlspecialchars((string)($eski['yeni_kat'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                </div>
            </div>

            <div class="form-satir">
                <div class="form-grup">
                    <label for="oncelik" class="form-etiket">Öncelik <span class="zorunlu">*</span></label>
                    <select id="oncelik" name="oncelik" class="form-girdi" required>
                        <option value="Yüksek" <?php echo ($eski['oncelik'] === 'Yüksek') ? 'selected' : ''; ?>>Yüksek Öncelik</option>
                        <option value="Orta" <?php echo ($eski['oncelik'] === 'Orta') ? 'selected' : ''; ?>>Orta Öncelik</option>
                        <option value="Düşük" <?php echo ($eski['oncelik'] === 'Düşük') ? 'selected' : ''; ?>>Düşük Öncelik</option>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="hedef_tarih" class="form-etiket">Son Tarih</label>
                    <?php echo qbTarihSeciciHtmlOlustur([
                        'name'        => 'hedef_tarih',
                        'id'          => 'hedef_tarih',
                        'value'       => (string)($eski['hedef_tarih'] ?? ''),
                        'placeholder' => 'Tarih Seç',
                        'data_bugun'  => efektifBugunTarihi(),
                        'aria_label'  => 'Son Tarih',
                    ]); ?>
                </div>
            </div>

            <div class="form-aksiyon">
                <button type="submit" name="ekle_gorev" class="buton buton-birincil">
                    Görevi Kaydet
                </button>
                <a href="liste.php" class="buton buton-ikincil">← Görev Listesine Dön</a>
            </div>
        </form>

        <?php else: ?>
        <!-- ===================== RUTİN FORMU (POST) ===================== -->
        <form method="POST" action="ekle.php?tur=rutin" class="form-kart">
            <?php echo csrfAlaniHtml(); ?>
            <div class="form-grup">
                <label for="baslik" class="form-etiket">Alışkanlık Adı <span class="zorunlu">*</span></label>
                <input type="text" id="baslik" name="baslik" class="form-girdi"
                       placeholder="Ör: Her Gün 20 Sayfa Kitap Oku"
                       value="<?php echo guvenliCikti($eski['baslik']); ?>"
                       maxlength="100" required>
            </div>

            <div class="form-grup">
                <label for="hedef_gun" class="form-etiket">Hedef Gün Sayısı (İsteğe Bağlı)</label>
                <input type="number" id="hedef_gun" name="hedef_gun" class="form-girdi"
                   min="1" max="365"
                   value="<?php echo intval($eski['hedef_gun']); ?>">
            </div>

            <div class="form-grup">
                <label class="form-etiket">İkon</label>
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
                    Rutini Kaydet
                </button>
                <a href="rutinler.php" class="buton buton-ikincil">← Rutinler Paneline Dön</a>
            </div>
        </form>
        <?php endif; ?>

    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
