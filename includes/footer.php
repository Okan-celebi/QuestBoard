<?php
// ============================================================
// includes/footer.php — Sağ Bilgi Paneli + Uygulama Kabuğunu Kapatma + Alt Bilgi
// navbar.php tarafından açılan .app-orta ve .app-shell etiketlerini kapatır.
// ============================================================

$fsBugun   = efektifBugunTarihi();
$fsElmas   = (int)($_SESSION['elmas'] ?? 0);
$fsCanlar  = (int)($_SESSION['canlar'] ?? 5);
$fsPuan    = (int)($_SESSION['haftalik_puan'] ?? 0);
$fsHafta   = (int)($_SESSION['lig_hafta_no'] ?? 1);
$fsLig     = ligBilgisiGetir($_SESSION['mevcut_lig'] ?? 1);

// Canlı lig sıralaması
$fsSira  = 10;
$fsBolge = 'normal';
foreach (ligSiralamasiGetir() as $fsSatir) {
    if (!empty($fsSatir['kullanici_mi'])) {
        $fsSira  = (int)$fsSatir['sira'];
        $fsBolge = $fsSatir['bolge'];
        break;
    }
}

// Bugünün görev / rutin özeti
$fsGorevBekleyen = 0;
$fsGorevBugun    = 0;
foreach (gorevleriVeritabanindanGetir() as $fsGorev) {
    if (($fsGorev['durum'] ?? '') === 'Tamamlandı') {
        if (($fsGorev['tamamlanma_tarihi'] ?? '') === $fsBugun) {
            $fsGorevBugun++;
        }
    } else {
        $fsGorevBekleyen++;
    }
}

$fsRutinToplam = 0;
$fsRutinBugun  = 0;
$fsSeri        = 0;
foreach (($_SESSION['rutinler'] ?? []) as $fsRutin) {
    $fsRutinToplam++;
    if (!empty($fsRutin['bugun_tamamlandi'])) {
        $fsRutinBugun++;
    }
    $fsSeri = max($fsSeri, (int)($fsRutin['streak'] ?? 0));
}
$fsRutinBekleyen = $fsRutinToplam - $fsRutinBugun;
$fsChallenges    = gunlukChallengeDurumuGetir();
$fsAlanlar       = calismaAlanlariGetir();
$fsAktifAlan     = aktifCalismaAlaniBelirle();
$fsAlanBilgi     = $fsAlanlar[$fsAktifAlan];
$fsAktifSayfa    = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$fsGeriSayim     = geriSayimDurumuGetir();
?>
    </div><!-- /.app-orta -->

    <!-- SAĞ BİLGİ PANELİ -->
    <aside class="sidebar-sag" aria-label="Özet paneli">

        <!-- Üst İstatistik Şeridi -->
        <div class="sag-istat-serit">
            <div class="alan-degistirici-wrap" data-alan-wrap>
                <button type="button" class="istat-pill alan-degistirici-btn" data-alan-btn aria-haspopup="true" aria-expanded="false"
                        title="Aktif Alan: <?php echo guvenliCikti($fsAlanBilgi['etiket']); ?> — Değiştirmek için tıkla">
                    <span class="alan-rozet-ikon"><?php echo $fsAlanBilgi['ikon']; ?></span>
                    <span class="alan-rozet-ok" aria-hidden="true">▾</span>
                </button>
                <div class="alan-degistirici-menu" data-alan-menu role="menu">
                    <div class="alan-menu-baslik">Çalışma Alanı</div>
                    <?php foreach ($fsAlanlar as $alanKod => $alan): ?>
                        <a href="<?php echo $alan['sayfa']; ?>" class="alan-menu-item <?php echo ($alanKod === $fsAktifAlan) ? 'aktif' : ''; ?>" role="menuitem">
                            <span class="alan-menu-ikon"><?php echo $alan['ikon']; ?></span>
                            <span class="alan-menu-metin">
                                <span class="alan-menu-ad"><?php echo guvenliCikti($alan['ad']); ?></span>
                                <span class="alan-menu-alt"><?php echo guvenliCikti($alan['aciklama']); ?></span>
                            </span>
                            <?php if ($alanKod === $fsAktifAlan): ?>
                                <span class="alan-menu-tik">✓</span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <a href="rutinler.php" class="istat-pill istat-seri" title="En Yüksek Seri">🔥 <span data-stat="seri"><?php echo $fsSeri; ?></span></a>
            <a href="magaza.php" class="istat-pill istat-elmas" title="Harcanabilir Elmas — Mağazaya git">💎 <span data-stat="elmas"><?php echo $fsElmas; ?></span></a>
            <span class="istat-pill istat-can" title="Canların">❤️ <span data-stat="canlar"><?php echo $fsCanlar; ?></span></span>
        </div>

        <!-- Kompakt Büyük Tarih Geri Sayımı -->
        <a href="ayarlar.php"
           class="sag-gerisayim-kapsul <?php echo ($fsGeriSayim && $fsGeriSayim['durum'] === 'bugun') ? 'gerisayim-bugun' : ''; ?>"
           id="sagGeriSayimKapsul"
           <?php echo $fsGeriSayim ? '' : 'hidden'; ?>>
            <strong id="sagGeriSayimBaslik"><?php echo $fsGeriSayim ? guvenliCikti($fsGeriSayim['baslik']) : ''; ?></strong>:
            <span id="sagGeriSayimEtiket"><?php echo $fsGeriSayim ? guvenliCikti($fsGeriSayim['etiket']) : ''; ?></span>
        </a>

        <!-- Kart 1: Haftalık Lig Özeti -->
        <section class="sag-kart">
            <div class="sag-kart-baslik">
                <span><?php echo guvenliCikti($fsLig['ad']); ?></span>
                <span class="sag-rozet">Hafta #<?php echo $fsHafta; ?></span>
            </div>
            <div class="sag-lig-govde">
                <span class="sag-lig-ikon"><?php echo $fsLig['ikon']; ?></span>
                <div>
                    <div class="sag-lig-sira">#<span data-stat="lig_sira"><?php echo $fsSira; ?></span>. Sıra</div>
                    <div class="sag-lig-puan">Bu hafta <strong><span data-stat="haftalik_puan"><?php echo $fsPuan; ?></span> Puan</strong></div>
                    <?php if ($fsBolge === 'yukselme'): ?>
                        <span class="liderlik-durum durum-terfi" data-stat-lig-bolge>Terfi Bölgesi</span>
                    <?php elseif ($fsBolge === 'dusme'): ?>
                        <span class="liderlik-durum durum-dusme" data-stat-lig-bolge>Düşme Hattı</span>
                    <?php else: ?>
                        <span class="liderlik-durum durum-guvenli" data-stat-lig-bolge>Güvenli Bölge</span>
                    <?php endif; ?>
                </div>
            </div>
            <a href="istatistik.php" class="sag-kart-link">Liderlik Tablosuna Git →</a>
        </section>

        <!-- Kart 2: Bugünün Özeti & Hızlı Aksiyon -->
        <section class="sag-kart">
            <div class="sag-kart-baslik"><span>Bugünün Özeti</span></div>
            <ul class="sag-ozet-liste">
                <li><span>Bugün tamamlanan görev</span><strong data-stat="gorev_bugun"><?php echo $fsGorevBugun; ?></strong></li>
                <li><span>Bekleyen görev</span><strong data-stat="gorev_aktif_bekleyen"><?php echo $fsGorevBekleyen; ?></strong></li>
                <li><span>Tamamlanan rutin</span><strong><span data-stat="rutin_bugun"><?php echo $fsRutinBugun; ?></span> / <span data-stat="rutin_toplam"><?php echo $fsRutinToplam; ?></span></strong></li>
                <li><span>Bekleyen rutin</span><strong data-stat="rutin_bekleyen"><?php echo $fsRutinBekleyen; ?></strong></li>
            </ul>
            <?php if ($fsAktifSayfa === 'rutinler.php'): ?>
                <button type="button" class="buton buton-birincil sag-tam-buton" data-rutin-modal-ac>+ Alışkanlık Ekle</button>
            <?php elseif ($fsAktifSayfa === 'liste.php'): ?>
                <button type="button" class="buton buton-birincil sag-tam-buton" data-gorev-hizli-odakla>+ Yeni Görev</button>
            <?php else: ?>
                <a href="liste.php#hizli-ekle" class="buton buton-birincil sag-tam-buton">+ Yeni Görev</a>
            <?php endif; ?>
        </section>

        <!-- Kart 3: Günlük Challenge (Canlı Önizleme) -->
        <section class="sag-kart">
            <div class="sag-kart-baslik sag-challenge-baslik">
                <span>Günlük Challenge</span>
                <a href="challenges.php" class="pano-link">Tümünü Gör →</a>
            </div>
            <div class="sag-challenge-liste" id="sagChallengeListe">
                <?php foreach ($fsChallenges as $fsCh): ?>
                    <div class="sag-ch-satir" data-challenge-mini="<?php echo guvenliCikti($fsCh['id']); ?>">
                        <div class="sag-ch-ust">
                            <span class="sag-ch-baslik"><?php echo guvenliCikti($fsCh['baslik']); ?></span>
                            <span data-ch-mini-aksiyon>
                                <?php if (!empty($fsCh['alindi'])): ?>
                                    <span class="ch-mini-etiket ch-mini-alindi">✓ Alındı</span>
                                <?php elseif (!empty($fsCh['alinabilir'])): ?>
                                    <form method="POST" action="challenges.php" data-ajax="challenge-al" class="ch-mini-form">
                                        <?php echo csrfAlaniHtml(); ?>
                                        <input type="hidden" name="challenge_id" value="<?php echo guvenliCikti($fsCh['id']); ?>">
                                        <button type="submit" name="odul_al" class="ch-mini-al-btn">
                                            Al (+<?php echo (int)$fsCh['odul_elmas']; ?> 💎)
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="ch-mini-sayac"><?php echo (int)min($fsCh['mevcut'], $fsCh['hedef']); ?> / <?php echo (int)$fsCh['hedef']; ?></span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="xp-ilerleme-cubuk" style="height: 10px;">
                            <div class="xp-ilerleme-dolgu gunluk-dolgu" data-ch-mini-bar style="width: <?php echo (int)$fsCh['yuzde']; ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </aside>

</div><!-- /.app-shell -->

<!-- ÖZEL SİLME / ONAY MODALI -->
<div class="qb-modal-arkaplan" id="qbOnayModal" hidden role="dialog" aria-modal="true" aria-labelledby="qbOnayBaslik">
    <div class="qb-modal-kutu qb-onay-kutu">
        <div class="qb-modal-ust">
            <h2 class="qb-modal-baslik" id="qbOnayBaslik">Onay Gerekli</h2>
            <button type="button" class="qb-modal-kapat" data-onay-iptal aria-label="Kapat">✕</button>
        </div>
        <p class="qb-onay-mesaj" id="qbOnayMesaj">Silmek istediğine emin misin?</p>
        <div class="qb-onay-aksiyon">
            <button type="button" class="buton buton-ikincil" data-onay-iptal>Vazgeç</button>
            <button type="button" class="buton buton-sil-onay" id="qbOnayEvetBtn">Sil</button>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="footer-icerik">
        <p><strong>QuestBoard</strong> — PHP Görev &amp; Rutin Takip Sistemi · daha iyi bir gelecek için</p>
    </div>
</footer>
<script>window.QB_CSRF_TOKEN = <?php echo json_encode(csrfTokenAl()); ?>;</script>
<script src="<?php echo guvenliCikti(varlikUrl('assets/app.js')); ?>"></script>
