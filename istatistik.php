<?php
// ============================================================
// istatistik.php — 🏆 Lig (Kompakt Üst Şerit + Minimal Sıralama)
// ============================================================
session_start();
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();

// Test Simülasyonu: Haftayı Bitir (PRG)
if (defined('GELISTIRICI_MODU') && GELISTIRICI_MODU && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['haftayi_bitir'])) {
    if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
        $_SESSION['mesaj'] = 'Güvenlik doğrulaması başarısız oldu.';
        $_SESSION['mesaj_tur'] = 'hata';
    } else {
        ligHaftaKontrolEt(true);
    }
    header('Location: istatistik.php');
    exit;
}

$mevcutLigNo    = (int)($_SESSION['mevcut_lig'] ?? 1);
$ligBitisTarihi = (int)($_SESSION['lig_bitis_tarihi'] ?? (time() + 604800));
$ligSiralama    = ligSiralamasiGetir();

$tumLigler = [];
for ($n = 1; $n <= 5; $n++) {
    $tumLigler[$n] = ligBilgisiGetir($n);
}

$kalanSaniye = max(0, $ligBitisTarihi - time());
$kalanGun    = intdiv($kalanSaniye, 86400);
$kalanSaat   = intdiv($kalanSaniye % 86400, 3600);
$kalanDakika = intdiv($kalanSaniye % 3600, 60);
$kalanKisaMetin = ($kalanGun > 0)
    ? ($kalanGun . 'g ' . $kalanSaat . 's')
    : ($kalanSaat . 's ' . $kalanDakika . 'd');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lig — QuestBoard</title>
    <link rel="stylesheet" href="<?php echo guvenliCikti(varlikUrl('assets/style.css')); ?>">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">

        <!-- KOMPAKT ÜST LİG ŞERİDİ (SADECE İKONLAR + KALAN SÜRE) -->
        <section class="lig-kompakt-serit qb-bilgi-kart" aria-label="Lig kademeleri">
            <button type="button" class="qb-bilgi-btn" data-qb-bilgi-btn aria-label="Haftalık lig kuralları" aria-expanded="false" title="Kurallar">?</button>
            <div class="qb-bilgi-kaynak" hidden>
                <div class="qb-bilgi-popover-baslik">Haftalık Lig Kuralları</div>
                <ul>
                    <li>İlk 3 sıra hafta sonunda bir üst lige yükselir.</li>
                    <li>Son 3 sıra (8–10) bir alt lige düşer.</li>
                    <li>Hafta bitiminde lig sıralaması ve haftalık puan sıfırlanır.</li>
                </ul>
            </div>
            <div class="lig-ikonlar-grup">
                <?php foreach ($tumLigler as $seviyeNo => $ligItem):
                    $aktifMi = ($seviyeNo === $mevcutLigNo);
                ?>
                    <span class="lig-arma <?php echo $aktifMi ? 'aktif' : 'pasif'; ?>"
                          title="<?php echo guvenliCikti($ligItem['ad']); ?>"
                          aria-label="<?php echo guvenliCikti($ligItem['ad']); ?>">
                        <?php echo $ligItem['ikon']; ?>
                    </span>
                <?php endforeach; ?>
            </div>

            <div class="lig-sayac-grup">
                <span class="lig-kisa-sayac" id="ligGeriSayim" data-bitis="<?php echo $ligBitisTarihi; ?>" title="Haftalık lig bitişine kalan süre">
                    <?php echo guvenliCikti($kalanKisaMetin); ?>
                </span>
                <?php if (defined('GELISTIRICI_MODU') && GELISTIRICI_MODU): ?>
                    <form method="POST" action="istatistik.php" class="liderlik-test-form">
                        <?php echo csrfAlaniHtml(); ?>
                        <button type="submit" name="haftayi_bitir" value="1" class="lig-kucuk-test-btn" title="Haftayı bitir ve lig değerlendirmesini test et">
                            Haftayı Bitir
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </section>

        <!-- MİNİMAL HAFTALIK SIRALAMA TABLOSU -->
        <section class="liderlik-kart liderlik-minimal" aria-label="Haftalık lig sıralaması">
            <div class="liderlik-liste">
                <?php foreach ($ligSiralama as $satir):
                    $sira = (int)$satir['sira'];
                    $satirSinif = 'liderlik-satir liderlik-satir-minimal';
                    if ($satir['bolge'] === 'yukselme') {
                        $satirSinif .= ' liderlik-satir-terfi';
                    } elseif ($satir['bolge'] === 'dusme') {
                        $satirSinif .= ' liderlik-satir-dusme';
                    }
                    if (!empty($satir['kullanici_mi'])) {
                        $satirSinif .= ' liderlik-satir-kullanici';
                    }
                ?>
                    <?php if ($sira === 8): ?>
                        <div class="liderlik-ayirici liderlik-ayirici-dusme">
                            <span>▼ DÜŞME HATTI ▼</span>
                        </div>
                    <?php endif; ?>

                    <div class="<?php echo guvenliCikti($satirSinif); ?>">
                        <div class="liderlik-sol">
                            <div class="liderlik-sira <?php echo ($sira >= 8) ? 'sira-kirmizi' : ''; ?>">
                                <?php if ($sira === 1): ?>
                                    🥇
                                <?php elseif ($sira === 2): ?>
                                    🥈
                                <?php elseif ($sira === 3): ?>
                                    🥉
                                <?php else: ?>
                                    <?php echo $sira; ?>
                                <?php endif; ?>
                            </div>
                            <div class="liderlik-avatar" style="background-color: <?php echo guvenliCikti($satir['renk']); ?>;">
                                <?php echo guvenliCikti($satir['bas_harf']); ?>
                            </div>
                            <span class="liderlik-isim">
                                <?php echo guvenliCikti($satir['isim']); ?><?php if (!empty($satir['usta'])): ?> <span title="Usta Unvanı">👑</span><?php endif; ?>
                            </span>
                        </div>

                        <span class="liderlik-puan"><?php echo (int)$satir['puan']; ?> Puan</span>
                    </div>

                    <?php if ($sira === 3): ?>
                        <div class="liderlik-ayirici liderlik-ayirici-yukselme">
                            <span>▲ YÜKSELME HATTI ▲</span>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>

    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
    (function() {
        var sayacEl = document.getElementById('ligGeriSayim');
        if (!sayacEl) return;

        var bitisTs = parseInt(sayacEl.getAttribute('data-bitis'), 10);
        if (isNaN(bitisTs)) return;

        function guncelleSayac() {
            var simdi = Math.floor(Date.now() / 1000);
            var kalan = bitisTs - simdi;

            if (kalan <= 0) {
                sayacEl.textContent = '0d';
                setTimeout(function() { window.location.reload(); }, 800);
                return;
            }

            var gun = Math.floor(kalan / 86400);
            var saat = Math.floor((kalan % 86400) / 3600);
            var dk = Math.floor((kalan % 3600) / 60);

            if (gun > 0) {
                sayacEl.textContent = gun + 'g ' + saat + 's';
            } else {
                sayacEl.textContent = saat + 's ' + dk + 'd';
            }
        }

        guncelleSayac();
        setInterval(guncelleSayac, 15000);
    })();
    </script>

</body>
</html>
