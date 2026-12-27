<?php
// ============================================================
// includes/navbar.php — Duolingo Tarzı 3 Sütunlu Uygulama Kabuğu (Sol Menü + Mobil Barlar)
// Bu dosya <div class="app-shell"> ve <div class="app-orta"> etiketlerini açar;
// includes/footer.php bu etiketleri kapatır.
// ============================================================

$nbAktifSayfa = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$nbCanlar     = (int)($_SESSION['canlar'] ?? 5);
$nbElmas      = (int)($_SESSION['elmas'] ?? 0);
$nbUsta       = !empty($_SESSION['usta_unvani']);

// En yüksek aktif seri
$nbSeri = 0;
if (isset($_SESSION['rutinler']) && is_array($_SESSION['rutinler'])) {
    foreach ($_SESSION['rutinler'] as $nbRutin) {
        $nbSeri = max($nbSeri, (int)($nbRutin['streak'] ?? 0));
    }
}

$nbAlanlar        = calismaAlanlariGetir();
$nbAktifAlan      = aktifCalismaAlaniBelirle($nbAktifSayfa);
$nbAlanBilgi      = $nbAlanlar[$nbAktifAlan];
$nbAlanSayfalari  = ['liste.php', 'ekle.php', 'duzenle.php', 'rutinler.php', 'pomodoro.php'];
$nbAlanMenuAktif  = in_array($nbAktifSayfa, $nbAlanSayfalari, true);
$nbDahaAktif      = in_array($nbAktifSayfa, ['profil.php', 'magaza.php', 'ayarlar.php'], true);
$nbHazirChallenge = function_exists('hazirChallengeSayisiGetir') ? hazirChallengeSayisiGetir() : 0;
$nbAdSoyad        = trim((string)($_SESSION['ad_soyad'] ?? $_SESSION['kullanici_adi'] ?? 'Kullanıcı'));
$nbKullaniciAdi   = trim((string)($_SESSION['kullanici_adi'] ?? ''));

$nbMenu = [
    ['index.php',            '🏠',                   'Ana Sayfa',            ($nbAktifSayfa === 'index.php')],
    [$nbAlanBilgi['sayfa'],  $nbAlanBilgi['ikon'],   $nbAlanBilgi['ad'],     $nbAlanMenuAktif],
    ['istatistik.php',       '🏆',                   'Lig',                  ($nbAktifSayfa === 'istatistik.php')],
    ['challenges.php',       '🎯',                   'Challenge',            ($nbAktifSayfa === 'challenges.php')],
];
?>
<!-- MOBİL ÜST İSTATİSTİK BARI (< 1024px) -->
<header class="mobil-ust-bar">
    <a href="index.php" class="mobil-marka">
        <span class="navbar-logo" role="img" aria-label="QuestBoard">🧭</span>
        <span class="marka-yazi">QuestBoard</span>
        <span class="marka-tac" data-usta-tac <?php echo $nbUsta ? '' : 'hidden'; ?> title="Usta Unvanı">👑</span>
    </a>
    <div class="mobil-istatistikler">
        <div class="alan-degistirici-wrap alan-degistirici-mobil" data-alan-wrap>
            <button type="button" class="istat-pill alan-degistirici-btn" data-alan-btn aria-haspopup="true" aria-expanded="false"
                    title="Aktif Alan: <?php echo guvenliCikti($nbAlanBilgi['etiket']); ?> — Değiştirmek için tıkla">
                <span class="alan-rozet-ikon"><?php echo $nbAlanBilgi['ikon']; ?></span>
                <span class="alan-rozet-ok" aria-hidden="true">▾</span>
            </button>
            <div class="alan-degistirici-menu" data-alan-menu role="menu">
                <div class="alan-menu-baslik">Çalışma Alanı</div>
                <?php foreach ($nbAlanlar as $alanKod => $alan): ?>
                    <a href="<?php echo $alan['sayfa']; ?>" class="alan-menu-item <?php echo ($alanKod === $nbAktifAlan) ? 'aktif' : ''; ?>" role="menuitem">
                        <span class="alan-menu-ikon"><?php echo $alan['ikon']; ?></span>
                        <span class="alan-menu-metin">
                            <span class="alan-menu-ad"><?php echo guvenliCikti($alan['ad']); ?></span>
                            <span class="alan-menu-alt"><?php echo guvenliCikti($alan['aciklama']); ?></span>
                        </span>
                        <?php if ($alanKod === $nbAktifAlan): ?>
                            <span class="alan-menu-tik">✓</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <a href="rutinler.php" class="istat-pill istat-seri" title="En Yüksek Seri">🔥 <span data-stat="seri"><?php echo $nbSeri; ?></span></a>
        <a href="magaza.php" class="istat-pill istat-elmas" title="Harcanabilir Elmas">💎 <span data-stat="elmas"><?php echo $nbElmas; ?></span></a>
        <span class="istat-pill istat-can" title="Canların">❤️ <span data-stat="canlar"><?php echo $nbCanlar; ?></span></span>
    </div>
</header>

<div class="app-shell">

    <!-- SOL KENAR MENÜSÜ (Masaüstü) / ALT NAVİGASYON (Mobil) -->
    <nav class="sidebar-sol" aria-label="Ana menü">
        <a href="index.php" class="sidebar-marka">
            <span class="navbar-logo" role="img" aria-label="QuestBoard">🧭</span>
            <span class="marka-yazi">QuestBoard</span>
            <span class="marka-tac" data-usta-tac <?php echo $nbUsta ? '' : 'hidden'; ?> title="Usta Unvanı">👑</span>
        </a>

        <ul class="sidebar-menu">
            <?php foreach ($nbMenu as $nbLink): ?>
                <li>
                    <a href="<?php echo $nbLink[0]; ?>" class="menu-link <?php echo !empty($nbLink[3]) ? 'aktif' : ''; ?>">
                        <span class="menu-ikon"><?php echo $nbLink[1]; ?></span>
                        <span class="menu-yazi"><?php echo guvenliCikti($nbLink[2]); ?></span>
                        <?php if ($nbLink[0] === 'challenges.php'): ?>
                            <span class="qb-bildirim-nokta" data-challenge-bildirim <?php echo ($nbHazirChallenge > 0) ? '' : 'hidden'; ?> aria-label="Hazır challenge ödülü var"></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>

            <li class="daha-fazla-wrap" id="dahaFazlaWrap">
                <button type="button" class="menu-link daha-fazla-btn <?php echo $nbDahaAktif ? 'aktif' : ''; ?>"
                        id="dahaFazlaBtn" aria-haspopup="true" aria-expanded="false">
                    <span class="menu-ikon">•••</span>
                    <span class="menu-yazi">Daha Fazla</span>
                </button>
                <div class="daha-fazla-menu" id="dahaFazlaMenu" role="menu">
                    <a href="profil.php" class="daha-fazla-item <?php echo ($nbAktifSayfa === 'profil.php') ? 'aktif' : ''; ?>" role="menuitem">
                        <span>👤</span> Profil
                    </a>
                    <a href="magaza.php" class="daha-fazla-item <?php echo ($nbAktifSayfa === 'magaza.php') ? 'aktif' : ''; ?>" role="menuitem">
                        <span>🛒</span> Mağaza
                    </a>
                    <a href="ayarlar.php" class="daha-fazla-item <?php echo ($nbAktifSayfa === 'ayarlar.php') ? 'aktif' : ''; ?>" role="menuitem">
                        <span>⚙️</span> Ayarlar
                    </a>
                    <div class="daha-fazla-ayirici" role="separator"></div>
                    <div class="daha-fazla-kullanici" title="<?php echo htmlspecialchars($nbKullaniciAdi, ENT_QUOTES, 'UTF-8'); ?>">
                        <span class="daha-fazla-kullanici-ad"><?php echo htmlspecialchars($nbAdSoyad, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php if ($nbKullaniciAdi !== ''): ?>
                            <span class="daha-fazla-kullanici-kod">@<?php echo htmlspecialchars($nbKullaniciAdi, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                    </div>
                    <form method="POST" action="cikis.php" class="daha-fazla-cikis-form">
                        <?php echo csrfAlaniHtml(); ?>
                        <button type="submit" class="daha-fazla-item daha-fazla-cikis-btn" role="menuitem">
                            <span>🚪</span> Çıkış Yap
                        </button>
                    </form>
                </div>
            </li>
        </ul>

        <div class="sidebar-kullanici-kutu" aria-label="Aktif kullanıcı">
            <div class="sidebar-kullanici-bilgi">
                <span class="sidebar-kullanici-ikon" aria-hidden="true">👤</span>
                <div class="sidebar-kullanici-metin">
                    <span class="sidebar-kullanici-ad"><?php echo htmlspecialchars($nbAdSoyad, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php if ($nbKullaniciAdi !== ''): ?>
                        <span class="sidebar-kullanici-kod">@<?php echo htmlspecialchars($nbKullaniciAdi, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <form method="POST" action="cikis.php" class="sidebar-cikis-form">
                <?php echo csrfAlaniHtml(); ?>
                <button type="submit" class="sidebar-cikis-btn" title="Oturumu Kapat">Çıkış Yap</button>
            </form>
        </div>
    </nav>

    <div class="app-orta">

<script>
// Chill Lo-Fi Çan/Akor Bildirim Sesi (Web Audio API - Dış dosya gerektirmez)
function calDuoSesi(tur) {
    try {
        if (localStorage.getItem('qb_ses_kapali') === '1') return;
        var AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;

        if (!window._qbAudioCtx) {
            window._qbAudioCtx = new AudioCtx();
        }
        var ctx = window._qbAudioCtx;
        if (ctx.state === 'suspended' && typeof ctx.resume === 'function') {
            ctx.resume().catch(function() {});
        }

        var simdi = ctx.currentTime + 0.01;
        var filtre = ctx.createBiquadFilter();
        filtre.type = 'lowpass';
        filtre.frequency.setValueAtTime(1350, simdi);
        filtre.Q.setValueAtTime(0.7, simdi);
        filtre.connect(ctx.destination);

        var notalar = (tur === 'levelup')
            ? [392.00, 493.88, 587.33, 739.99]
            : [440.00, 554.37];
        var aralik = (tur === 'levelup') ? 0.07 : 0.065;
        var sonum  = (tur === 'levelup') ? 0.85 : 0.55;
        var tepeKazanc = (tur === 'levelup') ? 0.065 : 0.075;

        notalar.forEach(function(frekans, idx) {
            var bas = simdi + (idx * aralik);
            var bitis = bas + sonum;

            var anaOsc = ctx.createOscillator();
            var altOsc = ctx.createOscillator();
            var sesGain = ctx.createGain();
            var altGain = ctx.createGain();

            anaOsc.type = 'sine';
            anaOsc.frequency.setValueAtTime(frekans, bas);

            altOsc.type = 'triangle';
            altOsc.frequency.setValueAtTime(frekans, bas);
            altGain.gain.setValueAtTime(0.25, bas);

            sesGain.gain.setValueAtTime(0.0001, bas);
            sesGain.gain.linearRampToValueAtTime(tepeKazanc, bas + 0.035);
            sesGain.gain.exponentialRampToValueAtTime(0.0001, bitis);

            anaOsc.connect(sesGain);
            altOsc.connect(altGain);
            altGain.connect(sesGain);
            sesGain.connect(filtre);

            anaOsc.start(bas);
            altOsc.start(bas);
            anaOsc.stop(bitis + 0.02);
            altOsc.stop(bitis + 0.02);
        });
    } catch (e) {}
}
window.calDuoSesi = calDuoSesi;

// Tema Yönetimi (localStorage: qb_tema)
(function() {
    function temaUygula(tema) {
        if (tema === 'koyu') {
            document.body.classList.remove('tema-acik');
            document.body.classList.add('tema-koyu');
        } else {
            document.body.classList.remove('tema-koyu');
            document.body.classList.add('tema-acik');
        }
        var ayarTemaDurum = document.getElementById('ayarTemaDurum');
        var ayarTemaBtn = document.getElementById('ayarTemaBtn');
        if (ayarTemaDurum) ayarTemaDurum.textContent = (tema === 'koyu') ? 'Koyu Tema' : 'Açık Tema';
        if (ayarTemaBtn) ayarTemaBtn.textContent = (tema === 'koyu') ? 'Açık Temaya Geç' : 'Koyu Temaya Geç';
    }

    window.qbTemaDegistir = function(hedefTema) {
        var suanki = document.body.classList.contains('tema-koyu') ? 'koyu' : 'acik';
        var yeni = hedefTema || ((suanki === 'koyu') ? 'acik' : 'koyu');
        localStorage.setItem('qb_tema', yeni);
        temaUygula(yeni);
        return yeni;
    };

    var kayitliTema = localStorage.getItem('qb_tema') || 'acik';
    temaUygula(kayitliTema);
})();

// Ses Aç / Kapat Yönetimi (localStorage: qb_ses_kapali)
(function() {
    function sesDurumuUygula(kapali) {
        var ayarSesDurum = document.getElementById('ayarSesDurum');
        var ayarSesBtn = document.getElementById('ayarSesBtn');
        if (ayarSesDurum) ayarSesDurum.textContent = kapali ? 'Kapalı' : 'Açık';
        if (ayarSesBtn) ayarSesBtn.textContent = kapali ? 'Sesleri Aç' : 'Sesleri Kapat';
    }

    window.qbSesDegistir = function() {
        var suankiKapali = (localStorage.getItem('qb_ses_kapali') === '1');
        var yeniKapali = !suankiKapali;
        localStorage.setItem('qb_ses_kapali', yeniKapali ? '1' : '0');
        sesDurumuUygula(yeniKapali);
        if (!yeniKapali) {
            calDuoSesi('basari');
        }
        return !yeniKapali;
    };

    var kapaliMi = (localStorage.getItem('qb_ses_kapali') === '1');
    sesDurumuUygula(kapaliMi);
})();

// "Daha Fazla" Açılır Menüsü
(function() {
    var wrap = document.getElementById('dahaFazlaWrap');
    var btn = document.getElementById('dahaFazlaBtn');
    if (!wrap || !btn) return;

    function kapat() {
        wrap.classList.remove('acik');
        btn.setAttribute('aria-expanded', 'false');
    }

    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        var acik = wrap.classList.toggle('acik');
        btn.setAttribute('aria-expanded', acik ? 'true' : 'false');
    });

    document.addEventListener('click', function(e) {
        if (!wrap.contains(e.target)) kapat();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') kapat();
    });
})();
</script>
