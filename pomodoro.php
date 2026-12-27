<?php
// ============================================================
// pomodoro.php — Sıkı Pomodoro Odak Modu & Odak Sesleri
// ============================================================
session_start();
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();

$_SESSION['aktif_alan'] = 'pomodoro';
// Sayfa yenilendiğinde veya yeniden açıldığında yarım kalmış sıkı oturumu sıfırla
$_SESSION['aktif_pomodoro'] = null;

pomodoroGunlukKontrolEt();

$gelistirici   = (defined('GELISTIRICI_MODU') && GELISTIRICI_MODU === true);
$halkaYaricap  = 102;
$halkaCevre    = round(2 * M_PI * $halkaYaricap, 2);
$seciliGorevId = trim((string)($_GET['gorev_id'] ?? ''));
$bekleyenGorevler = [];
foreach (($_SESSION['gorevler'] ?? []) as $g) {
    if (($g['durum'] ?? '') !== 'Tamamlandı') {
        $bekleyenGorevler[] = $g;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pomodoro Odak Modu — QuestBoard</title>
    <link rel="stylesheet" href="<?php echo guvenliCikti(varlikUrl('assets/style.css')); ?>">
</head>
<body>

    <?php include 'includes/navbar.php'; ?>

    <main class="icerik-container">

        <!-- İptal / Sekme Değişikliği Uyarı Kutusu -->
        <div class="pomo-iptal-uyari" id="pomoIptalKutusu" role="alert" hidden>
            <span id="pomoIptalMetin">Ekrandan ayrıldığın için odak oturumu iptal edildi. Ödül kazanılamadı.</span>
        </div>

        <!-- Ana Sıkı Pomodoro Kartı -->
        <section class="pomo-kart qb-bilgi-kart" id="pomoKart" data-varsayilan-sure="<?php echo POMODORO_VARSAYILAN_SURE; ?>" data-halka-cevre="<?php echo $halkaCevre; ?>">

            <button type="button" class="qb-bilgi-btn" data-qb-bilgi-btn aria-label="Sıkı odak kuralları" aria-expanded="false" title="Kurallar">?</button>
            <div class="qb-bilgi-kaynak" hidden>
                <div class="qb-bilgi-popover-baslik">Sıkı Odak Kuralları</div>
                <ul>
                    <li>Duraklatma (Pause) yoktur.</li>
                    <li>Süre bitmeden çıkarsan veya başka sekmeye/uygulamaya geçersen oturum iptal olur ve ödül kazanılmaz.</li>
                </ul>
            </div>

            <?php if ($gelistirici): ?>
                <div class="pomo-sure-secici" id="pomoSureSecici" role="group" aria-label="Odak süresi seçimi">
                    <button type="button" class="pomo-sure-btn aktif" data-sure-sec="<?php echo POMODORO_VARSAYILAN_SURE; ?>">
                        20 Dk
                    </button>
                    <button type="button" class="pomo-sure-btn" data-sure-sec="<?php echo POMODORO_TEST_SURE; ?>">
                        10 Sn (Test)
                    </button>
                </div>
            <?php endif; ?>

            <!-- Büyük Dairesel SVG Geri Sayım Halkası -->
            <div class="pomo-halka-sarmal">
                <svg class="pomo-svg" viewBox="0 0 240 240" aria-hidden="true">
                    <circle class="pomo-halka-iz" cx="120" cy="120" r="<?php echo $halkaYaricap; ?>"></circle>
                    <circle class="pomo-halka-bar" id="pomoHalkaBar" cx="120" cy="120" r="<?php echo $halkaYaricap; ?>"
                            stroke-dasharray="<?php echo $halkaCevre; ?>"
                            stroke-dashoffset="0"></circle>
                </svg>
                <div class="pomo-sayac-merkez">
                    <div class="pomo-sayac-zaman" id="pomoSayac">20:00</div>
                    <div class="pomo-sayac-durum" id="pomoAltDurum">Odaklanmaya Hazır</div>
                </div>
            </div>

            <div class="pomo-aktif-konu" id="pomoAktifKonu" hidden></div>

            <!-- Bağlı Görev Bitiş Hızlı Aksiyon Kutusu -->
            <div class="pomo-gorev-bitis-kutu" id="pomoGorevBitisKutu" hidden>
                <p class="pomo-gorev-bitis-metin">
                    Süre <strong id="pomoBitisGorevAdi"></strong> görevine eklendi. Görevi de tamamladın mı?
                </p>
                <div class="pomo-gorev-bitis-butonlar">
                    <button type="button" class="buton buton-tamamla" id="pomoGorevTamamlaBtn">✓ Görevi Tamamla</button>
                    <button type="button" class="buton buton-ikincil" id="pomoGorevDevamBtn">Devam Ediyorum</button>
                </div>
            </div>

            <!-- Pomodoro Bitişi İsteğe Bağlı Kısa Kapanış Notu -->
            <form method="POST" action="pomodoro.php"
                  class="kapanis-notu-kutu pomo-kapanis-kutu"
                  id="pomoKapanisNotuForm"
                  data-ajax="kapanis-notu-kaydet"
                  data-kapanis-aktif="<?php echo !empty($_SESSION['ayarlar']['kapanis_notu_aktif']) ? '1' : '0'; ?>"
                  hidden>
                <?php echo csrfAlaniHtml(); ?>
                <input type="hidden" name="kaynak" value="pomodoro">
                <input type="hidden" name="baslik" id="pomoKapanisBaslik" value="">
                <span class="kapanis-notu-etiket">Kapanış Notu:</span>
                <input type="text" name="not" id="pomoKapanisInput" class="form-girdi kapanis-notu-girdi" maxlength="240" placeholder="Nasıl geçti? (İsteğe bağlı)">
                <button type="submit" class="buton buton-birincil kapanis-notu-btn">Kaydet</button>
                <button type="button" class="buton buton-ikincil kapanis-notu-kapat" data-kapanis-kapat title="Kapat">✕</button>
            </form>

            <div class="pomo-ayar-alanlar">
                <!-- İsteğe Bağlı Göreve Bağla -->
                <?php
                $ilkSeciliMetin = '— Göreve bağlamadan odaklan —';
                foreach ($bekleyenGorevler as $bgKontrol) {
                    if ($seciliGorevId !== '' && $seciliGorevId === (string)($bgKontrol['id'] ?? '')) {
                        $bgOdakKontrol = (int)($bgKontrol['odak_dakika'] ?? 0);
                        $ilkSeciliMetin = (string)($bgKontrol['baslik'] ?? '') . (($bgOdakKontrol > 0) ? (' (' . $bgOdakKontrol . ' dk odak)') : '');
                        break;
                    }
                }
                ?>
                <div class="pomo-gorev-bagla-sarmal">
                    <label for="pomoGorevTetik" class="pomo-gorev-etiket">Göreve Bağla (İsteğe bağlı)</label>
                    <div class="qb-select-sarmal" id="pomoGorevOzelSelect">
                        <select id="pomoGorevSelect" class="qb-select-gizli" tabindex="-1" aria-hidden="true">
                            <option value="">— Göreve bağlamadan odaklan —</option>
                            <?php foreach ($bekleyenGorevler as $bg):
                                $bgId = (string)($bg['id'] ?? '');
                                $bgOdak = (int)($bg['odak_dakika'] ?? 0);
                                $bgMetin = (string)($bg['baslik'] ?? '') . (($bgOdak > 0) ? (' (' . $bgOdak . ' dk odak)') : '');
                            ?>
                                <option value="<?php echo guvenliCikti($bgId); ?>" <?php echo ($seciliGorevId === $bgId) ? 'selected' : ''; ?>><?php echo guvenliCikti($bgMetin); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <button type="button"
                                class="qb-select-tetik"
                                id="pomoGorevTetik"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                aria-controls="pomoGorevListe">
                            <span class="qb-select-deger"><?php echo guvenliCikti($ilkSeciliMetin); ?></span>
                            <span class="qb-select-ok" aria-hidden="true">▾</span>
                        </button>

                        <div class="qb-select-liste" id="pomoGorevListe" role="listbox" aria-label="Göreve Bağla">
                            <button type="button"
                                    class="qb-select-secenek <?php echo ($seciliGorevId === '') ? 'secili' : ''; ?>"
                                    role="option"
                                    aria-selected="<?php echo ($seciliGorevId === '') ? 'true' : 'false'; ?>"
                                    data-deger="">
                                <span class="qb-select-secenek-metin">— Göreve bağlamadan odaklan —</span>
                                <span class="qb-select-tik" aria-hidden="true">✓</span>
                            </button>
                            <?php foreach ($bekleyenGorevler as $bg):
                                $bgId = (string)($bg['id'] ?? '');
                                $bgOdak = (int)($bg['odak_dakika'] ?? 0);
                                $bgMetin = (string)($bg['baslik'] ?? '') . (($bgOdak > 0) ? (' (' . $bgOdak . ' dk odak)') : '');
                                $seciliMi = ($seciliGorevId === $bgId);
                            ?>
                                <button type="button"
                                        class="qb-select-secenek <?php echo $seciliMi ? 'secili' : ''; ?>"
                                        role="option"
                                        aria-selected="<?php echo $seciliMi ? 'true' : 'false'; ?>"
                                        data-deger="<?php echo guvenliCikti($bgId); ?>">
                                    <span class="qb-select-secenek-metin"><?php echo guvenliCikti($bgMetin); ?></span>
                                    <span class="qb-select-tik" aria-hidden="true">✓</span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- İsteğe Bağlı Odak Konusu -->
                <div class="pomo-etiket-sarmal">
                    <input type="text"
                           id="pomoEtiketInput"
                           class="form-girdi pomo-etiket-input"
                           maxlength="80"
                           placeholder="Odak konusu (isteğe bağlı — örn: Matematik tekrarı)">
                </div>
            </div>

            <!-- Başlat / Aktif Oturum Aksiyonları -->
            <div class="pomo-aksiyonlar">
                <div id="pomoBaslatAlan" class="pomo-aksiyon-grup">
                    <button type="button" id="pomoBaslatBtn" class="buton buton-tamamla pomo-baslat-btn">
                        Başlat
                    </button>
                </div>
                <div id="pomoAktifAlan" class="pomo-aksiyon-grup" hidden>
                    <button type="button" id="pomoIptalBtn" class="buton pomo-iptal-btn">
                        İptal Et
                    </button>
                    <button type="button" id="pomoTamEkranBtn" class="buton buton-ikincil pomo-tamekran-btn">
                        Tam Ekran
                    </button>
                </div>
            </div>
        </section>

        <!-- Web Audio API Çok Kanallı Ortam Sesi Mikseri -->
        <section class="pomo-ses-kart" aria-label="Ortam sesi mikseri kontrol paneli">
            <div class="pomo-ses-ust">
                <div class="pomo-ses-baslik-grup">
                    <div class="pomo-ses-baslik">Ortam Sesi Mikseri</div>
                    <span class="pomo-aktif-kanal-rozet" id="pomoAktifKanalSayac">Sessiz</span>
                </div>
                <div class="pomo-ses-kontroller">
                    <div class="pomo-ses-seviye">
                        <label for="pomoSesSlider" class="pomo-ses-seviye-etiket">Ana Ses</label>
                        <input type="range" id="pomoSesSlider" class="pomo-ses-slider" min="0" max="100" value="65">
                        <span id="pomoSesDeger" class="pomo-ses-deger">%65</span>
                    </div>
                    <button type="button" id="pomoSonMiksBtn" class="pomo-miks-btn" hidden>Son Miksi Başlat</button>
                    <button type="button" id="pomoTumunuSusturBtn" class="pomo-sustur-btn" disabled>Tümünü Sustur</button>
                </div>
            </div>

            <?php
            $mikserKanallari = [
                ['kod' => 'yagmur',     'ikon' => '🌧️', 'ad' => 'Yağmur',             'varsayilan' => 70],
                ['kod' => 'somine',     'ikon' => '🔥', 'ad' => 'Şömine',             'varsayilan' => 55],
                ['kod' => 'orman',      'ikon' => '🌲', 'ad' => 'Orman & Rüzgar',     'varsayilan' => 50],
                ['kod' => 'kafe',       'ikon' => '☕', 'ad' => 'Kafe / Kütüphane',   'varsayilan' => 45],
                ['kod' => 'gece',       'ikon' => '🌙', 'ad' => 'Gece',               'varsayilan' => 45],
                ['kod' => 'kahverengi', 'ikon' => '🌊', 'ad' => 'Kahverengi Gürültü', 'varsayilan' => 60],
            ];
            ?>
            <div class="pomo-mikser-grid" role="group" aria-label="Ortam sesi kanalları">
                <?php foreach ($mikserKanallari as $kanal): ?>
                    <div class="pomo-kanal-kart" data-ses-kanal="<?php echo guvenliCikti($kanal['kod']); ?>">
                        <button type="button"
                                class="pomo-kanal-baslik-btn"
                                data-kanal-toggle="<?php echo guvenliCikti($kanal['kod']); ?>"
                                aria-pressed="false">
                            <span class="pomo-kanal-ikon" aria-hidden="true"><?php echo $kanal['ikon']; ?></span>
                            <span class="pomo-kanal-ad"><?php echo guvenliCikti($kanal['ad']); ?></span>
                            <span class="pomo-kanal-anahtar" aria-hidden="true"><span class="pomo-kanal-anahtar-top"></span></span>
                        </button>
                        <div class="pomo-kanal-alt">
                            <input type="range"
                                   class="pomo-kanal-slider"
                                   data-kanal-slider="<?php echo guvenliCikti($kanal['kod']); ?>"
                                   min="0"
                                   max="100"
                                   value="<?php echo (int)$kanal['varsayilan']; ?>"
                                   aria-label="<?php echo guvenliCikti($kanal['ad']); ?> ses seviyesi">
                            <span class="pomo-kanal-yuzde" data-kanal-yuzde="<?php echo guvenliCikti($kanal['kod']); ?>">%<?php echo (int)$kanal['varsayilan']; ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

    </main>

    <?php include 'includes/footer.php'; ?>
    <script src="<?php echo guvenliCikti(varlikUrl('assets/pomodoro.js')); ?>"></script>

</body>
</html>
