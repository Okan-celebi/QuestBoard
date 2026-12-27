<?php
// ============================================================
// inc/yardimcilar/bilesenler.php — HTML Kart & Rozet Üreticileri
// ============================================================

/**
 * oncelikRozetiOlustur — Önceliğe göre renkli HTML rozet döndürür
 */
function oncelikRozetiOlustur($oncelik) {
    switch ($oncelik) {
        case 'Yüksek':
            return '<span class="badge badge-yuksek">Yüksek</span>';
        case 'Orta':
            return '<span class="badge badge-orta">Orta</span>';
        case 'Düşük':
            return '<span class="badge badge-dusuk">Düşük</span>';
        default:
            return '<span class="badge">' . guvenliCikti($oncelik) . '</span>';
    }
}

/**
 * zorlukRozetiOlustur — Geriye dönük uyumluluk için boş döndürür
 */
function zorlukRozetiOlustur($zorluk = '') {
    return '';
}

/**
 * durumRozetiOlustur — Görev durumuna göre badge döndürür
 */
function durumRozetiOlustur($durum) {
    switch ($durum) {
        case 'Tamamlandı':
            return '<span class="badge badge-tamamlandi">Tamamlandı</span>';
        case 'Devam Ediyor':
            return '<span class="badge badge-devam">Devam Ediyor</span>';
        case 'Planlanan':
            return '<span class="badge badge-planlanan">Planlanan</span>';
        case 'Ertelendi':
            return '<span class="badge badge-ertelendi">Ertelendi</span>';
        default:
            return '<span class="badge">' . guvenliCikti($durum) . '</span>';
    }
}

/**
 * odulEtiketiOlustur — Uçan ödül animasyonu için kısa metin etiketi üretir
 */
function odulEtiketiOlustur($puan = 0, $elmas = 0) {
    $parcalar = [];
    $p = (int)$puan;
    $e = (int)$elmas;
    if ($p > 0) {
        $parcalar[] = '+' . $p . ' Puan';
    }
    if ($e > 0) {
        $parcalar[] = '+' . $e . ' 💎';
    }
    return implode(' • ', $parcalar);
}

/**
 * yetenekKartiHtmlOlustur — Profil sayfasındaki tek kategori yetenek kartı HTML'ini üretir
 */
function yetenekKartiHtmlOlustur(string $kategori, array $veri): string {
    $puan = max(0, (int)($veri['puan'] ?? 0));
    $tamamlanan = max(0, (int)($veri['tamamlanan'] ?? 0));
    $odakDk = max(0, (int)($veri['odak_dk'] ?? 0));
    $sv = yetenekSeviyeHesapla($puan);

    ob_start();
    ?>
    <article class="yetenek-kart" data-yetenek-kart="<?php echo guvenliCikti($kategori); ?>">
        <div class="yetenek-kart-ust">
            <h3 class="yetenek-ad"><?php echo guvenliCikti($kategori); ?></h3>
            <span class="yetenek-sv-rozet">Sv. <?php echo (int)$sv['seviye']; ?></span>
        </div>
        <div class="yetenek-ilerleme-satir">
            <div class="yetenek-cubuk" role="progressbar" aria-valuenow="<?php echo (int)$sv['yuzde']; ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="yetenek-dolgu" style="width: <?php echo (int)$sv['yuzde']; ?>%;"></div>
            </div>
            <span class="yetenek-puan-metin"><?php echo (int)$sv['mevcut_puan']; ?> / <?php echo (int)$sv['hedef_puan']; ?> Ustalık Puanı</span>
        </div>
        <div class="yetenek-alt-meta">
            <span><?php echo $tamamlanan; ?> Tamamlanan</span>
            <span><?php echo $odakDk; ?> dk Odak</span>
        </div>
    </article>
    <?php
    return trim((string)ob_get_clean());
}

/**
 * gorevKartiHtmlOlustur — Tek bir görev kartının HTML çıktısını üretir
 */
function gorevKartiHtmlOlustur($gorev, $mevcutSorgu = 'liste.php') {
    $id = (string)($gorev['id'] ?? '');
    $baslik = (string)($gorev['baslik'] ?? '');
    $hedefTarih = (string)($gorev['hedef_tarih'] ?? '');
    $durum = (string)($gorev['durum'] ?? 'Planlanan');
    $oncelik = (string)($gorev['oncelik'] ?? 'Orta');
    $kategori = (string)($gorev['kategori'] ?? 'Genel');
    $anaHedef = !empty($gorev['ana_hedef']);
    $odakDakika = max(0, (int)($gorev['odak_dakika'] ?? 0));

    $tarihDurum = tarihDurumunuBelirle($hedefTarih);
    $tamamlandi = ($durum === 'Tamamlandı');
    $kalanBekleme = !$tamamlandi ? gorevKalanBeklemeSuresi($gorev) : 0;
    $gecikmeGun = !$tamamlandi ? gorevGecikmeGunSayisi($gorev) : 0;
    $gecikmeSinif = '';
    if (!$tamamlandi && $gecikmeGun > 0) {
        $gecikmeSinif = ($gecikmeGun >= 3) ? 'gorev-gecikme-yuksek' : 'gorev-gecikme-orta';
    }
    $kurbagaAktif = ($anaHedef && !$tamamlandi);

    ob_start();
    ?>
    <article class="gorev-kart gorev-kart-kompakt <?php echo $tamamlandi ? 'gorev-kart-tamamlandi' : ''; ?> <?php echo $kurbagaAktif ? 'gorev-kart-kurbaga' : ''; ?> <?php echo $gecikmeSinif; ?> <?php echo htmlspecialchars((string)$tarihDurum['sinif'], ENT_QUOTES, 'UTF-8'); ?>"
             data-gorev-kart="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>"
             data-gorev-baslik="<?php echo htmlspecialchars($baslik, ENT_QUOTES, 'UTF-8'); ?>"
             data-gorev-oncelik="<?php echo htmlspecialchars($oncelik, ENT_QUOTES, 'UTF-8'); ?>"
             data-gorev-tarih="<?php echo htmlspecialchars($hedefTarih, ENT_QUOTES, 'UTF-8'); ?>"
             data-gorev-tarih-mesaj="<?php echo htmlspecialchars((string)($tarihDurum['mesaj'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
             data-ana-hedef="<?php echo $anaHedef ? '1' : '0'; ?>"
             data-odak-dakika="<?php echo $odakDakika; ?>"
             data-gecikme-gun="<?php echo $gecikmeGun; ?>">
        <div class="gorev-kart-ozet" data-gorev-karti-ac>
            <div class="gorev-kart-sol" onclick="event.stopPropagation();">
                <form method="POST" action="<?php echo htmlspecialchars((string)$mevcutSorgu, ENT_QUOTES, 'UTF-8'); ?>" data-ajax="gorev-toggle" style="display:inline;">
                    <?php echo csrfAlaniHtml(); ?>
                    <input type="hidden" name="gorev_id" value="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="durum_degistir" value="1">
                    <button type="submit"
                            class="hizli-tamamla-btn <?php echo $tamamlandi ? 'tamamlandi' : ''; ?>"
                            title="<?php echo $tamamlandi ? 'Geri Al' : 'Tamamlandı Olarak İşaretle'; ?>">
                        <?php echo $tamamlandi ? '✓' : ''; ?>
                    </button>
                </form>
            </div>

            <div class="gorev-kart-orta">
                <div class="gorev-baslik-satir">
                    <span class="badge-kurbaga-etiket" data-kurbaga-etiket <?php echo $kurbagaAktif ? '' : 'hidden'; ?>>🐸 Ana Hedef</span>
                    <h3 class="gorev-baslik <?php echo $tamamlandi ? 'ustu-cizili' : ''; ?>">
                        <?php echo htmlspecialchars($baslik, ENT_QUOTES, 'UTF-8'); ?>
                    </h3>
                </div>
                <div class="gorev-meta">
                    <?php if ($hedefTarih !== ''): ?>
                        <span class="gorev-tarih <?php echo htmlspecialchars((string)$tarihDurum['sinif'], ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars($hedefTarih, ENT_QUOTES, 'UTF-8'); ?>
                            <?php if ($gecikmeGun <= 0 && !empty($tarihDurum['mesaj'])): ?>
                                — <strong><?php echo htmlspecialchars((string)$tarihDurum['mesaj'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>
                    <span class="gorev-gecikme-etiket"
                          data-gorev-gecikme-etiket
                          <?php echo (!$tamamlandi && $gecikmeGun > 0) ? '' : 'hidden'; ?>>
                        <span data-gecikme-gun><?php echo $gecikmeGun; ?></span>g gecikti
                    </span>
                    <span class="gorev-odak-etiket"
                          data-gorev-odak-etiket
                          <?php echo ($odakDakika >= 1) ? '' : 'hidden'; ?>>
                        <span data-odak-dk><?php echo $odakDakika; ?></span> dk odak
                    </span>
                    <span class="gorev-bekleme-rozet"
                          data-gorev-bekleme="<?php echo (int)$kalanBekleme; ?>"
                          <?php echo ($kalanBekleme > 0) ? '' : 'hidden'; ?>>
                        <span data-bekleme-sure><?php echo ($kalanBekleme > 0) ? guvenliCikti(beklemeSuresiFormatla($kalanBekleme)) : ''; ?></span>
                    </span>
                    <span class="gorev-kanit-mini"
                          data-gorev-kanit-mini
                          <?php echo ($tamamlandi && !empty($gorev['kanitli'])) ? '' : 'hidden'; ?>>
                        Kanıtlı
                    </span>
                    <span data-gorev-odul style="display: inline-flex; gap: 10px; flex-wrap: wrap;">
                        <?php if (!empty($gorev['puan']) && $gorev['puan'] > 0): ?>
                            <span class="gorev-xp">+<?php echo (int)$gorev['puan']; ?> Puan</span>
                        <?php endif; ?>
                        <?php if (!empty($gorev['elmas']) && $gorev['elmas'] > 0): ?>
                            <span class="gorev-xp" style="color: var(--mavi-kalkan);">💎 +<?php echo (int)$gorev['elmas']; ?></span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>

            <span class="gorev-ac-ok" aria-hidden="true" title="Detay ve İşlemler">▾</span>
        </div>

        <div class="gorev-kart-cekmece">
            <div class="gorev-kart-cekmece-ic">
                <div class="gorev-rozetler">
                    <?php echo oncelikRozetiOlustur($oncelik); ?>
                    <span class="badge badge-kategori"><?php echo htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span data-gorev-durum-rozet><?php echo durumRozetiOlustur($durum); ?></span>
                </div>

                <div class="gorev-cekmece-aksiyonlar">
                    <div class="gorev-alt-sol">
                        <button type="button"
                                class="kanitla-btn"
                                data-kanitla-ac="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>"
                                data-gorev-baslik="<?php echo htmlspecialchars($baslik, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo $tamamlandi ? 'hidden' : ''; ?>
                                title="Not veya görsel kanıt ekleyerek +%25 bonus kazan">
                            Kanıtla (+%25)
                        </button>
                        <button type="button"
                                class="kurbaga-sec-btn <?php echo $anaHedef ? 'aktif' : ''; ?>"
                                data-kurbaga-sec="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo $tamamlandi ? 'hidden' : ''; ?>
                                title="Günün Ana Hedefi (+10 Puan ve +10 💎 bonus)">
                            <?php echo $anaHedef ? 'Ana Hedef ✓' : 'Ana Hedef Yap'; ?>
                        </button>
                        <button type="button"
                                class="odaklan-ac-btn"
                                data-super-odak-ac="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo $tamamlandi ? 'hidden' : ''; ?>
                                title="Süper Odak modunda aç">
                            Odaklan
                        </button>
                        <span data-gorev-kanit-rozet>
                            <?php if ($tamamlandi && !empty($gorev['kanitli'])): ?>
                                <button type="button"
                                        class="badge kanitli-rozet-btn"
                                        data-kanit-goruntule="1"
                                        data-kanit-baslik="<?php echo htmlspecialchars($baslik, ENT_QUOTES, 'UTF-8'); ?>"
                                        data-kanit-notu="<?php echo htmlspecialchars((string)($gorev['kanit_notu'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                        data-kanit-gorsel="<?php echo htmlspecialchars((string)($gorev['kanit_gorsel'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                    Kanıtlı (+%25)
                                </button>
                            <?php endif; ?>
                        </span>
                    </div>

                    <div class="gorev-alt-sag">
                        <form method="POST" action="<?php echo htmlspecialchars((string)$mevcutSorgu, ENT_QUOTES, 'UTF-8'); ?>" class="durum-form" data-ajax="gorev-durum">
                            <?php echo csrfAlaniHtml(); ?>
                            <input type="hidden" name="gorev_id" value="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="durum_degistir" value="1">
                            <select name="yeni_durum" class="durum-select"
                                    data-onceki-durum="<?php echo htmlspecialchars($durum, ENT_QUOTES, 'UTF-8'); ?>"
                                    onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()"
                                    title="Durumu Değiştir">
                                <option value="Planlanan" <?php echo ($durum === 'Planlanan') ? 'selected' : ''; ?>>Planlanan</option>
                                <option value="Devam Ediyor" <?php echo ($durum === 'Devam Ediyor') ? 'selected' : ''; ?>>Devam Ediyor</option>
                                <option value="Tamamlandı" <?php echo ($durum === 'Tamamlandı') ? 'selected' : ''; ?>>Tamamlandı</option>
                                <option value="Ertelendi" <?php echo ($durum === 'Ertelendi') ? 'selected' : ''; ?>>Ertelendi</option>
                            </select>
                        </form>

                        <div class="gorev-kart-butonlar">
                            <a href="duzenle.php?id=<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>" class="buton-ikon" title="Görevi Düzenle">
                                Düzenle
                            </a>
                            <form method="POST" action="sil.php" data-ajax="gorev-sil"
                                  data-onay-mesaj="Bu görevi silmek istediğine emin misin?">
                                <?php echo csrfAlaniHtml(); ?>
                                <input type="hidden" name="tur" value="gorev">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="donus" value="<?php echo htmlspecialchars((string)$mevcutSorgu, ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="buton-sil" title="Görevi Sil">
                                    Sil
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </article>
    <?php
    return trim((string)ob_get_clean());
}

/**
 * rutinSatirKartiHtmlOlustur — Tek bir yatay alışkanlık satır kartının HTML çıktısını üretir
 */
function rutinSatirKartiHtmlOlustur($rutin) {
    $id = (string)($rutin['id'] ?? '');
    $baslik = (string)($rutin['baslik'] ?? 'İsimsiz Rutin');
    $ikon = (string)($rutin['ikon'] ?? '📋');
    $hedefGun = max(1, (int)($rutin['hedef_gun'] ?? 30));
    $toplamTamam = (int)($rutin['toplam_tamamlama'] ?? 0);
    $ilerlemeYuzde = min(round(($toplamTamam / $hedefGun) * 100), 100);
    $tamamlandi = !empty($rutin['bugun_tamamlandi']);
    $streak = (int)($rutin['streak'] ?? 0);
    $gucSkoru = rutinGucSkoruHesapla($rutin);
    $siklik = (string)($rutin['siklik'] ?? 'her_gun');
    $vakit = (string)($rutin['vakit'] ?? 'genel');
    $sonrakiId = (string)($rutin['sonraki_rutin_id'] ?? '');
    $haftalikHedef = rutinHaftalikHedefGetir($siklik);
    $haftaTamam = ($haftalikHedef > 0) ? rutinHaftalikTamamlamaSayisi($rutin) : 0;

    $yaricap = 18;
    $cevre = 2 * M_PI * $yaricap;
    $offset = $cevre - ($cevre * ($ilerlemeYuzde / 100));

    if ($streak >= 14) {
        $cemberRenk = '#ffc800';
    } elseif ($streak >= 7) {
        $cemberRenk = '#ff9600';
    } else {
        $cemberRenk = '#ff4b4b';
    }

    ob_start();
    ?>
    <article class="rutin-satir-kart <?php echo $tamamlandi ? 'rutin-kart-tamamlandi' : ''; ?>"
             data-rutin-kart="<?php echo guvenliCikti($id); ?>"
             data-rutin-vakit="<?php echo guvenliCikti($vakit); ?>"
             data-rutin-siklik="<?php echo guvenliCikti($siklik); ?>"
             data-sonraki-rutin="<?php echo guvenliCikti($sonrakiId); ?>">
        <div class="rutin-satir-halka">
            <svg class="rutin-satir-svg" viewBox="0 0 44 44" aria-hidden="true">
                <circle cx="22" cy="22" r="<?php echo $yaricap; ?>"
                        class="duo-cember-bg" stroke-width="4" />
                <circle cx="22" cy="22" r="<?php echo $yaricap; ?>"
                        class="duo-cember-bar"
                        stroke="<?php echo $tamamlandi ? '#58cc02' : $cemberRenk; ?>"
                        stroke-width="4"
                        stroke-dasharray="<?php echo round($cevre, 2); ?>"
                        stroke-dashoffset="<?php echo round($offset, 2); ?>"
                        transform="rotate(-90 22 22)" />
            </svg>
            <span class="rutin-satir-ikon"><?php echo guvenliCikti($ikon); ?></span>
        </div>

        <div class="rutin-satir-orta">
            <h3 class="rutin-satir-baslik"><?php echo guvenliCikti($baslik); ?></h3>
            <div class="rutin-satir-seri">
                🔥 <strong data-rutin-streak><?php echo $streak; ?></strong> Gün · <strong data-rutin-guc>%<?php echo $gucSkoru; ?></strong> güç
                <?php if ($haftalikHedef > 0): ?>
                    <span class="rutin-siklik-rozet <?php echo ($haftaTamam >= $haftalikHedef) ? 'tamam' : ''; ?>" data-rutin-hafta-rozet>Bu hafta <?php echo $haftaTamam; ?>/<?php echo $haftalikHedef; ?></span>
                <?php elseif ($siklik === 'iki_gunde_bir'): ?>
                    <span class="rutin-siklik-rozet">2 günde 1</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="rutin-satir-sag">
            <div class="rutin-satir-durum" data-rutin-aksiyon>
                <?php if (!$tamamlandi): ?>
                    <form method="POST" action="rutinler.php" data-ajax="rutin-tamamla">
                        <?php echo csrfAlaniHtml(); ?>
                        <input type="hidden" name="rutin_id" value="<?php echo guvenliCikti($id); ?>">
                        <button type="submit" name="tamamla_rutin" class="rutin-satir-btn" title="Bugünü Tamamla">
                            +1
                        </button>
                    </form>
                <?php else: ?>
                    <span class="rutin-satir-tamam" title="Bugün tamamlandı">✓</span>
                <?php endif; ?>
            </div>

            <form method="POST" action="sil.php" class="rutin-satir-sil-form" data-ajax="rutin-sil"
                  data-onay-mesaj="Bu alışkanlığı silmek istediğine emin misin?">
                <?php echo csrfAlaniHtml(); ?>
                <input type="hidden" name="tur" value="rutin">
                <input type="hidden" name="id" value="<?php echo guvenliCikti($id); ?>">
                <input type="hidden" name="donus" value="rutinler.php">
                <button type="submit" class="rutin-sil-ikon-btn" title="Alışkanlığı Sil" aria-label="Alışkanlığı Sil">✕</button>
            </form>
        </div>
    </article>
    <?php
    return trim((string)ob_get_clean());
}

/**
 * kisiselOdulKartiHtmlOlustur — Kullanıcının kendi mağaza ödül kartı HTML çıktısını üretir
 */
function kisiselOdulKartiHtmlOlustur(array $odul, int $mevcutElmas): string {
    $id = (string)($odul['id'] ?? '');
    $baslik = (string)($odul['baslik'] ?? '');
    $fiyat = max(1, (int)($odul['fiyat'] ?? 1));
    $kullanim = max(0, (int)($odul['kullanim'] ?? 0));
    $yeterliMi = ($mevcutElmas >= $fiyat);

    ob_start();
    ?>
    <div class="rutin-kart kisisel-odul-kart"
         data-kisisel-odul-kart="<?php echo guvenliCikti($id); ?>"
         data-odul-fiyat="<?php echo $fiyat; ?>">
        <form method="POST" action="magaza.php" class="kisisel-odul-sil-form" data-ajax="kisisel-odul-sil"
              data-onay-mesaj="Bu kişisel ödülü silmek istediğine emin misin?">
            <?php echo csrfAlaniHtml(); ?>
            <input type="hidden" name="odul_id" value="<?php echo guvenliCikti($id); ?>">
            <button type="submit" name="kisisel_odul_sil_form" class="rutin-sil-ikon-btn" title="Ödülü Sil" aria-label="Ödülü Sil">✕</button>
        </form>
        <h3 class="rutin-baslik"><?php echo guvenliCikti($baslik); ?></h3>
        <span class="badge badge-kategori"><?php echo $fiyat; ?> 💎</span>
        <div class="rutin-istatistik">
            <span>Kullanım: <strong><span data-kisisel-kullanim><?php echo $kullanim; ?></span> kez</strong></span>
        </div>
        <form method="POST" action="magaza.php" data-ajax="kisisel-odul-al" style="width: 100%; margin-top: auto;">
            <?php echo csrfAlaniHtml(); ?>
            <input type="hidden" name="odul_id" value="<?php echo guvenliCikti($id); ?>">
            <button type="submit"
                    name="kisisel_odul_al_form"
                    class="buton <?php echo $yeterliMi ? 'buton-tamamla' : 'buton-ikincil'; ?>"
                    style="width: 100%;"
                    <?php echo $yeterliMi ? '' : 'disabled'; ?>>
                <?php echo $yeterliMi ? ($fiyat . ' 💎 Al') : ('Yetersiz (' . $fiyat . ' 💎)'); ?>
            </button>
        </form>
    </div>
    <?php
    return trim((string)ob_get_clean());
}

/**
 * qbTarihSeciciHtmlOlustur — Özel QuestBoard tarih seçici bileşeni HTML'ini üretir
 */
function qbTarihSeciciHtmlOlustur(array $ayar): string {
    $name = (string)($ayar['name'] ?? 'tarih');
    $id = (string)($ayar['id'] ?? $name);
    $deger = trim((string)($ayar['value'] ?? ''));
    $placeholder = (string)($ayar['placeholder'] ?? 'Tarih Seç');
    $kompakt = !empty($ayar['kompakt']);
    $dataBugun = trim((string)($ayar['data_bugun'] ?? ''));
    $ariaLabel = (string)($ayar['aria_label'] ?? $placeholder);

    $trDeger = ($deger !== '') ? tarihiFormatlaTR($deger) : '';
    if ($deger !== '' && $trDeger === '') {
        $deger = '';
    }
    $gosterim = ($trDeger !== '') ? $trDeger : $placeholder;
    $tetikSinif = $kompakt ? 'qb-tarih-tetik-kompakt' : 'form-girdi qb-tarih-tetik-tam';

    ob_start();
    ?>
    <div class="qb-tarih-sarmal <?php echo $kompakt ? 'qb-tarih-kompakt' : ''; ?>" data-qb-datepicker>
        <input type="hidden"
               name="<?php echo guvenliCikti($name); ?>"
               id="<?php echo guvenliCikti($id); ?>"
               value="<?php echo guvenliCikti($deger); ?>"
               data-qb-tarih-input
               data-placeholder="<?php echo guvenliCikti($placeholder); ?>"
               <?php if ($dataBugun !== ''): ?>data-bugun="<?php echo guvenliCikti($dataBugun); ?>"<?php endif; ?>>
        <button type="button"
                class="qb-tarih-tetik <?php echo $tetikSinif; ?> <?php echo ($deger === '') ? 'bos' : ''; ?>"
                data-qb-tarih-tetik
                aria-haspopup="dialog"
                aria-expanded="false"
                aria-label="<?php echo guvenliCikti($ariaLabel); ?>">
            <span class="qb-tarih-metin" data-qb-tarih-etiket><?php echo guvenliCikti($gosterim); ?></span>
            <span class="qb-tarih-ok" aria-hidden="true">▾</span>
        </button>
    </div>
    <?php
    return trim((string)ob_get_clean());
}

/**
 * birakmaKartiHtmlOlustur — Bırakma sayacı satır kartının HTML çıktısını üretir
 */
function birakmaKartiHtmlOlustur(array $kayit): string {
    $id = (string)($kayit['id'] ?? '');
    $baslik = (string)($kayit['baslik'] ?? 'Bırakma Sayacı');
    $ikon = (string)($kayit['ikon'] ?? '🚫');
    $temizGun = birakmaTemizGunHesapla($kayit);
    $enUzun = max($temizGun, (int)($kayit['en_uzun_seri'] ?? 0));
    $toplamBozma = max(0, (int)($kayit['toplam_bozma'] ?? 0));

    ob_start();
    ?>
    <article class="rutin-satir-kart birakma-satir-kart" data-birakma-kart="<?php echo guvenliCikti($id); ?>">
        <div class="birakma-ikon-kutu" aria-hidden="true"><?php echo guvenliCikti($ikon); ?></div>

        <div class="rutin-satir-orta">
            <h3 class="rutin-satir-baslik"><?php echo guvenliCikti($baslik); ?></h3>
            <div class="rutin-satir-seri birakma-meta-satir">
                <span class="birakma-temiz-rozet"><strong data-birakma-temiz><?php echo $temizGun; ?></strong> gündür temiz</span>
                <span>En uzun: <strong data-birakma-en-uzun><?php echo $enUzun; ?></strong> gün</span>
                <span>Bozma: <strong data-birakma-bozma><?php echo $toplamBozma; ?></strong></span>
            </div>
        </div>

        <div class="rutin-satir-sag">
            <form method="POST" action="rutinler.php" data-ajax="birakma-boz" style="display:inline;">
                <?php echo csrfAlaniHtml(); ?>
                <input type="hidden" name="birakma_id" value="<?php echo guvenliCikti($id); ?>">
                <button type="submit" name="boz_birakma" class="birakma-boz-btn" title="Temiz sayacı sıfırla (can kaybı yok)">
                    Bozdum (-)
                </button>
            </form>

            <form method="POST" action="sil.php" class="rutin-satir-sil-form" data-ajax="birakma-sil"
                  data-onay-mesaj="Bu bırakma sayacını silmek istediğine emin misin?">
                <?php echo csrfAlaniHtml(); ?>
                <input type="hidden" name="tur" value="birakma">
                <input type="hidden" name="id" value="<?php echo guvenliCikti($id); ?>">
                <input type="hidden" name="donus" value="rutinler.php">
                <button type="submit" class="rutin-sil-ikon-btn" title="Sayacı Sil" aria-label="Sayacı Sil">✕</button>
            </form>
        </div>
    </article>
    <?php
    return trim((string)ob_get_clean());
}

/**
 * matrisGorevKartiHtmlOlustur — Eisenhower Matrisi içindeki kompakt görev kartı HTML'ini üretir
 */
function matrisGorevKartiHtmlOlustur(array $gorev, string $mevcutSorgu = 'liste.php'): string {
    $id = (string)($gorev['id'] ?? '');
    $baslik = (string)($gorev['baslik'] ?? '');
    $hedefTarih = trim((string)($gorev['hedef_tarih'] ?? ''));
    $oncelik = (string)($gorev['oncelik'] ?? 'Orta');
    $kategori = (string)($gorev['kategori'] ?? 'Genel');
    $anaHedef = !empty($gorev['ana_hedef']);

    ob_start();
    ?>
    <article class="matris-gorev-kart <?php echo $anaHedef ? 'matris-kart-ana' : ''; ?>"
             data-matris-kart="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>">
        <div class="matris-kart-ust">
            <h4 class="matris-kart-baslik">
                <?php if ($anaHedef): ?><span class="matris-ana-ikon" title="Ana Hedef">🐸</span><?php endif; ?>
                <?php echo htmlspecialchars($baslik, ENT_QUOTES, 'UTF-8'); ?>
            </h4>
        </div>
        <div class="matris-kart-meta">
            <span><?php echo htmlspecialchars($oncelik, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php if ($hedefTarih !== ''): ?>
                <span><?php echo htmlspecialchars((string)(tarihiFormatlaTR($hedefTarih) ?: $hedefTarih), ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
            <span><?php echo htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="matris-kart-aksiyon">
            <form method="POST" action="<?php echo htmlspecialchars($mevcutSorgu, ENT_QUOTES, 'UTF-8'); ?>" data-ajax="gorev-toggle" style="display:inline;">
                <?php echo csrfAlaniHtml(); ?>
                <input type="hidden" name="gorev_id" value="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="durum_degistir" value="1">
                <button type="submit" class="matris-aksiyon-btn matris-tamamla-btn">✓ Tamamla</button>
            </form>
            <button type="button" class="matris-aksiyon-btn matris-odak-btn" data-super-odak-ac="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>">
                Odaklan
            </button>
        </div>
    </article>
    <?php
    return trim((string)ob_get_clean());
}
