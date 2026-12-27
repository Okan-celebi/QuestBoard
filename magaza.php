<?php
// ============================================================
// magaza.php — QuestBoard Elmas Mağazası (PRG Desenli)
// ============================================================
session_start();
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();

$istekMetodu = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($istekMetodu === 'POST' && !csrfDogrula($_POST['csrf_token'] ?? '')) {
    $_SESSION['mesaj'] = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
    $_SESSION['mesaj_tur'] = 'hata';
    header('Location: magaza.php');
    exit;
}

if ($istekMetodu === 'POST' && isset($_POST['urun_al'])) {
    $urun = $_POST['urun'] ?? '';
    $elmas = (int)($_SESSION['elmas'] ?? 0);
    $dondurmaHakki = (int)($_SESSION['dondurma_hakki'] ?? 0);
    $canlar = (int)($_SESSION['canlar'] ?? 5);
    $xpBoostKalan = (int)($_SESSION['xp_boost_kalan'] ?? 0);
    $ustaUnvani = !empty($_SESSION['usta_unvani']);

    switch ($urun) {
        case 'kalkan':
            $fiyat = 50;
            if ($dondurmaHakki >= 5) {
                $_SESSION['mesaj'] = 'Seri Dondurma Kalkanı zaten maksimum kapasitede (5/5).';
                $_SESSION['mesaj_tur'] = 'hata';
            } elseif ($elmas < $fiyat) {
                $_SESSION['mesaj'] = 'Yetersiz elmas! Seri Dondurma Kalkanı için ' . $fiyat . ' 💎 gerekiyor (Mevcut: ' . $elmas . ' 💎).';
                $_SESSION['mesaj_tur'] = 'hata';
            } else {
                $_SESSION['elmas'] = $elmas - $fiyat;
                $_SESSION['dondurma_hakki'] = $dondurmaHakki + 1;
                $_SESSION['mesaj'] = 'Seri Dondurma Kalkanı satın alındı! Toplam Kalkan: ' . $_SESSION['dondurma_hakki'] . '/5';
                $_SESSION['mesaj_tur'] = 'basari';
            }
            break;

        case 'can':
            $fiyat = 40;
            if ($canlar >= 5) {
                $_SESSION['mesaj'] = 'Canların zaten dolu (5/5).';
                $_SESSION['mesaj_tur'] = 'hata';
            } elseif ($elmas < $fiyat) {
                $_SESSION['mesaj'] = 'Yetersiz elmas! Tam Can Yenileme için ' . $fiyat . ' 💎 gerekiyor (Mevcut: ' . $elmas . ' 💎).';
                $_SESSION['mesaj_tur'] = 'hata';
            } else {
                $_SESSION['elmas'] = $elmas - $fiyat;
                $_SESSION['canlar'] = 5;
                $_SESSION['mesaj'] = 'Canların tamamen yenilendi! Mevcut Can: 5/5';
                $_SESSION['mesaj_tur'] = 'basari';
            }
            break;

        case 'xp_boost':
            $fiyat = 80;
            if ($elmas < $fiyat) {
                $_SESSION['mesaj'] = 'Yetersiz elmas! 2x Puan İksiri için ' . $fiyat . ' 💎 gerekiyor (Mevcut: ' . $elmas . ' 💎).';
                $_SESSION['mesaj_tur'] = 'hata';
            } else {
                $_SESSION['elmas'] = $elmas - $fiyat;
                if (!isset($_SESSION['envanter']) || !is_array($_SESSION['envanter'])) {
                    $_SESSION['envanter'] = ['iksir_2x' => 0];
                }
                $_SESSION['envanter']['iksir_2x'] = (int)($_SESSION['envanter']['iksir_2x'] ?? 0) + 1;
                $_SESSION['mesaj'] = '2x Puan İksiri envanterine eklendi! Profil sayfasından istediğin zaman aktifleştirebilirsin.';
                $_SESSION['mesaj_tur'] = 'basari';
            }
            break;

        case 'usta_unvani':
            $fiyat = 150;
            if ($ustaUnvani) {
                $_SESSION['mesaj'] = 'Usta Çerçevesi & Unvanına zaten sahipsin.';
                $_SESSION['mesaj_tur'] = 'bilgi';
            } elseif ($elmas < $fiyat) {
                $_SESSION['mesaj'] = 'Yetersiz elmas! Usta Çerçevesi & Unvanı için ' . $fiyat . ' 💎 gerekiyor (Mevcut: ' . $elmas . ' 💎).';
                $_SESSION['mesaj_tur'] = 'hata';
            } else {
                $_SESSION['elmas'] = $elmas - $fiyat;
                $_SESSION['usta_unvani'] = true;
                $_SESSION['mesaj'] = 'Tebrikler! Usta Çerçevesi & Unvanı açıldı!';
                $_SESSION['mesaj_tur'] = 'basari';
            }
            break;

        default:
            $_SESSION['mesaj'] = 'Geçersiz mağaza ürünü seçildi.';
            $_SESSION['mesaj_tur'] = 'hata';
            break;
    }

    header('Location: magaza.php');
    exit;
}

if ($istekMetodu === 'POST' && isset($_POST['kisisel_odul_ekle_form'])) {
    $baslik = trim((string)($_POST['baslik'] ?? ''));
    $fiyatHam = trim((string)($_POST['fiyat'] ?? ''));
    $uzunluk = mb_strlen($baslik, 'UTF-8');

    if ($baslik === '' || $uzunluk < 2 || $uzunluk > 80) {
        $_SESSION['mesaj'] = 'Ödül adı 2 ile 80 karakter arasında olmalıdır.';
        $_SESSION['mesaj_tur'] = 'hata';
    } elseif (!ctype_digit($fiyatHam) || (int)$fiyatHam < 1 || (int)$fiyatHam > 10000) {
        $_SESSION['mesaj'] = 'Elmas bedeli 1 ile 10000 arasında olmalıdır.';
        $_SESSION['mesaj_tur'] = 'hata';
    } else {
        $_SESSION['kisisel_oduller'][] = [
            'id'       => uniqid('ko_'),
            'baslik'   => $baslik,
            'fiyat'    => (int)$fiyatHam,
            'kullanim' => 0,
        ];
        $_SESSION['mesaj'] = '"' . $baslik . '" (' . (int)$fiyatHam . ' 💎) kişisel ödüllerine eklendi!';
        $_SESSION['mesaj_tur'] = 'basari';
    }
    header('Location: magaza.php');
    exit;
}

if ($istekMetodu === 'POST' && isset($_POST['kisisel_odul_al_form'])) {
    $odulId = trim((string)($_POST['odul_id'] ?? ''));
    foreach ($_SESSION['kisisel_oduller'] as &$odul) {
        if (($odul['id'] ?? '') === $odulId) {
            $fiyat = max(1, (int)($odul['fiyat'] ?? 1));
            $elmas = (int)($_SESSION['elmas'] ?? 0);
            if ($elmas < $fiyat) {
                $_SESSION['mesaj'] = 'Yetersiz elmas! Bu ödül için ' . $fiyat . ' 💎 gerekiyor.';
                $_SESSION['mesaj_tur'] = 'hata';
            } else {
                $_SESSION['elmas'] = $elmas - $fiyat;
                $odul['kullanim'] = (int)($odul['kullanim'] ?? 0) + 1;
                $_SESSION['mesaj'] = '"' . ($odul['baslik'] ?? 'Ödül') . '" ödülünü aldın! (-' . $fiyat . ' 💎)';
                $_SESSION['mesaj_tur'] = 'basari';
            }
            break;
        }
    }
    unset($odul);
    header('Location: magaza.php');
    exit;
}

if ($istekMetodu === 'POST' && isset($_POST['kisisel_odul_sil_form'])) {
    $odulId = trim((string)($_POST['odul_id'] ?? ''));
    foreach ($_SESSION['kisisel_oduller'] as $idx => $odul) {
        if (($odul['id'] ?? '') === $odulId) {
            $silinenAd = (string)($odul['baslik'] ?? '');
            array_splice($_SESSION['kisisel_oduller'], $idx, 1);
            $_SESSION['mesaj'] = '"' . $silinenAd . '" kişisel ödülü silindi.';
            $_SESSION['mesaj_tur'] = 'bilgi';
            break;
        }
    }
    header('Location: magaza.php');
    exit;
}

if ($istekMetodu === 'POST' && isset($_POST['jeton_bozdur_form'])) {
    $jeton = max(0, (int)($_SESSION['kullanici']['odak_jetonu'] ?? 0));
    if ($jeton < 1) {
        $_SESSION['mesaj'] = 'Bozdurmak için en az 1 🪙 Odak Jetonu gerekiyor.';
        $_SESSION['mesaj_tur'] = 'hata';
    } else {
        $_SESSION['kullanici']['odak_jetonu'] = $jeton - 1;
        $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + 20;
        $_SESSION['mesaj'] = '1 🪙 Odak Jetonu bozduruldu! +20 💎 Elmas kazandın.';
        $_SESSION['mesaj_tur'] = 'basari';
    }
    header('Location: magaza.php');
    exit;
}

if ($istekMetodu === 'POST' && isset($_POST['surpriz_kutu_ac_form'])) {
    $odeme = trim((string)($_POST['odeme_turu'] ?? 'jeton'));
    $sonuc = surprizSandikAcIslem($odeme);
    $_SESSION['mesaj'] = $sonuc['mesaj'];
    $_SESSION['mesaj_tur'] = $sonuc['mesaj_tur'];
    header('Location: magaza.php');
    exit;
}

$elmas = (int)($_SESSION['elmas'] ?? 60);
$canlar = (int)($_SESSION['canlar'] ?? 5);
$dondurmaHakki = (int)($_SESSION['dondurma_hakki'] ?? 2);
$xpBoostKalan = (int)($_SESSION['xp_boost_kalan'] ?? 0);
$envanterIksir = max(0, (int)($_SESSION['envanter']['iksir_2x'] ?? 0));
$odakJetonu = max(0, (int)($_SESSION['kullanici']['odak_jetonu'] ?? 0));
$ustaUnvani = !empty($_SESSION['usta_unvani']);
$kisiselOduller = $_SESSION['kisisel_oduller'] ?? [];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mağaza — QuestBoard</title>
    <link rel="stylesheet" href="<?php echo guvenliCikti(varlikUrl('assets/style.css')); ?>">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <!-- ÜST DURUM ÖZET PANELİ -->
        <section class="ozet-panel">
            <div class="ozet-kart duo-stat-kalkan">
                <span class="ozet-deger">💎 <span data-stat="elmas"><?php echo guvenliCikti($elmas); ?></span></span>
                <span class="ozet-etiket">Mevcut Elmas</span>
            </div>
            <div class="ozet-kart ozet-streak">
                <span class="ozet-deger"><span data-stat="canlar"><?php echo guvenliCikti($canlar); ?></span> / 5</span>
                <span class="ozet-etiket">Can Durumu</span>
            </div>
            <div class="ozet-kart duo-stat-kalkan">
                <span class="ozet-deger"><span data-stat="kalkan"><?php echo guvenliCikti($dondurmaHakki); ?></span> / 5</span>
                <span class="ozet-etiket">Seri Dondurma Kalkanı</span>
            </div>
            <div class="ozet-kart ozet-xp">
                <span class="ozet-deger"><span data-stat="boost"><?php echo guvenliCikti($xpBoostKalan); ?></span> Hak</span>
                <span class="ozet-etiket">Aktif 2x Puan Hakkı</span>
            </div>
        </section>

        <!-- 4 ÜRÜNLÜK MAĞAZA GRİDİ -->
        <section class="rutin-grid">

            <!-- 1. Seri Dondurma Kalkanı -->
            <div class="rutin-kart" data-magaza-kart="kalkan">
                <h2 class="rutin-baslik">Seri Dondurma Kalkanı</h2>
                <span class="badge badge-kategori">50 💎</span>
                <p class="gorev-detay">
                    Rutin serinin kırılmasını önlemek için kullanabileceğin kalkan hakkını +1 artırır. En fazla 5 adet tutulabilir.
                </p>
                <div class="rutin-istatistik">
                    <span>Stok: <strong><span data-stat="kalkan"><?php echo guvenliCikti($dondurmaHakki); ?></span> / 5</strong></span>
                </div>
                <form method="POST" action="magaza.php" data-ajax="magaza-al" style="width: 100%; margin-top: auto;">
                    <?php echo csrfAlaniHtml(); ?>
                    <input type="hidden" name="urun" value="kalkan">
                    <?php if ($dondurmaHakki >= 5): ?>
                        <button type="submit" name="urun_al" class="buton buton-ikincil" style="width: 100%;" disabled>
                            Maksimumda (5/5)
                        </button>
                    <?php elseif ($elmas < 50): ?>
                        <button type="submit" name="urun_al" class="buton buton-ikincil" style="width: 100%;" disabled>
                            Yetersiz Elmas (50 💎)
                        </button>
                    <?php else: ?>
                        <button type="submit" name="urun_al" class="buton buton-tamamla">
                            Satın Al (50 💎)
                        </button>
                    <?php endif; ?>
                </form>
            </div>

            <!-- 2. Tam Can Yenileme -->
            <div class="rutin-kart" data-magaza-kart="can">
                <h2 class="rutin-baslik">Tam Can Yenileme</h2>
                <span class="badge badge-yuksek">40 💎</span>
                <p class="gorev-detay">
                    Azalan canlarını anında 5/5 seviyesine çıkararak görev ve alışkanlık macerana tam güç devam etmeni sağlar.
                </p>
                <div class="rutin-istatistik">
                    <span>Mevcut Can: <strong><span data-stat="canlar"><?php echo guvenliCikti($canlar); ?></span> / 5</strong></span>
                </div>
                <form method="POST" action="magaza.php" data-ajax="magaza-al" style="width: 100%; margin-top: auto;">
                    <?php echo csrfAlaniHtml(); ?>
                    <input type="hidden" name="urun" value="can">
                    <?php if ($canlar >= 5): ?>
                        <button type="submit" name="urun_al" class="buton buton-ikincil" style="width: 100%;" disabled>
                            Canlar Dolu (5/5)
                        </button>
                    <?php elseif ($elmas < 40): ?>
                        <button type="submit" name="urun_al" class="buton buton-ikincil" style="width: 100%;" disabled>
                            Yetersiz Elmas (40 💎)
                        </button>
                    <?php else: ?>
                        <button type="submit" name="urun_al" class="buton buton-birincil" style="width: 100%;">
                            Yenile (40 💎)
                        </button>
                    <?php endif; ?>
                </form>
            </div>

            <!-- 3. 2x Puan İksiri (Envantere Eklenir) -->
            <div class="rutin-kart" data-magaza-kart="xp_boost">
                <h2 class="rutin-baslik">2x Puan İksiri</h2>
                <span class="badge badge-orta">80 💎</span>
                <p class="gorev-detay">
                    Envanterine eklenir. Profil sayfandan aktifleştirdiğinde sonraki 3 tamamlamada 2x Lig Puanı kazandırır!
                </p>
                <div class="rutin-istatistik">
                    <span>Envanterde: <strong><span data-stat="envanter_iksir_2x"><?php echo guvenliCikti($envanterIksir); ?></span> Adet</strong></span>
                </div>
                <form method="POST" action="magaza.php" data-ajax="magaza-al" style="width: 100%; margin-top: auto;">
                    <?php echo csrfAlaniHtml(); ?>
                    <input type="hidden" name="urun" value="xp_boost">
                    <?php if ($elmas < 80): ?>
                        <button type="submit" name="urun_al" class="buton buton-ikincil" style="width: 100%;" disabled>
                            Yetersiz Elmas (80 💎)
                        </button>
                    <?php else: ?>
                        <button type="submit" name="urun_al" class="buton buton-tamamla">
                            Satın Al (80 💎)
                        </button>
                    <?php endif; ?>
                </form>
            </div>

            <!-- 4. Usta Çerçevesi & Unvanı -->
            <div class="rutin-kart <?php echo $ustaUnvani ? 'rutin-kart-tamamlandi' : ''; ?>" data-magaza-kart="usta_unvani">
                <h2 class="rutin-baslik">Usta Çerçevesi &amp; Unvanı</h2>
                <span class="badge badge-orta-z">150 💎</span>
                <p class="gorev-detay">
                    Tek seferlik prestij ürünü! Üst menüde ve haftalık lig sıralamasında adının yanında özel taç simgesi görünür.
                </p>
                <div class="rutin-istatistik">
                    <span>Durum: <strong data-usta-durum><?php echo $ustaUnvani ? 'Sahipsin ✓' : 'Kilidi Kapalı'; ?></strong></span>
                </div>
                <form method="POST" action="magaza.php" data-ajax="magaza-al" style="width: 100%; margin-top: auto;">
                    <?php echo csrfAlaniHtml(); ?>
                    <input type="hidden" name="urun" value="usta_unvani">
                    <?php if ($ustaUnvani): ?>
                        <div class="rutin-tamamlandi-etiket">
                            Sahipsin ✓
                        </div>
                    <?php elseif ($elmas < 150): ?>
                        <button type="submit" name="urun_al" class="buton buton-ikincil" style="width: 100%;" disabled>
                            Yetersiz Elmas (150 💎)
                        </button>
                    <?php else: ?>
                        <button type="submit" name="urun_al" class="buton buton-birincil" style="width: 100%;">
                            Satın Al (150 💎)
                        </button>
                    <?php endif; ?>
                </form>
            </div>

        </section>

        <!-- SÜRPRİZ SANDIK & ODAK JETONU BÖLÜMÜ -->
        <section class="surpriz-sandik-kart qb-bilgi-kart" data-surpriz-sandik-bolum aria-label="Sürpriz Sandık ve Odak Jetonu">
            <button type="button" class="qb-bilgi-btn" data-qb-bilgi-btn aria-label="Sürpriz sandık kuralları ve havuzu" aria-expanded="false" title="Bilgi">?</button>
            <div class="qb-bilgi-kaynak" hidden>
                <div class="qb-bilgi-popover-baslik">Sürpriz Sandık &amp; Odak Jetonu</div>
                <ul>
                    <li>Ödüllü Pomodoro oturumlarından kazandığın Odak Jetonlarını elmasa çevirebilir veya şans sandığı açabilirsin.</li>
                    <li>Havuz: %40 +45 💎 · %25 +25 Puan + 30 💎 · %20 2x İksir · %10 +90 💎 · %5 +160 💎</li>
                </ul>
            </div>
            <div class="surpriz-sandik-ust">
                <div>
                    <h2 class="bolum-baslik" style="text-align: left; margin-bottom: 4px;">Sürpriz Sandık &amp; Odak Jetonu</h2>
                </div>
                <div class="jeton-bakiye-kapsul">
                    🪙 <strong data-stat="odak_jetonu"><?php echo $odakJetonu; ?></strong> Odak Jetonu
                </div>
            </div>

            <div class="surpriz-sandik-aksiyonlar">
                <form method="POST" action="magaza.php" data-ajax="jeton-bozdur" style="display:inline;">
                    <?php echo csrfAlaniHtml(); ?>
                    <button type="submit"
                            name="jeton_bozdur_form"
                            id="jetonBozdurBtn"
                            class="buton <?php echo ($odakJetonu >= 1) ? 'buton-tamamla' : 'buton-ikincil'; ?>"
                            <?php echo ($odakJetonu >= 1) ? '' : 'disabled'; ?>>
                        1 🪙 → +20 💎 Bozdur
                    </button>
                </form>

                <div class="surpriz-sandik-ac-grup">
                    <form method="POST" action="magaza.php" data-ajax="surpriz-kutu-ac" style="display:inline;">
                        <?php echo csrfAlaniHtml(); ?>
                        <input type="hidden" name="odeme_turu" value="jeton">
                        <button type="submit"
                                name="surpriz_kutu_ac_form"
                                id="sandikJetonBtn"
                                class="buton <?php echo ($odakJetonu >= 3) ? 'buton-birincil' : 'buton-ikincil'; ?>"
                                <?php echo ($odakJetonu >= 3) ? '' : 'disabled'; ?>>
                            3 🪙 ile Aç
                        </button>
                    </form>
                    <form method="POST" action="magaza.php" data-ajax="surpriz-kutu-ac" style="display:inline;">
                        <?php echo csrfAlaniHtml(); ?>
                        <input type="hidden" name="odeme_turu" value="elmas">
                        <button type="submit"
                                name="surpriz_kutu_ac_form"
                                id="sandikElmasBtn"
                                class="buton <?php echo ($elmas >= 100) ? 'buton-birincil' : 'buton-ikincil'; ?>"
                                <?php echo ($elmas >= 100) ? '' : 'disabled'; ?>>
                            100 💎 ile Aç
                        </button>
                    </form>
                </div>
            </div>

            <div class="surpriz-sandik-sonuc" id="surprizSandikSonuc" hidden>
                <span class="surpriz-sonuc-ikon" id="surprizSonucIkon">💎</span>
                <div class="surpriz-sonuc-metin">
                    <strong>Sandık Ödülü!</strong>
                    <span id="surprizSonucDetay"></span>
                </div>
            </div>
        </section>

        <!-- KİŞİSEL ÖDÜLLERİM (KENDİ MAĞAZAN) -->
        <section class="kisisel-magaza-bolum" aria-label="Kişisel Ödüllerim">
            <div class="kisisel-magaza-ust">
                <h2 class="bolum-baslik" style="text-align: left; margin-bottom: 4px;">Kişisel Ödüllerim</h2>
            </div>

            <form method="POST" action="magaza.php" class="kisisel-odul-ekle-form" data-ajax="kisisel-odul-ekle">
                <?php echo csrfAlaniHtml(); ?>
                <input type="text"
                       name="baslik"
                       class="form-girdi kisisel-odul-ad-input"
                       placeholder="Ödül Adı (örn: 1 Bölüm Dizi)"
                       maxlength="80"
                       required>
                <input type="number"
                       name="fiyat"
                       class="form-girdi kisisel-odul-fiyat-input"
                       placeholder="Elmas"
                       min="1"
                       max="10000"
                       value="50"
                       required>
                <button type="submit" name="kisisel_odul_ekle_form" class="buton buton-birincil">+ Ekle</button>
            </form>

            <div class="rutin-grid kisisel-odul-grid" id="kisiselOdulListe">
                <?php if (empty($kisiselOduller)): ?>
                    <div class="bos-durum-mini" style="grid-column: 1 / -1;">
                        <div class="bos-durum-mini-metin">
                            <strong>Henüz kişisel ödül eklemedin.</strong>
                            <span>Yukarıdaki alandan kendine motivasyon ödülleri ekleyebilirsin!</span>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($kisiselOduller as $kOdul): ?>
                        <?php echo kisiselOdulKartiHtmlOlustur($kOdul, $elmas); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
