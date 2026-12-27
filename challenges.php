<?php
// ============================================================
// challenges.php — 🎯 Dönen Günlük Challenge'lar & 3/3 Büyük Sandık
// ============================================================
session_start();
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();

$gelistirici = (defined('GELISTIRICI_MODU') && GELISTIRICI_MODU === true);

// Klasik POST Fallback (PRG)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
        $_SESSION['mesaj'] = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
        $_SESSION['mesaj_tur'] = 'hata';
        header('Location: challenges.php');
        exit;
    }

    if (isset($_POST['havuz_yenile']) && $gelistirici) {
        gunlukChallengeHavuzuYenile();
        $_SESSION['mesaj'] = 'Günlük challenge havuzu test için yenilendi!';
        $_SESSION['mesaj_tur'] = 'bilgi';
        header('Location: challenges.php');
        exit;
    }

    if (isset($_POST['bonus_al'])) {
        $bonusDurum = gunlukChallengeBonusDurumuGetir();
        if (!empty($bonusDurum['alindi'])) {
            $_SESSION['mesaj'] = 'Günlük Büyük Sandık bugün zaten açıldı.';
            $_SESSION['mesaj_tur'] = 'bilgi';
        } elseif (empty($bonusDurum['tamamlandi'])) {
            $_SESSION['mesaj'] = 'Büyük sandığı açmak için bugünün 3 challenge hedefini de tamamlamalısın.';
            $_SESSION['mesaj_tur'] = 'hata';
        } else {
            $odul = (int)$bonusDurum['odul_elmas'];
            $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + $odul;
            $_SESSION['challenge_bonus_alindi'] = true;
            $_SESSION['mesaj'] = 'Günlük Büyük Sandık açıldı! +' . $odul . ' 💎 kazandın!';
            $_SESSION['mesaj_tur'] = 'basari';
        }
        header('Location: challenges.php');
        exit;
    }

    if (isset($_POST['odul_al'])) {
        $chId = trim($_POST['challenge_id'] ?? '');
        $challengesListe = gunlukChallengeDurumuGetir();
        $bulundu = null;

        foreach ($challengesListe as $ch) {
            if ($ch['id'] === $chId) {
                $bulundu = $ch;
                break;
            }
        }

        if (!$bulundu) {
            $_SESSION['mesaj'] = 'Challenge bulunamadı.';
            $_SESSION['mesaj_tur'] = 'hata';
        } elseif (!empty($bulundu['alindi'])) {
            $_SESSION['mesaj'] = 'Bu challenge ödülü bugün zaten alındı.';
            $_SESSION['mesaj_tur'] = 'bilgi';
        } elseif (empty($bulundu['tamamlandi'])) {
            $_SESSION['mesaj'] = 'Ödül sandığını açmak için hedefi tamamlamalısın.';
            $_SESSION['mesaj_tur'] = 'hata';
        } else {
            $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + (int)$bulundu['odul_elmas'];
            $_SESSION['challenge_alindi'][$chId] = true;
            $_SESSION['mesaj'] = '"' . $bulundu['baslik'] . '" sandığı açıldı! +' . (int)$bulundu['odul_elmas'] . ' 💎 kazandın!';
            $_SESSION['mesaj_tur'] = 'basari';
        }

        header('Location: challenges.php');
        exit;
    }
}

$challenges = gunlukChallengeDurumuGetir();
$bonus = gunlukChallengeBonusDurumuGetir($challenges);
$gunSonuTs = sonrakiGunSifirlamaZamani();
$kalanSaniye = max(0, $gunSonuTs - time());
$kalanSaat = intdiv($kalanSaniye, 3600);
$kalanDakika = intdiv($kalanSaniye % 3600, 60);

$bonusSinif = !empty($bonus['alindi']) ? 'challenge-alindi' : (!empty($bonus['alinabilir']) ? 'challenge-hazir' : '');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Challenge — QuestBoard</title>
    <link rel="stylesheet" href="<?php echo guvenliCikti(varlikUrl('assets/style.css')); ?>">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <?php echo mesajGoster(); ?>

    <main class="icerik-container">
        <div class="challenge-ust-bar" style="justify-content: flex-end;">
            <div class="challenge-ust-sag">
                <div class="liderlik-sayac" id="challengeSayac" data-bitis="<?php echo (int)$gunSonuTs; ?>">
                    Yenilenmeye Kalan: <?php echo str_pad((string)$kalanSaat, 2, '0', STR_PAD_LEFT); ?>s <?php echo str_pad((string)$kalanDakika, 2, '0', STR_PAD_LEFT); ?>d
                </div>
                <?php if ($gelistirici): ?>
                    <form method="POST" action="challenges.php" style="display:inline;">
                        <?php echo csrfAlaniHtml(); ?>
                        <button type="submit" name="havuz_yenile" class="lig-kucuk-test-btn" title="Günün 3 hedefini yeni kombinasyonla yenile">
                            Havuzu Yenile (Test)
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- 3/3 GÜNLÜK BÜYÜK SANDIK -->
        <section class="challenge-bonus-kart qb-bilgi-kart <?php echo $bonusSinif; ?>" data-challenge-bonus-kart>
            <button type="button" class="qb-bilgi-btn" data-qb-bilgi-btn aria-label="Günlük challenge kuralları" aria-expanded="false" title="Kurallar">?</button>
            <div class="qb-bilgi-kaynak" hidden>
                <div class="qb-bilgi-popover-baslik">Günlük Challenge Kuralları</div>
                <ul>
                    <li>Her gün 3 farklı gruptan hedefler seçilir ve gece sıfırlanır.</li>
                    <li>3/3 hedefi tamamladığında Günlük Büyük Sandık açılır.</li>
                </ul>
            </div>
            <div class="challenge-ikon-kutu challenge-bonus-ikon" data-bonus-ikon hidden>
                <?php echo !empty($bonus['alindi']) ? '✓' : '💎'; ?>
            </div>
            <div class="challenge-govde">
                <div class="challenge-baslik-satir">
                    <h2 class="challenge-baslik">Günlük Büyük Sandık</h2>
                    <span class="badge badge-orta">+<?php echo (int)$bonus['odul_elmas']; ?> 💎</span>
                </div>
                <div class="challenge-ilerleme-satir">
                    <div class="xp-ilerleme-cubuk" style="height: 14px; flex: 1;">
                        <div class="xp-ilerleme-dolgu" data-bonus-bar style="width: <?php echo (int)round(($bonus['tamamlanan'] / max(1, $bonus['toplam'])) * 100); ?>%; font-size: 0;"></div>
                    </div>
                    <span class="challenge-ilerleme-metin" data-bonus-metin>
                        <?php echo (int)$bonus['tamamlanan']; ?> / <?php echo (int)$bonus['toplam']; ?> Görev
                    </span>
                </div>
            </div>
            <div class="challenge-aksiyon" data-bonus-aksiyon>
                <?php if (!empty($bonus['alindi'])): ?>
                    <div class="rutin-tamamlandi-etiket">✓ Alındı</div>
                <?php elseif (!empty($bonus['alinabilir'])): ?>
                    <form method="POST" action="challenges.php" data-ajax="challenge-bonus-al">
                        <?php echo csrfAlaniHtml(); ?>
                        <button type="submit" name="bonus_al" class="buton buton-tamamla">
                            Sandığı Aç (+<?php echo (int)$bonus['odul_elmas']; ?> 💎)
                        </button>
                    </form>
                <?php else: ?>
                    <button type="button" class="buton buton-ikincil" disabled>
                        <?php echo (int)$bonus['tamamlanan']; ?> / <?php echo (int)$bonus['toplam']; ?>
                    </button>
                <?php endif; ?>
            </div>
        </section>

        <!-- GÜNÜN 3 CHALLENGE HEDEFİ -->
        <section class="challenge-liste">
            <?php foreach ($challenges as $ch):
                $durumSinifi = '';
                if (!empty($ch['alindi'])) {
                    $durumSinifi = 'challenge-alindi';
                } elseif (!empty($ch['alinabilir'])) {
                    $durumSinifi = 'challenge-hazir';
                }
                $kutuIkon = !empty($ch['alindi']) ? '✓' : '💎';
            ?>
                <div class="challenge-kart <?php echo $durumSinifi; ?>" data-challenge-kart="<?php echo guvenliCikti($ch['id']); ?>">
                    <div class="challenge-ikon-kutu" data-ch-ikon="<?php echo guvenliCikti($ch['ikon']); ?>" hidden>
                        <?php echo $kutuIkon; ?>
                    </div>

                    <div class="challenge-govde">
                        <div class="challenge-baslik-satir">
                            <h2 class="challenge-baslik"><?php echo guvenliCikti($ch['baslik']); ?></h2>
                            <span class="badge badge-kategori">+<?php echo (int)$ch['odul_elmas']; ?> 💎</span>
                        </div>
                        <p class="challenge-aciklama"><?php echo guvenliCikti($ch['aciklama']); ?></p>

                        <div class="challenge-ilerleme-satir">
                            <div class="xp-ilerleme-cubuk" style="height: 16px; flex: 1;">
                                <div class="xp-ilerleme-dolgu gunluk-dolgu" data-ch-bar style="width: <?php echo (int)$ch['yuzde']; ?>%; font-size: 0;"></div>
                            </div>
                            <span class="challenge-ilerleme-metin" data-ch-ilerleme-metin>
                                <?php echo (int)min($ch['mevcut'], $ch['hedef']); ?> / <?php echo (int)$ch['hedef']; ?>
                            </span>
                        </div>
                    </div>

                    <div class="challenge-aksiyon" data-ch-aksiyon>
                        <?php if (!empty($ch['alindi'])): ?>
                            <div class="rutin-tamamlandi-etiket">✓ Alındı</div>
                        <?php elseif (!empty($ch['alinabilir'])): ?>
                            <form method="POST" action="challenges.php" data-ajax="challenge-al">
                                <?php echo csrfAlaniHtml(); ?>
                                <input type="hidden" name="challenge_id" value="<?php echo guvenliCikti($ch['id']); ?>">
                                <button type="submit" name="odul_al" class="buton buton-tamamla">
                                    Sandığı Aç (+<?php echo (int)$ch['odul_elmas']; ?> 💎)
                                </button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="buton buton-ikincil" disabled>
                                <?php echo (int)min($ch['mevcut'], $ch['hedef']); ?> / <?php echo (int)$ch['hedef']; ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
    (function() {
        var sayac = document.getElementById('challengeSayac');
        if (!sayac) return;
        var bitisTs = parseInt(sayac.getAttribute('data-bitis'), 10);
        if (isNaN(bitisTs)) return;

        function guncelle() {
            var simdi = Math.floor(Date.now() / 1000);
            var kalan = bitisTs - simdi;
            if (kalan <= 0) {
                sayac.textContent = 'Yenileniyor...';
                setTimeout(function() { window.location.reload(); }, 800);
                return;
            }
            var saat = String(Math.floor(kalan / 3600)).padStart(2, '0');
            var dk = String(Math.floor((kalan % 3600) / 60)).padStart(2, '0');
            sayac.textContent = 'Yenilenmeye Kalan: ' + saat + 's ' + dk + 'd';
        }

        guncelle();
        setInterval(guncelle, 1000);
    })();
    </script>

</body>
</html>
