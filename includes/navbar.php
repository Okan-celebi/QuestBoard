<?php
// ============================================================
// includes/navbar.php — Duolingo Tarzı Üst Navigasyon Çubuğu
// ============================================================

$aktifSayfa = basename($_SERVER['PHP_SELF']);
$toplamXP = $_SESSION['toplam_xp'] ?? 0;
$sevBilgi = seviyeHesapla($toplamXP);
$ligBilgi = duolingoLigBelirle($toplamXP);
$canlar = $_SESSION['canlar'] ?? 5;
$kalkan = $_SESSION['dondurma_hakki'] ?? 2;

// En yüksek streak'i hesapla
$enYuksekSeri = 0;
if (isset($_SESSION['rutinler']) && is_array($_SESSION['rutinler'])) {
    foreach ($_SESSION['rutinler'] as $r) {
        if (($r['streak'] ?? 0) > $enYuksekSeri) {
            $enYuksekSeri = $r['streak'];
        }
    }
}
?>
<nav class="navbar">
    <div class="navbar-marka">
        <span class="navbar-logo" role="img" aria-label="GLYPH" title="GLYPH">🧭</span>
        <a href="index.php" class="navbar-baslik">QuestBoard</a>
    </div>

    <!-- Duolingo Menü Linkleri -->
    <div class="navbar-linkler">
        <a href="index.php" class="nav-link <?php echo ($aktifSayfa === 'index.php') ? 'aktif' : ''; ?>">
            🏠 Ana Sayfa
        </a>
        <a href="liste.php" class="nav-link <?php echo ($aktifSayfa === 'liste.php') ? 'aktif' : ''; ?>">
            📋 Görevler
        </a>
        <a href="rutinler.php" class="nav-link <?php echo ($aktifSayfa === 'rutinler.php') ? 'aktif' : ''; ?>">
            🔁 Alışkanlıklar
        </a>
        <a href="istatistik.php" class="nav-link <?php echo ($aktifSayfa === 'istatistik.php') ? 'aktif' : ''; ?>">
            🏆 Lig & Başarım
        </a>
    </div>

    <!-- Duolingo İstatistik Barları (Ateş, Elmas, Kalp, Seviye) -->
    <div class="navbar-xp">
        <!-- Streak / Seri Ateşi -->
        <a href="rutinler.php" class="duo-stat-item duo-streak" title="Günlük Alışkanlık Serin">
            <span class="duo-stat-ikon">🔥</span>
            <span class="duo-stat-sayi"><?php echo $enYuksekSeri; ?></span>
        </a>

        <!-- XP / Elmas -->
        <div class="duo-stat-item duo-gems" title="Kazanılan Toplam Deneyim (XP)">
            <span class="duo-stat-ikon">💎</span>
            <span class="duo-stat-sayi"><?php echo $toplamXP; ?></span>
        </div>

        <!-- Canlar / Hearts -->
        <div class="duo-stat-item duo-hearts" title="Canların (Tükenmeden tamamla!)">
            <span class="duo-stat-ikon">❤️</span>
            <span class="duo-stat-sayi"><?php echo $canlar; ?></span>
        </div>

        <!-- Seviye & Lig Rozeti -->
        <a href="istatistik.php" class="duo-stat-item duo-league" title="<?php echo $ligBilgi['ad']; ?>">
            <span class="duo-stat-ikon"><?php echo $ligBilgi['ikon']; ?></span>
            <span class="duo-stat-sayi">Lv.<?php echo $sevBilgi['seviye']; ?></span>
        </a>

        <!-- Açık / Koyu Tema Butonu -->
        <button type="button" class="tema-toggle-btn" id="temaToggleBtn" title="Tema Değiştir">
            <span id="temaIkon">🌙</span>
        </button>
    </div>
</nav>

<script>
// Duolingo Ses Efekti (Web Audio API - Dış dosya gerektirmez!)
function calDuoSesi(tur) {
    try {
        var ctx = new (window.AudioContext || window.webkitAudioContext)();
        var osc = ctx.createOscillator();
        var gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        
        var simdi = ctx.currentTime;
        if (tur === 'basari') {
            // Duolingo Doğru Cevap / Başarı Şelalesi (C5 -> E5 -> G5)
            osc.frequency.setValueAtTime(523.25, simdi); // C5
            osc.frequency.setValueAtTime(659.25, simdi + 0.08); // E5
            osc.frequency.setValueAtTime(783.99, simdi + 0.16); // G5
            gain.gain.setValueAtTime(0.25, simdi);
            gain.gain.exponentialRampToValueAtTime(0.001, simdi + 0.35);
            osc.start(simdi);
            osc.stop(simdi + 0.35);
        } else if (tur === 'levelup') {
            // Seviye Atlama Fanfarı
            osc.frequency.setValueAtTime(587.33, simdi); // D5
            osc.frequency.setValueAtTime(783.99, simdi + 0.12); // G5
            osc.frequency.setValueAtTime(880.00, simdi + 0.24); // A5
            osc.frequency.setValueAtTime(1046.50, simdi + 0.36); // C6
            gain.gain.setValueAtTime(0.3, simdi);
            gain.gain.exponentialRampToValueAtTime(0.001, simdi + 0.6);
            osc.start(simdi);
            osc.stop(simdi + 0.6);
        }
    } catch(e) {}
}

// Tema Yönetimi
(function() {
    var btn = document.getElementById('temaToggleBtn');
    var ikon = document.getElementById('temaIkon');

    function temaUygula(tema) {
        if (tema === 'koyu') {
            document.body.classList.remove('tema-acik');
            document.body.classList.add('tema-koyu');
            if (ikon) ikon.textContent = '☀️';
        } else {
            document.body.classList.remove('tema-koyu');
            document.body.classList.add('tema-acik');
            if (ikon) ikon.textContent = '🌙';
        }
    }

    var kayitliTema = localStorage.getItem('qb_tema') || 'acik';
    temaUygula(kayitliTema);

    if (btn) {
        btn.addEventListener('click', function() {
            var suanki = document.body.classList.contains('tema-koyu') ? 'koyu' : 'acik';
            var yeni = (suanki === 'koyu') ? 'acik' : 'koyu';
            localStorage.setItem('qb_tema', yeni);
            temaUygula(yeni);
        });
    }
})();
</script>
