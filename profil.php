<?php
// ============================================================
// profil.php — Kullanıcı Profili İskeleti & İksir Envanteri
// ============================================================
session_start();
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();

// POST Fallback (PRG)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
        $_SESSION['mesaj'] = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
        $_SESSION['mesaj_tur'] = 'hata';
        header('Location: profil.php');
        exit;
    }

    if (isset($_POST['iksir_aktiflestir'])) {
        if (!isset($_SESSION['envanter']) || !is_array($_SESSION['envanter'])) {
            $_SESSION['envanter'] = ['iksir_2x' => 0];
        }
        $adet = (int)($_SESSION['envanter']['iksir_2x'] ?? 0);
        if ($adet < 1) {
            $_SESSION['mesaj'] = 'Envanterinde aktif edilecek 2x Puan İksiri bulunmuyor.';
            $_SESSION['mesaj_tur'] = 'hata';
        } else {
            $_SESSION['envanter']['iksir_2x'] = $adet - 1;
            $_SESSION['xp_boost_kalan'] = (int)($_SESSION['xp_boost_kalan'] ?? 0) + 3;
            $_SESSION['mesaj'] = '2x Puan İksiri aktifleştirildi! Sonraki ' . $_SESSION['xp_boost_kalan'] . ' tamamlamada 2x Lig Puanı kazanacaksın.';
            $_SESSION['mesaj_tur'] = 'basari';
        }
        header('Location: profil.php');
        exit;
    }

    if (isset($_POST['kategori_ekle_form'])) {
        $hamAd = trim((string)($_POST['kategori_adi'] ?? ''));
        $uzunluk = mb_strlen($hamAd, 'UTF-8');
        if ($hamAd === '' || $uzunluk < 2 || $uzunluk > 40) {
            $_SESSION['mesaj'] = 'Alan adı 2 ile 40 karakter arasında olmalıdır.';
            $_SESSION['mesaj_tur'] = 'hata';
        } else {
            $varMi = false;
            foreach (kategorileriGetir() as $mKat) {
                if (mb_strtolower($mKat, 'UTF-8') === mb_strtolower($hamAd, 'UTF-8')) {
                    $varMi = true;
                    break;
                }
            }
            if ($varMi) {
                $_SESSION['mesaj'] = '"' . $hamAd . '" alanı zaten mevcut.';
                $_SESSION['mesaj_tur'] = 'bilgi';
            } else {
                $_SESSION['ozel_kategoriler'][] = $hamAd;
                yetenekleriSenkronla();
                $_SESSION['mesaj'] = '"' . $hamAd . '" alanı Yetenek Ağacına eklendi (Sv. 1)!';
                $_SESSION['mesaj_tur'] = 'basari';
            }
        }
        header('Location: profil.php');
        exit;
    }
}

yetenekleriSenkronla();
rozetKontrolEt($_SESSION);
$ozet = canliOzetOlustur();
$kullaniciAdi = trim((string)($_SESSION['ad_soyad'] ?? $_SESSION['kullanici_adi'] ?? 'QuestBoard Kaşifi'));
$basHarf = basHarfleriAl($kullaniciAdi);
$ustaUnvani = !empty($ozet['usta_unvani']);
$ligBilgi = ligBilgisiGetir($_SESSION['mevcut_lig'] ?? 1);
$tamamlananGorevSayisi = (int)($ozet['gorev_istatistik']['tamamlanan'] ?? 0);
$rekorSeri = (int)($ozet['rekor_seri'] ?? 0);
$elmas = (int)($ozet['elmas'] ?? 0);
$iksirAdet = (int)($ozet['envanter_iksir_2x'] ?? 0);
$boostKalan = (int)($ozet['xp_boost_kalan'] ?? 0);
$yetenekler = $_SESSION['yetenekler'] ?? [];
$kapanisNotlari = $_SESSION['kapanis_notlari'] ?? [];

// Başarımlar & özet metrikleri
$tumGorevler = is_array($_SESSION['gorevler'] ?? null) ? $_SESSION['gorevler'] : [];
$tumRutinler = is_array($_SESSION['rutinler'] ?? null) ? $_SESSION['rutinler'] : [];
$haftalikPuan = (int)($_SESSION['haftalik_puan'] ?? 0);
$gorevIstatistik = ozetIstatistikHesapla($tumGorevler);

$enYuksekStreak = 0;
$toplamTamamlama = 0;
foreach ($tumRutinler as $r) {
    $enYuksekStreak = max($enYuksekStreak, (int)($r['en_uzun_streak'] ?? 0), (int)($r['streak'] ?? 0));
    $toplamTamamlama += (int)($r['toplam_tamamlama'] ?? 0);
}

$tamamlanmaOrani = ($gorevIstatistik['toplam'] > 0)
    ? round(($gorevIstatistik['tamamlanan'] / $gorevIstatistik['toplam']) * 100)
    : 0;

$tumRozetler = [
    'ilk_adim'    => ['🌟', 'İlk Adım', 'İlk görevini başarıyla tamamla'],
    'bes_gorev'   => ['📋', 'Beşli Görev', 'Toplamda 5 görev tamamla'],
    'on_gorev'    => ['📚', 'Düzenli Çalışkan', 'Toplamda 10 görev tamamla'],
    'elli_gorev'  => ['🏅', 'Görev Ustası', 'Toplamda 50 görev tamamla'],
    'ates_serisi' => ['🔥', 'Ateş Serisi', 'Bir rutinde 7 günlük seriye ulaş'],
    'seviye5'     => ['⚔️', 'Deneyimli Savaşçı', '5. Seviyeye ulaş'],
    'efsane'      => ['🏆', 'QuestBoard Efsanesi', '10. Seviyeye ulaş']
];
$kazanilanlar = is_array($_SESSION['rozetler'] ?? null) ? $_SESSION['rozetler'] : [];
$kazanilanSayi = count(array_intersect(array_keys($tumRozetler), $kazanilanlar));
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil &amp; Envanter — QuestBoard</title>
    <link rel="stylesheet" href="<?php echo guvenliCikti(varlikUrl('assets/style.css')); ?>">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <!-- ÜST PROFIL KARTI (İSKELET) -->
        <section class="profil-ust-kart" aria-label="Kullanıcı profil özeti">
            <div class="profil-ust-baslik-alan">
                <div class="profil-avatar-daire">
                    <span><?php echo guvenliCikti($basHarf); ?></span>
                    <span class="profil-avatar-tac" data-usta-tac <?php echo $ustaUnvani ? '' : 'hidden'; ?> title="Usta Unvanı">👑</span>
                </div>
                <div class="profil-bilgi">
                    <h1 class="profil-kullanici-ad">
                        <?php echo guvenliCikti($kullaniciAdi); ?>
                    </h1>
                    <div class="profil-lig-rozet">
                        <span><?php echo $ligBilgi['ikon']; ?></span>
                        <span><?php echo guvenliCikti($ligBilgi['ad']); ?></span>
                    </div>
                </div>
            </div>

            <div class="profil-istat-satir">
                <div class="profil-istat-kutu">
                    <span class="profil-istat-deger" data-stat="gorev_tamamlanan"><?php echo $tamamlananGorevSayisi; ?></span>
                    <span class="profil-istat-etiket">Tamamlanan Görev</span>
                </div>
                <div class="profil-istat-kutu">
                    <span class="profil-istat-deger">🔥 <span data-stat="rekor_seri"><?php echo $rekorSeri; ?></span></span>
                    <span class="profil-istat-etiket">Rekor Seri (Gün)</span>
                </div>
                <div class="profil-istat-kutu">
                    <span class="profil-istat-deger">💎 <span data-stat="elmas"><?php echo $elmas; ?></span></span>
                    <span class="profil-istat-etiket">Elmas</span>
                </div>
            </div>
        </section>

        <!-- ENVANTERİM (İKSİRLER) -->
        <section class="profil-envanter-kart" aria-label="Envanterim">
            <div class="profil-envanter-ust">
                <h2 class="bolum-baslik" style="text-align: left; margin-bottom: 0;">Envanterim (İksirler)</h2>
                <span class="profil-boost-etiket" id="profilBoostDurum" <?php echo ($boostKalan > 0) ? '' : 'hidden'; ?>>
                    Aktif: <strong data-stat="boost"><?php echo $boostKalan; ?></strong> işlem kaldı
                </span>
            </div>

            <div class="envanter-satir">
                <div class="envanter-sol">
                    <div class="envanter-detay">
                        <div class="envanter-ad-satir">
                            <h3 class="envanter-ad">2x Puan İksiri</h3>
                            <span class="badge badge-orta">Stok: <strong data-stat="envanter_iksir_2x"><?php echo $iksirAdet; ?></strong></span>
                        </div>
                        <p class="envanter-aciklama">Aktifleştirdiğinde sonraki 3 görev veya alışkanlık tamamlamada 2x Lig Puanı kazandırır.</p>
                    </div>
                </div>

                <div class="envanter-aksiyon">
                    <form method="POST" action="profil.php" data-ajax="iksir-aktiflestir">
                        <?php echo csrfAlaniHtml(); ?>
                        <button type="submit"
                                name="iksir_aktiflestir"
                                id="iksirAktiflestirBtn"
                                class="buton <?php echo ($iksirAdet > 0) ? 'buton-tamamla' : 'buton-ikincil'; ?>"
                                <?php echo ($iksirAdet > 0) ? '' : 'disabled'; ?>>
                            İksiri Aktifleştir
                        </button>
                    </form>
                    <a href="magaza.php" class="buton buton-ikincil">Mağaza</a>
                </div>
            </div>
        </section>

        <!-- YETENEK AĞACI -->
        <section class="profil-yetenek-kart qb-bilgi-kart" aria-label="Yetenek Ağacı">
            <button type="button" class="qb-bilgi-btn" data-qb-bilgi-btn aria-label="Yetenek ağacı açıklaması" aria-expanded="false" title="Bilgi">?</button>
            <div class="qb-bilgi-kaynak" hidden>
                <div class="qb-bilgi-popover-baslik">Yetenek Ağacı</div>
                <p>Tamamladığın görevler, alışkanlıklar ve odak oturumları ilgili kategoride ustalık kazandırır.</p>
            </div>
            <div class="profil-envanter-ust">
                <div>
                    <h2 class="bolum-baslik" style="text-align: left; margin-bottom: 2px;">Yetenek Ağacı</h2>
                </div>
            </div>

            <form method="POST" action="profil.php" class="yetenek-ekle-form" data-ajax="kategori-ekle">
                <?php echo csrfAlaniHtml(); ?>
                <input type="text"
                       name="kategori_adi"
                       id="yetenekYeniAlanInput"
                       class="form-girdi yetenek-ekle-girdi"
                       placeholder="Yeni alan / kategori adı (örn: Yabancı Dil, Yazılım)..."
                       maxlength="40"
                       required>
                <button type="submit" name="kategori_ekle_form" class="buton buton-birincil">+ Yeni Alan / Kategori Ekle</button>
            </form>

            <div class="yetenek-agaci-grid" id="yetenekAgaciGrid">
                <?php foreach ($yetenekler as $katAd => $katVeri): ?>
                    <?php echo yetenekKartiHtmlOlustur((string)$katAd, (array)$katVeri); ?>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- SON KAPANIŞ NOTLARI -->
        <section class="profil-kapanis-kart" aria-label="Son Kapanış Notları">
            <div class="profil-envanter-ust">
                <h2 class="bolum-baslik" style="text-align: left; margin-bottom: 0;">Son Kapanış Notları</h2>
                <span class="badge badge-kategori"><?php echo count($kapanisNotlari); ?> / 15</span>
            </div>

            <?php if (empty($kapanisNotlari)): ?>
                <p class="kisisel-magaza-alt">Henüz kaydedilmiş kapanış notu yok. Pomodoro veya Ana Hedef bitişinde ekleyebilirsin.</p>
            <?php else: ?>
                <ul class="kapanis-notlari-liste">
                    <?php foreach ($kapanisNotlari as $kNot): ?>
                        <li class="kapanis-not-satir">
                            <div class="kapanis-not-ust">
                                <span class="badge <?php echo (($kNot['kaynak'] ?? '') === 'ana_hedef') ? 'badge-tamamlandi' : 'badge-devam'; ?>">
                                    <?php echo (($kNot['kaynak'] ?? '') === 'ana_hedef') ? '🐸 Ana Hedef' : 'Pomodoro'; ?>
                                </span>
                                <strong class="kapanis-not-baslik"><?php echo guvenliCikti($kNot['baslik'] ?? ''); ?></strong>
                                <span class="kapanis-not-tarih"><?php echo guvenliCikti($kNot['tarih'] ?? ''); ?></span>
                            </div>
                            <p class="kapanis-not-metin"><?php echo guvenliCikti($kNot['not'] ?? ''); ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <div id="basarimlar" class="profil-basarimlar-bolum">
            <!-- GENEL ÖZET METRİKLER (4'lü Üst Özet Şeridi) -->
            <section class="ozet-panel" aria-label="Genel özet metrikler">
                <div class="ozet-kart ozet-xp">
                    <span class="ozet-deger"><span data-stat="haftalik_puan"><?php echo $haftalikPuan; ?></span> Puan</span>
                    <span class="ozet-etiket">Haftalık Lig Puanı</span>
                </div>
                <div class="ozet-kart ozet-tamamlanan">
                    <span class="ozet-deger">%<?php echo $tamamlanmaOrani; ?></span>
                    <span class="ozet-etiket">Görev Başarısı</span>
                </div>
                <div class="ozet-kart ozet-streak">
                    <span class="ozet-deger">🔥 <span data-stat="rekor_seri"><?php echo $enYuksekStreak; ?></span> Gün</span>
                    <span class="ozet-etiket">En Uzun Seri</span>
                </div>
                <div class="ozet-kart ozet-toplam">
                    <span class="ozet-deger"><?php echo $toplamTamamlama; ?> Kez</span>
                    <span class="ozet-etiket">Rutin Yapıldı</span>
                </div>
            </section>

            <!-- BAŞARIMLARIM (ROZET VİTRİNİ) -->
            <section class="form-kart bolum-kart" aria-label="Başarımlarım">
                <h2 class="bolum-baslik" style="text-align: left; margin-bottom: 16px;">
                    Başarımlarım <span class="badge badge-kategori"><?php echo $kazanilanSayi; ?> / <?php echo count($tumRozetler); ?></span>
                </h2>
                <div class="rozet-listesi" style="justify-content: flex-start;">
                    <?php foreach ($tumRozetler as $key => $rBilgi):
                        $kazandiMi = in_array($key, $kazanilanlar, true);
                    ?>
                        <div class="rozet-item <?php echo $kazandiMi ? 'rozet-kazanildi' : 'rozet-kilitli'; ?>">
                            <span class="rozet-ikon"><?php echo $rBilgi[0]; ?></span>
                            <div>
                                <div class="rozet-isim">
                                    <?php echo guvenliCikti($rBilgi[1]); ?>
                                    <?php if ($kazandiMi): ?>
                                        <span style="color: #58cc02; font-size: 0.8rem;">✓ AÇIK</span>
                                    <?php else: ?>
                                        <span style="color: var(--metin-soluk); font-size: 0.8rem;">KİLİTLİ</span>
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
        </div>

    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
