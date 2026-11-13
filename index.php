<?php
// ============================================================
// index.php — Karşılama Ekranı ve Mod Seçimi
// ============================================================
session_start();
require_once 'functions.php';
varsayilanVerileriYukle();

// Mod seçimi POST ile gelirse kaydet
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mod'])) {
    $secilen = $_POST['mod'];
    // İzin verilen mod değerleri kontrolü
    $izinliModlar = ['todo', 'rutin', 'hibrit'];
    if (in_array($secilen, $izinliModlar)) {
        $_SESSION['mod'] = $secilen;
        // Seçilen moda göre yönlendir
        if ($secilen === 'todo') {
            header('Location: liste.php');
        } elseif ($secilen === 'rutin') {
            header('Location: rutinler.php');
        } else {
            header('Location: liste.php');
        }
        exit;
    }
}

// Seviye bilgisi
$seviyeBilgi = seviyeHesapla($_SESSION['toplam_xp']);
$istatistik = ozetIstatistikHesapla($_SESSION['gorevler']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuestBoard — Görev ve Rutin Takip Sistemi</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="sayfa-anasayfa">

    <!-- Navigasyon -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Flash Mesaj -->
    <?php echo mesajGoster(); ?>

    <main class="anasayfa-container">

        <!-- Hero / Karşılama Bölümü -->
        <section class="hero">
            <div class="hero-icerik">
                <h1 class="hero-baslik">
                    <span class="hero-emoji">🎯</span>
                    QuestBoard
                </h1>
                <p class="hero-aciklama">
                    Görevlerini tamamla, rutinlerini takip et, XP kazan ve seviye atla!<br>
                    Hayatını bir oyuna dönüştür.
                </p>

                <!-- Mini İstatistik Kartları -->
                <div class="hero-istatistik">
                    <div class="mini-kart">
                        <span class="mini-kart-ikon">📋</span>
                        <span class="mini-kart-deger"><?php echo $istatistik['toplam']; ?></span>
                        <span class="mini-kart-etiket">Toplam Görev</span>
                    </div>
                    <div class="mini-kart">
                        <span class="mini-kart-ikon">✅</span>
                        <span class="mini-kart-deger"><?php echo $istatistik['tamamlanan']; ?></span>
                        <span class="mini-kart-etiket">Tamamlanan</span>
                    </div>
                    <div class="mini-kart">
                        <span class="mini-kart-ikon">⚔️</span>
                        <span class="mini-kart-deger">Lv.<?php echo $seviyeBilgi['seviye']; ?></span>
                        <span class="mini-kart-etiket">Seviye</span>
                    </div>
                    <div class="mini-kart">
                        <span class="mini-kart-ikon">✨</span>
                        <span class="mini-kart-deger"><?php echo $_SESSION['toplam_xp']; ?></span>
                        <span class="mini-kart-etiket">Toplam XP</span>
                    </div>
                </div>

                <!-- XP İlerleme Çubuğu -->
                <div class="xp-ilerleme-container">
                    <div class="xp-ilerleme-etiket">
                        Seviye <?php echo $seviyeBilgi['seviye']; ?> → <?php echo $seviyeBilgi['seviye'] + 1; ?>
                        (<?php echo $seviyeBilgi['mevcutXP']; ?> / <?php echo $seviyeBilgi['gerekliXP']; ?> XP)
                    </div>
                    <div class="xp-ilerleme-cubuk">
                        <div class="xp-ilerleme-dolgu" style="width: <?php echo $seviyeBilgi['yuzde']; ?>%;">
                            %<?php echo $seviyeBilgi['yuzde']; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Mod Seçimi -->
        <section class="mod-secim">
            <h2 class="bolum-baslik">🚀 Nasıl Başlamak İstersin?</h2>
            <div class="mod-kartlar">

                <!-- To-Do Modu -->
                <form method="POST" action="index.php" class="mod-kart-form">
                    <input type="hidden" name="mod" value="todo">
                    <button type="submit" class="mod-kart">
                        <div class="mod-kart-ikon">📝</div>
                        <h3 class="mod-kart-baslik">To-Do List</h3>
                        <p class="mod-kart-aciklama">
                            Görevlerini planla, organize et ve tamamladıkça XP kazan.
                            Öncelik ve zorluk derecesine göre filtrele.
                        </p>
                        <span class="mod-kart-buton">Görevlere Git →</span>
                    </button>
                </form>

                <!-- Rutin Modu -->
                <form method="POST" action="index.php" class="mod-kart-form">
                    <input type="hidden" name="mod" value="rutin">
                    <button type="submit" class="mod-kart">
                        <div class="mod-kart-ikon">🔁</div>
                        <h3 class="mod-kart-baslik">Rutin Takibi</h3>
                        <p class="mod-kart-aciklama">
                            Günlük alışkanlıklarını takip et, streak oluştur
                            ve serilerini koru.
                        </p>
                        <span class="mod-kart-buton">Rutinlere Git →</span>
                    </button>
                </form>

                <!-- Hibrit Mod -->
                <form method="POST" action="index.php" class="mod-kart-form">
                    <input type="hidden" name="mod" value="hibrit">
                    <button type="submit" class="mod-kart mod-kart-onerilen">
                        <div class="mod-kart-etiket-onerilen">⭐ Önerilen</div>
                        <div class="mod-kart-ikon">⚡</div>
                        <h3 class="mod-kart-baslik">Hibrit Mod</h3>
                        <p class="mod-kart-aciklama">
                            Görevler ve rutinleri bir arada yönet.
                            Tam oyunlaştırılmış deneyim için ikisini birlikte kullan.
                        </p>
                        <span class="mod-kart-buton">Başla →</span>
                    </button>
                </form>

            </div>
        </section>

        <!-- Kazanılan Rozetler -->
        <?php if (!empty($_SESSION['rozetler'])): ?>
        <section class="rozet-galeri">
            <h2 class="bolum-baslik">🏆 Kazanılan Rozetler</h2>
            <div class="rozet-listesi">
                <?php
                $rozetIsimleri = [
                    'ilk_adim'    => ['🌟', 'İlk Adım'],
                    'bes_gorev'   => ['📋', 'Beşli'],
                    'on_gorev'    => ['📚', 'Düzenli'],
                    'elli_gorev'  => ['🏅', 'Usta'],
                    'savasci'     => ['💪', 'Savaşçı'],
                    'zor_basla'   => ['🎖️', 'Cesur'],
                    'ates_serisi' => ['🔥', 'Ateş Serisi'],
                    'seviye5'     => ['⚔️', 'Deneyimli'],
                    'efsane'      => ['🏆', 'Efsane'],
                ];
                foreach ($_SESSION['rozetler'] as $rozet):
                    $bilgi = $rozetIsimleri[$rozet] ?? ['🎖️', $rozet];
                ?>
                    <div class="rozet-item rozet-kazanildi">
                        <span class="rozet-ikon"><?php echo $bilgi[0]; ?></span>
                        <span class="rozet-isim"><?php echo guvenliCikti($bilgi[1]); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Hızlı Erişim -->
        <section class="hizli-erisim">
            <h2 class="bolum-baslik">⚡ Hızlı Erişim</h2>
            <div class="hizli-linkler">
                <a href="ekle.php" class="hizli-link">➕ Yeni Görev Ekle</a>
                <a href="liste.php?filtre=bekleyen" class="hizli-link">⏳ Bekleyen Görevler</a>
                <a href="liste.php?filtre=tamamlanan" class="hizli-link">✅ Tamamlananlar</a>
                <a href="rutinler.php" class="hizli-link">🔁 Günlük Rutinler</a>
                <a href="istatistik.php" class="hizli-link">📊 Ayrıntılı İstatistikler</a>
            </div>
        </section>

    </main>

    <!-- Ortak Footer -->
    <?php include 'includes/footer.php'; ?>

</body>
</html>
