<?php
// ============================================================
// duzenle.php — Görev Güncelleme / Düzenleme Ekranı (MySQL PDO)
// ============================================================
session_start();
require_once __DIR__ . '/inc/db.php';
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();
$_SESSION['aktif_alan'] = 'gorevler';

$aktifUid = aktifKullaniciId();
$hatalar = [];
$kayitHatasi = '';
$mevcutGorev = null;

$hamId = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST')
    ? ($_POST['id'] ?? $_GET['id'] ?? null)
    : ($_GET['id'] ?? null);
$gorevId = filter_var($hamId, FILTER_VALIDATE_INT);

if ($gorevId === false || $gorevId <= 0) {
    $kayitHatasi = 'Geçersiz veya bulunamayan görev kaydı. Görev numarası pozitif bir tam sayı olmalıdır.';
} else {
    try {
        $secStmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = ? AND kullanici_id = ?');
        $secStmt->execute([$gorevId, $aktifUid]);
        $mevcutGorev = $secStmt->fetch() ?: null;
        if ($mevcutGorev === null) {
            $kayitHatasi = 'Bu görev kaydı bulunamadı veya bu kaydı düzenleme yetkiniz yok.';
        }
    } catch (PDOException $e) {
        $kayitHatasi = 'Görev kaydı veritabanından okunurken bir hata oluştu.';
    }
}

if ($mevcutGorev === null && !headers_sent()) {
    http_response_code(404);
}

// POST ile form gönderildiğinde
if ($mevcutGorev !== null && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
        if (!headers_sent()) {
            http_response_code(403);
        }
        $hatalar[] = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
    } else {
    $baslik     = trim((string)($_POST['baslik'] ?? ''));
    $kategori   = trim((string)($_POST['kategori'] ?? ''));
    $oncelik    = trim((string)($_POST['oncelik'] ?? ''));
    $durum      = trim((string)($_POST['durum'] ?? ''));
    $hedefTarih = trim((string)($_POST['hedef_tarih'] ?? ''));

    if (isset($_POST['ana_hedef_gonderildi']) || array_key_exists('ana_hedef', $_POST)) {
        $anaHedef = (!empty($_POST['ana_hedef']) && (string)$_POST['ana_hedef'] !== '0') ? 1 : 0;
    } else {
        $anaHedef = !empty($mevcutGorev['ana_hedef']) ? 1 : 0;
    }

    // Doğrulama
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

    $izinliDurumlar = ['Planlanan', 'Devam Ediyor', 'Tamamlandı', 'Ertelendi'];
    if (!in_array($durum, $izinliDurumlar, true)) {
        $hatalar[] = 'Geçersiz durum seçildi.';
    }

    if ($hedefTarih !== '') {
        $parcalar = explode('-', $hedefTarih);
        if (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hedefTarih)
            || count($parcalar) !== 3
            || !checkdate((int)$parcalar[1], (int)$parcalar[2], (int)$parcalar[0])
        ) {
            $hatalar[] = 'Geçerli bir son tarih giriniz (YYYY-AA-GG).';
        }
    }

    if (empty($hatalar)) {
        $eskiDurum = (string)($mevcutGorev['durum'] ?? 'Planlanan');
        $guncelGorev = $mevcutGorev;
        $guncelGorev['baslik']      = $baslik;
        $guncelGorev['kategori']    = $kategori;
        $guncelGorev['oncelik']     = $oncelik;
        $guncelGorev['durum']       = $durum;
        $guncelGorev['hedef_tarih'] = ($hedefTarih !== '') ? $hedefTarih : null;
        $guncelGorev['ana_hedef']   = ($durum === 'Tamamlandı') ? 0 : $anaHedef;

        // Durum değişikliğine bağlı Puan, Elmas ve anti-cheat yönetimi
        if ($durum === 'Tamamlandı' && $eskiDurum !== 'Tamamlandı') {
            gorevTamamlamaIsle($guncelGorev, false);
        } elseif ($eskiDurum === 'Tamamlandı' && $durum !== 'Tamamlandı') {
            gorevTamamlamaGeriAl($guncelGorev, false);
        }

        $kaydedilecekAnaHedef = ($durum === 'Tamamlandı') ? 0 : $anaHedef;

        try {
            if ($kaydedilecekAnaHedef === 1) {
                $sifirlaStmt = $pdo->prepare('UPDATE gorevler SET ana_hedef = 0 WHERE kullanici_id = ? AND id <> ?');
                $sifirlaStmt->execute([$aktifUid, $gorevId]);
            }

            $guncelleStmt = $pdo->prepare(
                'UPDATE gorevler
                 SET baslik = ?, kategori = ?, oncelik = ?, durum = ?, hedef_tarih = ?, ana_hedef = ?,
                     puan = ?, elmas = ?, odul_verildi = ?, kanitli = ?, kanit_notu = ?, kanit_gorsel = ?, tamamlanma_tarihi = ?
                 WHERE id = ? AND kullanici_id = ?'
            );
            $guncelleStmt->execute([
                $baslik,
                $kategori,
                $oncelik,
                $durum,
                ($hedefTarih !== '') ? $hedefTarih : null,
                $kaydedilecekAnaHedef,
                (int)($guncelGorev['puan'] ?? 0),
                (int)($guncelGorev['elmas'] ?? 0),
                !empty($guncelGorev['odul_verildi']) ? 1 : 0,
                !empty($guncelGorev['kanitli']) ? 1 : 0,
                !empty($guncelGorev['kanit_notu']) ? (string)$guncelGorev['kanit_notu'] : null,
                !empty($guncelGorev['kanit_gorsel']) ? (string)$guncelGorev['kanit_gorsel'] : null,
                !empty($guncelGorev['tamamlanma_tarihi']) ? (string)$guncelGorev['tamamlanma_tarihi'] : null,
                $gorevId,
                $aktifUid,
            ]);

            $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($pdo);
            rozetKontrolEt($_SESSION);

            $_SESSION['mesaj'] = '"' . $baslik . '" görevi başarıyla güncellendi!';
            $_SESSION['mesaj_tur'] = 'basari';
            header('Location: liste.php');
            exit;
        } catch (PDOException $e) {
            $hatalar[] = 'Görev güncellenirken bir veritabanı hatası oluştu.';
        }
    }

    // Hata durumunda kullanıcının formda değiştirdiği verileri koru
    $mevcutGorev['baslik']      = $baslik;
    $mevcutGorev['kategori']    = $kategori;
    $mevcutGorev['oncelik']     = $oncelik;
    $mevcutGorev['durum']       = $durum;
    $mevcutGorev['hedef_tarih'] = $hedefTarih;
    $mevcutGorev['ana_hedef']   = $anaHedef;
    }
}

$kategoriler = kategorileriGetir();
if ($mevcutGorev !== null) {
    $mevcutKat = trim((string)($mevcutGorev['kategori'] ?? ''));
    if ($mevcutKat !== '' && !in_array($mevcutKat, $kategoriler, true)) {
        $kategoriler[] = $mevcutKat;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Görevi Düzenle — QuestBoard</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars((string)varlikUrl('assets/style.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <?php if ($kayitHatasi !== ''): ?>
            <div class="bildirim bildirim-hata" role="alert">
                <strong>Kayıt Bulunamadı:</strong> <?php echo htmlspecialchars($kayitHatasi, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="form-kart">
                <p style="margin-top: 0; color: var(--metin-ikincil);">
                    Düzenlemek istediğiniz görev kaydı geçersiz bir numaraya sahip veya veritabanında mevcut değil.
                </p>
                <div class="form-aksiyon">
                    <a href="liste.php" class="buton buton-birincil">← Görev Listesine Dön</a>
                </div>
            </div>
        <?php else: ?>

            <?php if (!empty($hatalar)): ?>
                <div class="bildirim bildirim-hata" role="alert">
                    <strong>Lütfen aşağıdaki hataları düzeltin:</strong>
                    <ul class="hata-listesi">
                        <?php foreach ($hatalar as $hata): ?>
                            <li><?php echo htmlspecialchars((string)$hata, ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="duzenle.php?id=<?php echo htmlspecialchars((string)$gorevId, ENT_QUOTES, 'UTF-8'); ?>" class="form-kart">
                <?php echo csrfAlaniHtml(); ?>
                <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)$gorevId, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="ana_hedef_gonderildi" value="1">

                <div class="form-grup">
                    <label for="baslik" class="form-etiket">Görev <span class="zorunlu">*</span></label>
                    <input type="text" id="baslik" name="baslik" class="form-girdi"
                           value="<?php echo htmlspecialchars((string)($mevcutGorev['baslik'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                           maxlength="150" required>
                </div>

                <div class="form-satir">
                    <div class="form-grup">
                        <label for="kategori" class="form-etiket">Kategori <span class="zorunlu">*</span></label>
                        <select id="kategori" name="kategori" class="form-girdi" required>
                            <?php foreach ($kategoriler as $kat): ?>
                                <option value="<?php echo htmlspecialchars((string)$kat, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo ((string)($mevcutGorev['kategori'] ?? '') === (string)$kat) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string)$kat, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grup">
                        <label for="durum" class="form-etiket">Durum <span class="zorunlu">*</span></label>
                        <select id="durum" name="durum" class="form-girdi" required>
                            <option value="Planlanan" <?php echo (($mevcutGorev['durum'] ?? '') === 'Planlanan') ? 'selected' : ''; ?>>Planlanan</option>
                            <option value="Devam Ediyor" <?php echo (($mevcutGorev['durum'] ?? '') === 'Devam Ediyor') ? 'selected' : ''; ?>>Devam Ediyor</option>
                            <option value="Tamamlandı" <?php echo (($mevcutGorev['durum'] ?? '') === 'Tamamlandı') ? 'selected' : ''; ?>>Tamamlandı</option>
                            <option value="Ertelendi" <?php echo (($mevcutGorev['durum'] ?? '') === 'Ertelendi') ? 'selected' : ''; ?>>Ertelendi</option>
                        </select>
                    </div>
                </div>

                <div class="form-satir">
                    <div class="form-grup">
                        <label for="oncelik" class="form-etiket">Öncelik <span class="zorunlu">*</span></label>
                        <select id="oncelik" name="oncelik" class="form-girdi" required>
                            <option value="Yüksek" <?php echo (($mevcutGorev['oncelik'] ?? '') === 'Yüksek') ? 'selected' : ''; ?>>Yüksek</option>
                            <option value="Orta" <?php echo (($mevcutGorev['oncelik'] ?? '') === 'Orta') ? 'selected' : ''; ?>>Orta</option>
                            <option value="Düşük" <?php echo (($mevcutGorev['oncelik'] ?? '') === 'Düşük') ? 'selected' : ''; ?>>Düşük</option>
                        </select>
                    </div>

                    <div class="form-grup">
                        <label for="hedef_tarih" class="form-etiket">Son Tarih</label>
                        <?php echo qbTarihSeciciHtmlOlustur([
                            'name'        => 'hedef_tarih',
                            'id'          => 'hedef_tarih',
                            'value'       => (string)($mevcutGorev['hedef_tarih'] ?? ''),
                            'placeholder' => 'Tarih Seç',
                            'data_bugun'  => efektifBugunTarihi(),
                            'aria_label'  => 'Son Tarih',
                        ]); ?>
                    </div>
                </div>

                <div class="form-grup">
                    <label for="ana_hedef" style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;font-weight:600;">
                        <input type="checkbox" id="ana_hedef" name="ana_hedef" value="1"
                               <?php echo !empty($mevcutGorev['ana_hedef']) ? 'checked' : ''; ?>>
                        <span>🐸 Günün Ana Hedefi olarak işaretle (+10 Puan / +10 💎 Bonus)</span>
                    </label>
                </div>

                <div class="form-aksiyon">
                    <button type="submit" name="duzenle_gorev" class="buton buton-birincil">
                        Değişiklikleri Kaydet
                    </button>
                    <a href="liste.php" class="buton buton-ikincil">← İptal</a>
                </div>
            </form>

        <?php endif; ?>
    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
