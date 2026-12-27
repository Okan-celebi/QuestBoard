<?php
// ============================================================
// ayarlar.php — Gece Kuşu Modu, Büyük Tarih Geri Sayımı & Görünüm/Ses
// ============================================================
session_start();
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();

// PRG POST Fallback
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
        $_SESSION['mesaj'] = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
        $_SESSION['mesaj_tur'] = 'hata';
        header('Location: ayarlar.php');
        exit;
    }

    $altIslem = trim((string)($_POST['alt_islem'] ?? ''));

    if ($altIslem === 'anahtar_degistir' || isset($_POST['anahtar'])) {
        $anahtar = trim((string)($_POST['anahtar'] ?? ''));
        $izinli = [
            'rutin_vakit_gruplama' => 'Alışkanlık vakit gruplaması',
            'kapanis_notu_aktif'   => 'Kapanış notu istemi',
        ];
        if (isset($izinli[$anahtar])) {
            $yeniDeger = in_array((string)($_POST['deger'] ?? '0'), ['1', 'true', 'on'], true);
            $_SESSION['ayarlar'][$anahtar] = $yeniDeger;
            $_SESSION['mesaj'] = $izinli[$anahtar] . ($yeniDeger ? ' açıldı.' : ' kapatıldı.');
            $_SESSION['mesaj_tur'] = 'basari';
        }
        header('Location: ayarlar.php');
        exit;
    }

    if ($altIslem === 'gece_kusu' || isset($_POST['gun_sifirlama_saati'])) {
        $saat = max(0, min(5, (int)($_POST['gun_sifirlama_saati'] ?? 0)));
        $gkSonuc = geceKusuSaatiKaydet($saat);
        $_SESSION['mesaj'] = $gkSonuc['mesaj'];
        $_SESSION['mesaj_tur'] = $gkSonuc['mesaj_tur'];
        header('Location: ayarlar.php');
        exit;
    }

    if ($altIslem === 'geri_sayim_temizle' || isset($_POST['geri_sayim_temizle'])) {
        $_SESSION['ayarlar']['geri_sayim'] = ['baslik' => '', 'tarih' => ''];
        $_SESSION['mesaj'] = 'Geri sayım hedefi temizlendi.';
        $_SESSION['mesaj_tur'] = 'bilgi';
        header('Location: ayarlar.php');
        exit;
    }

    if ($altIslem === 'geri_sayim_kaydet' || isset($_POST['geri_sayim_kaydet'])) {
        $baslik = trim((string)($_POST['geri_sayim_baslik'] ?? ''));
        $tarih  = trim((string)($_POST['geri_sayim_tarih'] ?? ''));

        if ($baslik === '' && $tarih === '') {
            $_SESSION['ayarlar']['geri_sayim'] = ['baslik' => '', 'tarih' => ''];
            $_SESSION['mesaj'] = 'Geri sayım hedefi temizlendi.';
            $_SESSION['mesaj_tur'] = 'bilgi';
        } elseif (mb_strlen($baslik, 'UTF-8') < 2 || mb_strlen($baslik, 'UTF-8') > 60) {
            $_SESSION['mesaj'] = 'Geri sayım başlığı 2 ile 60 karakter arasında olmalıdır.';
            $_SESSION['mesaj_tur'] = 'hata';
        } else {
            $parcalar = explode('-', $tarih);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tarih) ||
                count($parcalar) !== 3 ||
                !checkdate((int)$parcalar[1], (int)$parcalar[2], (int)$parcalar[0])) {
                $_SESSION['mesaj'] = 'Geçerli bir hedef tarih seçiniz.';
                $_SESSION['mesaj_tur'] = 'hata';
            } else {
                $_SESSION['ayarlar']['geri_sayim'] = [
                    'baslik' => $baslik,
                    'tarih'  => $tarih,
                ];
                $_SESSION['mesaj'] = '"' . $baslik . '" geri sayımı kaydedildi!';
                $_SESSION['mesaj_tur'] = 'basari';
            }
        }
        header('Location: ayarlar.php');
        exit;
    }
}

$gunSifirlamaSaati = (int)($_SESSION['ayarlar']['gun_sifirlama_saati'] ?? 0);
$bekleyenSaat = $_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati'] ?? null;
$bekleyenAktifTarih = (string)($_SESSION['ayarlar']['bekleyen_aktif_tarih'] ?? '');
$bekleyenAktifTarihTr = tarihiFormatlaTR($bekleyenAktifTarih);
$gorunenSeciliSaat = ($bekleyenSaat !== null) ? (int)$bekleyenSaat : $gunSifirlamaSaati;
$geriSayimAyar = $_SESSION['ayarlar']['geri_sayim'] ?? ['baslik' => '', 'tarih' => ''];
$rutinVakitGruplama = !empty($_SESSION['ayarlar']['rutin_vakit_gruplama']);
$kapanisNotuAktif = !empty($_SESSION['ayarlar']['kapanis_notu_aktif']);
$efektifBugun = efektifBugunTarihi();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ayarlar — QuestBoard</title>
    <link rel="stylesheet" href="<?php echo guvenliCikti(varlikUrl('assets/style.css')); ?>">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <div class="ayarlar-grid">

            <!-- 1. GECE KUŞU MODU -->
            <section class="ayar-kart qb-bilgi-kart">
                <button type="button" class="qb-bilgi-btn" data-qb-bilgi-btn aria-label="Gece Kuşu Modu kuralları" aria-expanded="false" title="Bilgi">?</button>
                <div class="qb-bilgi-kaynak" hidden>
                    <div class="qb-bilgi-popover-baslik">Gece Kuşu Modu</div>
                    <p>Gece geç saatlere kadar çalışıyorsan gün sıfırlama saatini ileri alabilirsin. Kötüye kullanımı önlemek için saat değişikliği ertesi gün devreye girer.</p>
                </div>
                <div class="ayar-kart-ust">
                    <div>
                        <h2 class="ayar-kart-baslik">Gece Kuşu Modu</h2>
                    </div>
                    <span class="badge badge-kategori">
                        Aktif: <strong id="ayarAktifSaat"><?php echo sprintf('%02d:00', $gunSifirlamaSaati); ?></strong> ·
                        Efektif Bugün: <strong id="ayarEfektifTarih"><?php echo guvenliCikti(tarihiFormatlaTR($efektifBugun)); ?></strong>
                    </span>
                </div>

                <form method="POST" action="ayarlar.php" class="ayar-form" id="geceKusuForm" data-ajax="ayar-kaydet">
                    <?php echo csrfAlaniHtml(); ?>
                    <input type="hidden" name="alt_islem" value="gece_kusu">
                    <input type="hidden" name="gun_sifirlama_saati" id="gunSifirlamaSaatiInput" value="<?php echo $gorunenSeciliSaat; ?>">

                    <div class="gece-kusu-kontrol-satir">
                        <div class="saat-hap-grup" role="radiogroup" aria-label="Gün sıfırlama saati seçimi">
                            <?php for ($s = 0; $s <= 5; $s++): ?>
                                <button type="button"
                                        class="saat-hap-btn <?php echo ($gorunenSeciliSaat === $s) ? 'secili' : ''; ?>"
                                        data-saat-hap="<?php echo $s; ?>"
                                        aria-checked="<?php echo ($gorunenSeciliSaat === $s) ? 'true' : 'false'; ?>"
                                        role="radio">
                                    <?php echo sprintf('%02d:00', $s); ?>
                                </button>
                            <?php endfor; ?>
                        </div>
                        <button type="submit" class="buton buton-birincil gece-kusu-kaydet-btn">Kaydet</button>
                    </div>

                    <div class="gece-kusu-bekleyen-bilgi" id="geceKusuBekleyenBilgi" <?php echo ($bekleyenSaat !== null && $bekleyenAktifTarihTr !== '') ? '' : 'hidden'; ?>>
                        Yeni saat (<strong id="bekleyenSaatMetin"><?php echo ($bekleyenSaat !== null) ? sprintf('%02d:00', (int)$bekleyenSaat) : ''; ?></strong>) yarın (<strong id="bekleyenTarihMetin"><?php echo guvenliCikti($bekleyenAktifTarihTr); ?></strong>) itibarıyla aktif olacak.
                    </div>
                </form>
            </section>

            <!-- 2. BÜYÜK TARİH GERİ SAYIMI -->
            <section class="ayar-kart">
                <div class="ayar-kart-ust">
                    <div>
                        <h2 class="ayar-kart-baslik">Büyük Tarih Geri Sayımı</h2>
                        <p class="ayar-kart-aciklama">
                            Yaklaşan önemli bir hedefi (ör. Final Sınavları, Proje Teslimi) sağ panelde tek satır geri sayım olarak sabitle.
                        </p>
                    </div>
                </div>

                <form method="POST" action="ayarlar.php" class="ayar-form" id="geriSayimForm" data-ajax="ayar-kaydet">
                    <?php echo csrfAlaniHtml(); ?>
                    <input type="hidden" name="alt_islem" value="geri_sayim_kaydet">
                    <div class="form-satir" style="margin-bottom: 12px;">
                        <div class="form-grup" style="margin-bottom: 0;">
                            <label for="geriSayimBaslik" class="form-etiket">Hedef Başlığı</label>
                            <input type="text"
                                   name="geri_sayim_baslik"
                                   id="geriSayimBaslik"
                                   class="form-girdi"
                                   maxlength="60"
                                   placeholder="Ör: Final Sınavları"
                                   value="<?php echo guvenliCikti($geriSayimAyar['baslik'] ?? ''); ?>">
                        </div>
                        <div class="form-grup" style="margin-bottom: 0;">
                            <label for="geriSayimTarih" class="form-etiket">Hedef Tarih</label>
                            <?php echo qbTarihSeciciHtmlOlustur([
                                'name'        => 'geri_sayim_tarih',
                                'id'          => 'geriSayimTarih',
                                'value'       => (string)($geriSayimAyar['tarih'] ?? ''),
                                'placeholder' => 'Hedef tarih seçin',
                                'data_bugun'  => $efektifBugun,
                                'aria_label'  => 'Hedef Tarih',
                            ]); ?>
                        </div>
                    </div>

                    <div class="ayar-buton-grup">
                        <button type="submit" name="geri_sayim_kaydet" class="buton buton-birincil">Kaydet</button>
                        <button type="submit"
                                name="geri_sayim_temizle"
                                id="geriSayimTemizleBtn"
                                data-alt-islem="geri_sayim_temizle"
                                class="buton buton-ikincil">
                            Temizle
                        </button>
                    </div>
                </form>
            </section>

            <!-- 3. ALIŞKANLIK & ODAK TERCİHLERİ -->
            <section class="ayar-kart">
                <div class="ayar-kart-ust">
                    <div>
                        <h2 class="ayar-kart-baslik">Alışkanlık &amp; Odak Tercihleri</h2>
                        <p class="ayar-kart-aciklama">
                            Alışkanlık listesi görünümünü ve oturum bitişindeki isteğe bağlı kapanış notunu yönet.
                        </p>
                    </div>
                </div>

                <div class="ayar-kontrol-liste">
                    <div class="ayar-kontrol-satir">
                        <div>
                            <div class="ayar-kontrol-ad">Alışkanlıkları Vakitlere Göre Grupla</div>
                            <div class="ayar-kontrol-durum" data-anahtar-durum="rutin_vakit_gruplama">
                                <?php echo $rutinVakitGruplama ? 'Açık (Sabah / Öğle / Akşam / Genel)' : 'Kapalı (Düz liste)'; ?>
                            </div>
                        </div>
                        <form method="POST" action="ayarlar.php" data-ajax="ayar-kaydet">
                            <?php echo csrfAlaniHtml(); ?>
                            <input type="hidden" name="alt_islem" value="anahtar_degistir">
                            <input type="hidden" name="anahtar" value="rutin_vakit_gruplama">
                            <input type="hidden" name="deger" value="<?php echo $rutinVakitGruplama ? '0' : '1'; ?>">
                            <button type="submit"
                                    class="qb-switch-btn <?php echo $rutinVakitGruplama ? 'acik' : ''; ?>"
                                    role="switch"
                                    aria-checked="<?php echo $rutinVakitGruplama ? 'true' : 'false'; ?>"
                                    data-anahtar-btn="rutin_vakit_gruplama">
                                <span class="qb-switch-top"></span>
                                <span class="qb-switch-metin"><?php echo $rutinVakitGruplama ? 'Açık' : 'Kapalı'; ?></span>
                            </button>
                        </form>
                    </div>

                    <div class="ayar-kontrol-satir">
                        <div>
                            <div class="ayar-kontrol-ad">Kısa Kapanış Notu Sor</div>
                            <div class="ayar-kontrol-durum" data-anahtar-durum="kapanis_notu_aktif">
                                <?php echo $kapanisNotuAktif ? 'Açık (Pomodoro ve Ana Hedef bitişinde)' : 'Kapalı'; ?>
                            </div>
                        </div>
                        <form method="POST" action="ayarlar.php" data-ajax="ayar-kaydet">
                            <?php echo csrfAlaniHtml(); ?>
                            <input type="hidden" name="alt_islem" value="anahtar_degistir">
                            <input type="hidden" name="anahtar" value="kapanis_notu_aktif">
                            <input type="hidden" name="deger" value="<?php echo $kapanisNotuAktif ? '0' : '1'; ?>">
                            <button type="submit"
                                    class="qb-switch-btn <?php echo $kapanisNotuAktif ? 'acik' : ''; ?>"
                                    role="switch"
                                    aria-checked="<?php echo $kapanisNotuAktif ? 'true' : 'false'; ?>"
                                    data-anahtar-btn="kapanis_notu_aktif">
                                <span class="qb-switch-top"></span>
                                <span class="qb-switch-metin"><?php echo $kapanisNotuAktif ? 'Açık' : 'Kapalı'; ?></span>
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            <!-- 4. GÖRÜNÜM & SES -->
            <section class="ayar-kart">
                <div class="ayar-kart-ust">
                    <div>
                        <h2 class="ayar-kart-baslik">Görünüm &amp; Ses</h2>
                        <p class="ayar-kart-aciklama">
                            Açık/Koyu tema ve Web Audio ses efektlerini tarayıcında anında yönetebilirsin.
                        </p>
                    </div>
                </div>

                <div class="ayar-kontrol-liste">
                    <div class="ayar-kontrol-satir">
                        <div>
                            <div class="ayar-kontrol-ad">Tema Görünümü</div>
                            <div class="ayar-kontrol-durum" id="ayarTemaDurum">Açık Tema</div>
                        </div>
                        <button type="button" id="ayarTemaBtn" class="buton buton-ikincil">Koyu Temaya Geç</button>
                    </div>

                    <div class="ayar-kontrol-satir">
                        <div>
                            <div class="ayar-kontrol-ad">Bildirim &amp; Ödül Sesleri</div>
                            <div class="ayar-kontrol-durum" id="ayarSesDurum">Açık</div>
                        </div>
                        <button type="button" id="ayarSesBtn" class="buton buton-ikincil">Sesleri Kapat</button>
                    </div>
                </div>
            </section>

        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>