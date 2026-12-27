<?php
// ============================================================
// rutinler.php — Yatay İnce Satır Alışkanlıklar & Seri Takibi
// ============================================================
session_start();
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();
$_SESSION['aktif_alan'] = 'rutinler';

$bugun = efektifBugunTarihi();
$istekMetodu = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ---- RUTİN EKLEME / TAMAMLAMA / AKSİYONLAR (POST FALLBACK) ----
if ($istekMetodu === 'POST') {
    if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
        $_SESSION['mesaj'] = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
        $_SESSION['mesaj_tur'] = 'hata';
        header('Location: rutinler.php');
        exit;
    }

    if (isset($_POST['rutin_ekle_form'])) {
        $kayitTuru = trim((string)($_POST['kayit_turu'] ?? 'iyi'));
        if ($kayitTuru === 'birakma') {
            $hazirBirakma = yeniBirakmaHazirla($_POST);
            if (!empty($hazirBirakma['hata'])) {
                $_SESSION['mesaj'] = $hazirBirakma['hata'];
                $_SESSION['mesaj_tur'] = 'hata';
            } else {
                $yeniBirakma = $hazirBirakma['birakma'];
                if (!isset($_SESSION['birakma_sayaclari']) || !is_array($_SESSION['birakma_sayaclari'])) {
                    $_SESSION['birakma_sayaclari'] = [];
                }
                $_SESSION['birakma_sayaclari'][] = $yeniBirakma;
                $_SESSION['mesaj'] = '"' . $yeniBirakma['baslik'] . '" bırakma sayacı başlatıldı!';
                $_SESSION['mesaj_tur'] = 'basari';
            }
            header('Location: rutinler.php?sekme=birakma');
            exit;
        }

        $hazirRutin = yeniRutinHazirla($_POST);
        if (!empty($hazirRutin['hata'])) {
            $_SESSION['mesaj'] = $hazirRutin['hata'];
            $_SESSION['mesaj_tur'] = 'hata';
        } else {
            $yeniRutin = $hazirRutin['rutin'];
            if (!isset($_SESSION['rutinler']) || !is_array($_SESSION['rutinler'])) {
                $_SESSION['rutinler'] = [];
            }
            $_SESSION['rutinler'][] = $yeniRutin;
            yetenekleriSenkronla();
            $_SESSION['mesaj'] = '"' . $yeniRutin['baslik'] . '" alışkanlığı eklendi!';
            $_SESSION['mesaj_tur'] = 'basari';
        }
        header('Location: rutinler.php');
        exit;
    }

    if (isset($_POST['boz_birakma']) && isset($_POST['birakma_id'])) {
        $bId = trim((string)$_POST['birakma_id']);
        if (isset($_SESSION['birakma_sayaclari']) && is_array($_SESSION['birakma_sayaclari'])) {
            foreach ($_SESSION['birakma_sayaclari'] as &$kayit) {
                if (($kayit['id'] ?? '') === $bId) {
                    birakmaSayaciBozIsle($kayit, $bugun);
                    $_SESSION['mesaj'] = '"' . ($kayit['baslik'] ?? 'Sayaç') . '" sıfırlandı.';
                    $_SESSION['mesaj_tur'] = 'bilgi';
                    break;
                }
            }
            unset($kayit);
        }
        header('Location: rutinler.php?sekme=birakma');
        exit;
    }

    if (isset($_POST['tamamla_rutin']) && isset($_POST['rutin_id'])) {
        $id = $_POST['rutin_id'];
        if (isset($_SESSION['rutinler']) && is_array($_SESSION['rutinler'])) {
            foreach ($_SESSION['rutinler'] as &$rutin) {
                if (($rutin['id'] ?? '') === $id && empty($rutin['bugun_tamamlandi'])) {
                    $sonuc = rutinTamamlamaIsle($rutin, $bugun);
                    $_SESSION['mesaj'] = $sonuc['mesaj'];
                    $_SESSION['mesaj_tur'] = $sonuc['mesaj_tur'];
                    break;
                }
            }
            unset($rutin);
        }
        header('Location: rutinler.php');
        exit;
    }

    if (isset($_POST['gunluk_sifirla'])) {
        if (isset($_SESSION['rutinler']) && is_array($_SESSION['rutinler'])) {
            foreach ($_SESSION['rutinler'] as &$rutin) {
                $rutin['bugun_tamamlandi'] = false;
            }
            unset($rutin);
        }
        $_SESSION['bugun_odullu_rutin'] = 0;
        $_SESSION['mesaj'] = 'Yeni gün başladı! Tüm alışkanlıklar sıfırlandı, hedeflerini tamamla!';
        $_SESSION['mesaj_tur'] = 'bilgi';
        header('Location: rutinler.php');
        exit;
    }
}

$tumRutinler = $_SESSION['rutinler'] ?? [];
$bugunTamamlanan = 0;

if (is_array($tumRutinler)) {
    foreach ($tumRutinler as $r) {
        if (!empty($r['bugun_tamamlandi'])) {
            $bugunTamamlanan++;
        }
    }
}

$toplamRutin = is_array($tumRutinler) ? count($tumRutinler) : 0;
$gunlukYuzde = ($toplamRutin > 0) ? round(($bugunTamamlanan / $toplamRutin) * 100) : 0;
$hepsiTamamlandi = ($toplamRutin > 0 && $bugunTamamlanan >= $toplamRutin);
$ikonlar = ['📋','🏋️','📖','💧','💻','🧘','🚶','🎵','✍️','🍎','💤','🧹','📸','🎨','🏃','🧠','🎯','🔥','🚫'];
$vakitGruplama = !empty($_SESSION['ayarlar']['rutin_vakit_gruplama']);
$vakitBasliklari = rutinVakitGruplariGetir();
$siklikEtiketleri = rutinSiklikEtiketleriGetir();
$kategoriler = kategorileriGetir();
$birakmaSayaclari = $_SESSION['birakma_sayaclari'] ?? [];
$toplamBirakma = is_array($birakmaSayaclari) ? count($birakmaSayaclari) : 0;
$aktifSekme = (($_GET['sekme'] ?? 'iyi') === 'birakma') ? 'birakma' : 'iyi';
odulLimitleriniKontrolEt();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alışkanlıklar &amp; Rutin Yolu — QuestBoard</title>
    <link rel="stylesheet" href="<?php echo guvenliCikti(varlikUrl('assets/style.css')); ?>">
</head>
<body class="sayfa-rutinler">

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <!-- KOMPAKT 2'Lİ ÜST SEKME -->
        <div class="rutin-sekme-cubuk" role="tablist" aria-label="Alışkanlık görünüm sekmeleri">
            <button type="button"
                    class="rutin-sekme-btn <?php echo ($aktifSekme === 'iyi') ? 'aktif' : ''; ?>"
                    data-rutin-sekme="iyi"
                    role="tab"
                    aria-selected="<?php echo ($aktifSekme === 'iyi') ? 'true' : 'false'; ?>">
                Alışkanlıklar (<span data-stat="rutin_toplam"><?php echo $toplamRutin; ?></span>)
            </button>
            <button type="button"
                    class="rutin-sekme-btn <?php echo ($aktifSekme === 'birakma') ? 'aktif' : ''; ?>"
                    data-rutin-sekme="birakma"
                    role="tab"
                    aria-selected="<?php echo ($aktifSekme === 'birakma') ? 'true' : 'false'; ?>">
                Bırakma Sayaçları (<span data-stat="birakma_toplam"><?php echo $toplamBirakma; ?></span>)
            </button>
        </div>

        <div id="iyiAliskanlikPanel" <?php echo ($aktifSekme === 'iyi') ? '' : 'hidden'; ?>>
            <!-- TEK İNCE ÜST ÖZET ŞERİDİ -->
            <section class="rutin-kompakt-ust" aria-label="Günlük alışkanlık özeti">
                <div class="rutin-kompakt-satir">
                    <div class="kompakt-ust-sol">
                        <span class="kompakt-mini-sayac">
                            Bugün: <strong><span data-stat="rutin_bugun"><?php echo $bugunTamamlanan; ?></span> / <span data-stat="rutin_toplam"><?php echo $toplamRutin; ?></span></strong> (<span data-stat="rutin_yuzde_metin">%<?php echo $gunlukYuzde; ?></span>)
                        </span>
                    </div>
                    <button type="button" class="buton buton-birincil rutin-ust-ekle-btn" data-rutin-modal-ac data-modal-varsayilan-tur="iyi">
                        + Alışkanlık Ekle
                    </button>
                </div>
                <div class="rutin-ince-cubuk" role="progressbar" aria-valuenow="<?php echo $gunlukYuzde; ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="rutin-ince-dolgu" data-stat-bar="rutin_yuzde" style="width: <?php echo $gunlukYuzde; ?>%;"></div>
                </div>
            </section>

            <!-- GÜNÜN TÜM ALIŞKANLIKLARI TAMAMLANDI İNCE ŞERİDİ -->
            <div class="rutin-tamam-serit" id="rutinTumuBittiKart" <?php echo $hepsiTamamlandi ? '' : 'hidden'; ?>>
                <span><strong>Bugünlük her şey tamam!</strong> Tüm alışkanlık zincirlerini başarıyla korudun.</span>
            </div>

            <!-- HAFİF ZİNCİRLEME SONRAKİ ADIM BİLDİRİMİ -->
            <div class="rutin-zincir-serit" id="rutinZincirBildirim" hidden>
                <span>Sıradaki adım: <strong id="rutinZincirAd"></strong></span>
            </div>

            <!-- YATAY İNCE SATIR ALIŞKANLIK LİSTESİ (VAKİT GRUPLU VEYA DÜZ) -->
            <section class="rutin-satir-liste" id="rutinSatirListe" data-vakit-gruplama="<?php echo $vakitGruplama ? '1' : '0'; ?>">
                <?php if (empty($tumRutinler)): ?>
                    <div class="bos-durum-mini">
                        <div class="bos-durum-mini-metin">
                            <strong>Henüz alışkanlık yok!</strong>
                            <span>Küçük bir günlük hedef ekleyerek ilk serini başlat.</span>
                        </div>
                        <button type="button" class="buton buton-birincil" data-rutin-modal-ac data-modal-varsayilan-tur="iyi">+ Alışkanlık Ekle</button>
                    </div>
                <?php elseif ($vakitGruplama): ?>
                    <?php
                    $gruplar = ['sabah' => [], 'ogle' => [], 'aksam' => [], 'genel' => []];
                    foreach ($tumRutinler as $rutin) {
                        $vKod = (string)($rutin['vakit'] ?? 'genel');
                        if (!isset($gruplar[$vKod])) {
                            $vKod = 'genel';
                        }
                        $gruplar[$vKod][] = $rutin;
                    }
                    ?>
                    <?php foreach ($vakitBasliklari as $vKod => $vEtiket): ?>
                        <div class="rutin-vakit-grup" data-vakit-grup="<?php echo guvenliCikti($vKod); ?>" <?php echo empty($gruplar[$vKod]) ? 'hidden' : ''; ?>>
                            <h2 class="rutin-vakit-baslik"><?php echo guvenliCikti($vEtiket); ?></h2>
                            <div class="rutin-vakit-liste" data-vakit-liste="<?php echo guvenliCikti($vKod); ?>">
                                <?php foreach ($gruplar[$vKod] as $rutin): ?>
                                    <?php echo rutinSatirKartiHtmlOlustur($rutin); ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php foreach ($tumRutinler as $rutin): ?>
                        <?php echo rutinSatirKartiHtmlOlustur($rutin); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <!-- Alt Aksiyonlar -->
            <div class="alt-aksiyon rutin-alt-aksiyonlar">
                <button type="button" class="buton buton-birincil" data-rutin-modal-ac data-modal-varsayilan-tur="iyi">+ Alışkanlık Ekle</button>
                <form method="POST" action="rutinler.php" style="display: inline;"
                      data-onay-mesaj="Tüm rutinlerin bugünkü tamamlama durumu sıfırlanacak. Yeni bir güne geçmek istiyor musun?"
                      data-onay-btn="Sıfırla">
                    <?php echo csrfAlaniHtml(); ?>
                    <input type="hidden" name="gunluk_sifirla" value="1">
                    <button type="submit" class="buton buton-ikincil">
                        Günlük Durumu Sıfırla
                    </button>
                </form>
            </div>
        </div>

        <div id="birakmaSayacPanel" <?php echo ($aktifSekme === 'birakma') ? '' : 'hidden'; ?>>
            <section class="rutin-kompakt-ust" aria-label="Bırakma sayaçları özeti">
                <div class="rutin-kompakt-satir">
                    <div class="kompakt-ust-sol">
                        <span class="kompakt-mini-sayac">
                            Temiz günlerini takip et · Can kaybı yok
                        </span>
                    </div>
                    <button type="button" class="buton buton-birincil rutin-ust-ekle-btn" data-rutin-modal-ac data-modal-varsayilan-tur="birakma">
                        + Sayaç Ekle
                    </button>
                </div>
            </section>

            <section class="rutin-satir-liste" id="birakmaSayacListe">
                <?php if (empty($birakmaSayaclari)): ?>
                    <div class="bos-durum-mini">
                        <div class="bos-durum-mini-metin">
                            <strong>Henüz bırakma sayacı yok!</strong>
                            <span>Uzak durmak istediğin bir alışkanlık ekleyerek temiz gün sayacını başlat.</span>
                        </div>
                        <button type="button" class="buton buton-birincil" data-rutin-modal-ac data-modal-varsayilan-tur="birakma">+ Sayaç Ekle</button>
                    </div>
                <?php else: ?>
                    <?php foreach ($birakmaSayaclari as $bKayit): ?>
                        <?php echo birakmaKartiHtmlOlustur($bKayit); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </div>

    </main>

    <!-- SAYFA İÇİ ALIŞKANLIK / BIRAKMA SAYACI EKLEME MODALI -->
    <div class="qb-modal-arkaplan" id="rutinEkleModal" hidden role="dialog" aria-modal="true" aria-labelledby="rutinEkleModalBaslik">
        <div class="qb-modal-kutu rutin-ekle-modal-kutu">
            <div class="qb-modal-ust">
                <h2 class="qb-modal-baslik" id="rutinEkleModalBaslik">Yeni Alışkanlık Ekle</h2>
                <button type="button" class="qb-modal-kapat" data-modal-kapat aria-label="Kapat">✕</button>
            </div>
            <form method="POST" action="rutinler.php" id="rutinEkleForm" data-ajax="rutin-ekle">
                <?php echo csrfAlaniHtml(); ?>
                <div class="rutin-modal-govde">
                    <div class="rutin-tur-secici" role="radiogroup" aria-label="Alışkanlık türü">
                        <label class="rutin-tur-secenek">
                            <input type="radio" name="kayit_turu" value="iyi" checked>
                            <span>İyi Alışkanlık</span>
                        </label>
                        <label class="rutin-tur-secenek">
                            <input type="radio" name="kayit_turu" value="birakma">
                            <span>Bırakma Sayacı</span>
                        </label>
                    </div>

                    <div class="form-grup">
                        <label for="rutinModalBaslik" class="form-etiket">Alışkanlık Adı <span class="zorunlu">*</span></label>
                        <div class="rutin-ad-ikon-satir">
                            <button type="button"
                                    class="rutin-ikon-tetik"
                                    id="rutinIkonTetikBtn"
                                    aria-haspopup="true"
                                    aria-expanded="false"
                                    title="İkon Seç">
                                <span id="rutinSeciliIkonGosterge">📋</span>
                                <span class="rutin-ikon-tetik-ok" aria-hidden="true">▾</span>
                            </button>
                            <input type="text"
                                   name="baslik"
                                   id="rutinModalBaslik"
                                   class="form-girdi"
                                   placeholder="Ör: Her Gün 20 Sayfa Kitap Oku"
                                   maxlength="100"
                                   autocomplete="off"
                                   required>
                        </div>
                        <div class="rutin-ikon-popover" id="rutinIkonPopover" hidden>
                            <?php foreach ($ikonlar as $i): ?>
                                <label class="ikon-secim-item">
                                    <input type="radio" name="ikon" value="<?php echo $i; ?>" <?php echo ($i === '📋') ? 'checked' : ''; ?>>
                                    <span class="ikon-secim-gosterge"><?php echo $i; ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div id="rutinIyiAlanlar">
                        <div class="form-satir rutin-form-iki-sutun">
                            <div class="form-grup">
                                <label for="rutinModalSiklik" class="form-etiket">Sıklık</label>
                                <select name="siklik" id="rutinModalSiklik" class="form-girdi">
                                    <?php foreach ($siklikEtiketleri as $sKod => $sAd): ?>
                                        <option value="<?php echo guvenliCikti($sKod); ?>"><?php echo guvenliCikti($sAd); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-grup">
                                <label for="rutinModalKategori" class="form-etiket">Alan (Yetenek)</label>
                                <select name="kategori" id="rutinModalKategori" class="form-girdi">
                                    <?php foreach ($kategoriler as $kat): ?>
                                        <option value="<?php echo guvenliCikti($kat); ?>" <?php echo ($kat === 'Genel') ? 'selected' : ''; ?>>
                                            <?php echo guvenliCikti($kat); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <details class="rutin-gelismis-detay" id="rutinGelismisDetay">
                            <summary class="rutin-gelismis-baslik">Daha Fazla Seçenek (Vakit, Zincir, Hedef)</summary>
                            <div class="rutin-gelismis-icerik">
                                <div class="form-satir rutin-form-iki-sutun">
                                    <div class="form-grup">
                                        <label for="rutinModalVakit" class="form-etiket">Vakit</label>
                                        <select name="vakit" id="rutinModalVakit" class="form-girdi">
                                            <option value="genel">Genel</option>
                                            <option value="sabah">Sabah</option>
                                            <option value="ogle">Öğle</option>
                                            <option value="aksam">Akşam</option>
                                        </select>
                                    </div>
                                    <div class="form-grup">
                                        <label for="rutinModalHedefGun" class="form-etiket">Hedef Gün</label>
                                        <input type="number"
                                               name="hedef_gun"
                                               id="rutinModalHedefGun"
                                               class="form-girdi"
                                               min="1"
                                               max="365"
                                               value="30"
                                               placeholder="30">
                                    </div>
                                </div>

                                <div class="form-grup">
                                    <label for="rutinModalSonraki" class="form-etiket">Sonraki Adım</label>
                                    <select name="sonraki_rutin_id" id="rutinModalSonraki" class="form-girdi">
                                        <option value="">— Yok —</option>
                                        <?php foreach ($tumRutinler as $rSec): ?>
                                            <option value="<?php echo guvenliCikti($rSec['id'] ?? ''); ?>">
                                                <?php echo guvenliCikti(($rSec['ikon'] ?? '📋') . ' ' . ($rSec['baslik'] ?? '')); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </details>
                    </div>

                    <div class="kanit-uyari" id="rutinModalUyari" hidden></div>
                </div>

                <div class="form-aksiyon rutin-modal-alt">
                    <button type="submit" name="rutin_ekle_form" id="rutinModalSubmitBtn" class="buton buton-birincil">Alışkanlığı Ekle</button>
                    <button type="button" class="buton buton-ikincil" data-modal-kapat>İptal</button>
                </div>
            </form>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

</body>
</html>
