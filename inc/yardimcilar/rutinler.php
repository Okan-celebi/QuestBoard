<?php
// ============================================================
// inc/yardimcilar/rutinler.php — Rutinler & Bırakma Sayaçları
// ============================================================

/**
 * rutinSiklikEtiketleriGetir — Alışkanlık esnek sıklık seçeneklerini döndürür
 */
function rutinSiklikEtiketleriGetir(): array {
    return [
        'her_gun'       => 'Her Gün',
        'iki_gunde_bir' => '2 Günde Bir',
        'haftada_3'     => 'Haftada 3 Kez',
        'haftada_5'     => 'Haftada 5 Kez',
    ];
}

/**
 * rutinVakitGruplariGetir — Alışkanlık vakit grubu başlıklarını döndürür
 */
function rutinVakitGruplariGetir(): array {
    return [
        'sabah' => 'Sabah',
        'ogle'  => 'Öğle',
        'aksam' => 'Akşam',
        'genel' => 'Genel',
    ];
}

/**
 * rutinHaftalikHedefGetir — Sıklık koduna göre haftalık hedef sayısını döndürür
 */
function rutinHaftalikHedefGetir(string $siklik): int {
    if ($siklik === 'haftada_3') {
        return 3;
    }
    if ($siklik === 'haftada_5') {
        return 5;
    }
    return 0;
}

/**
 * rutinHaftalikTamamlamaSayisi — Referans tarihin bulunduğu Pazartesi-Pazar haftasındaki benzersiz tamamlama sayısı
 */
function rutinHaftalikTamamlamaSayisi(array $rutin, ?string $referansTarih = null): int {
    $ref = $referansTarih ?: efektifBugunTarihi();
    $haftaBasi = haftaBaslangicTarihi($ref);
    $haftaSonu = date('Y-m-d', strtotime($haftaBasi . ' +6 days'));

    $tarihler = [];
    if (!empty($rutin['tamamlama_tarihleri']) && is_array($rutin['tamamlama_tarihleri'])) {
        foreach ($rutin['tamamlama_tarihleri'] as $t) {
            $tStr = trim((string)$t);
            if ($tStr >= $haftaBasi && $tStr <= $haftaSonu) {
                $tarihler[$tStr] = true;
            }
        }
    }
    $son = trim((string)($rutin['son_tamamlama'] ?? ''));
    if ($son !== '' && $son >= $haftaBasi && $son <= $haftaSonu) {
        $tarihler[$son] = true;
    }
    if (!empty($rutin['bugun_tamamlandi']) && $ref >= $haftaBasi && $ref <= $haftaSonu) {
        $tarihler[$ref] = true;
    }
    return count($tarihler);
}

/**
 * rutinGunlukKontrolEt — Efektif gün değişiminde alışkanlıkları sıfırlar ve esnek sıklığa göre seri kırılımını kontrol eder
 */
function rutinGunlukKontrolEt(): void {
    $bugun = efektifBugunTarihi();
    if (!isset($_SESSION['rutin_kontrol_tarih'])) {
        $_SESSION['rutin_kontrol_tarih'] = $bugun;
        return;
    }

    if ($_SESSION['rutin_kontrol_tarih'] === $bugun) {
        return;
    }

    $_SESSION['rutin_kontrol_tarih'] = $bugun;
    $dun = date('Y-m-d', strtotime($bugun . ' -1 day'));
    $buHaftaBasi = haftaBaslangicTarihi($bugun);
    $gecenHaftaBasi = date('Y-m-d', strtotime($buHaftaBasi . ' -7 days'));
    $gecenHaftaRef = date('Y-m-d', strtotime($buHaftaBasi . ' -1 day'));

    if (isset($_SESSION['rutinler']) && is_array($_SESSION['rutinler'])) {
        foreach ($_SESSION['rutinler'] as &$rutin) {
            $rutin['bugun_tamamlandi'] = false;

            $siklik = (string)($rutin['siklik'] ?? 'her_gun');
            $sonKorunan = max(
                (string)($rutin['son_tamamlama'] ?? ''),
                (string)($rutin['donduruldu_bugun'] ?? '')
            );

            if ($sonKorunan === '') {
                $rutin['streak'] = 0;
                continue;
            }

            try {
                $fark = (int)(new DateTime($sonKorunan))->diff(new DateTime($bugun))->format('%r%a');
            } catch (Exception $e) {
                $fark = 999;
            }

            $haftalikHedef = rutinHaftalikHedefGetir($siklik);
            if ($siklik === 'iki_gunde_bir') {
                if ($fark > 2) {
                    $rutin['streak'] = 0;
                }
            } elseif ($haftalikHedef > 0) {
                $buHaftaGunNo = (int)date('N', strtotime($bugun));
                $kalanGun = max(0, 7 - $buHaftaGunNo + 1);
                $buHaftaSayi = rutinHaftalikTamamlamaSayisi($rutin, $bugun);
                $hedefMumkun = (($buHaftaSayi + $kalanGun) >= $haftalikHedef);

                if (!$hedefMumkun) {
                    $rutin['streak'] = 0;
                } elseif ($sonKorunan < $buHaftaBasi) {
                    $gecenHaftaSayi = rutinHaftalikTamamlamaSayisi($rutin, $gecenHaftaRef);
                    if ($sonKorunan < $gecenHaftaBasi || ($gecenHaftaSayi < $haftalikHedef && $fark > (8 - $haftalikHedef))) {
                        $rutin['streak'] = 0;
                    }
                }
            } else {
                if ($sonKorunan < $dun) {
                    $rutin['streak'] = 0;
                }
            }
        }
        unset($rutin);
    }
}

/**
 * rutinStreakHesapla — Esnek sıklık destekli seri hesaplama mantığı
 */
function rutinStreakHesapla($rutin, $bugunTarihStr) {
    $yeniStreak = (int)($rutin['streak'] ?? 0);
    $sonTamamlama = (string)($rutin['son_tamamlama'] ?? '');
    $siklik = (string)($rutin['siklik'] ?? 'her_gun');

    if ($sonTamamlama === '') {
        return 1;
    }

    try {
        $son = new DateTime($sonTamamlama);
        $bugun = new DateTime($bugunTarihStr);
        $fark = (int)$son->diff($bugun)->format('%r%a');

        if ($fark === 0) {
            return max(1, $yeniStreak);
        }

        $haftalikHedef = rutinHaftalikHedefGetir($siklik);
        if ($siklik === 'iki_gunde_bir') {
            return ($fark <= 2) ? ($yeniStreak + 1) : 1;
        }
        if ($haftalikHedef > 0) {
            $buHaftaBasi = haftaBaslangicTarihi($bugunTarihStr);
            $gecenHaftaBasi = date('Y-m-d', strtotime($buHaftaBasi . ' -7 days'));
            $gecenHaftaRef = date('Y-m-d', strtotime($buHaftaBasi . ' -1 day'));
            if ($sonTamamlama >= $buHaftaBasi) {
                return $yeniStreak + 1;
            }
            if ($sonTamamlama >= $gecenHaftaBasi) {
                $gecenSayi = rutinHaftalikTamamlamaSayisi($rutin, $gecenHaftaRef);
                if ($gecenSayi >= $haftalikHedef || $fark <= (8 - $haftalikHedef)) {
                    return $yeniStreak + 1;
                }
            }
            return 1;
        }

        if ($fark === 1) {
            return $yeniStreak + 1;
        }
        return 1;
    } catch (Exception $e) {
        return 1;
    }
}

/**
 * rutinGucSkoruHesapla — Esnek sıklığa duyarlı 0–100 arası yumuşak alışkanlık gücü
 */
function rutinGucSkoruHesapla(array $rutin): int {
    $toplam = max(0, (int)($rutin['toplam_tamamlama'] ?? 0));
    $hedef = max(1, (int)($rutin['hedef_gun'] ?? 30));
    $streak = max(0, (int)($rutin['streak'] ?? 0));
    $enUzun = max($streak, (int)($rutin['en_uzun_streak'] ?? 0));
    $siklik = (string)($rutin['siklik'] ?? 'her_gun');

    if ($toplam === 0 && $streak === 0) {
        return 0;
    }

    $bazPuan = min(1.0, $toplam / $hedef) * 55.0;
    $seriPuan = min(1.0, $streak / 14.0) * 35.0;
    $rekorPuan = min(1.0, $enUzun / 21.0) * 10.0;

    $sonAktif = (string)($rutin['son_tamamlama'] ?? '');
    $bugunStr = efektifBugunTarihi();
    $kacirilanGun = 0;
    if ($sonAktif !== '') {
        try {
            $sonDt = new DateTime($sonAktif);
            $bugunDt = new DateTime($bugunStr);
            $fark = (int)$sonDt->diff($bugunDt)->format('%r%a');
            $haftalikHedef = rutinHaftalikHedefGetir($siklik);

            if ($siklik === 'iki_gunde_bir') {
                $kacirilanGun = max(0, $fark - 2);
            } elseif ($haftalikHedef > 0) {
                $buHaftaSayi = rutinHaftalikTamamlamaSayisi($rutin, $bugunStr);
                $buHaftaGunNo = (int)date('N', strtotime($bugunStr));
                $kalanGun = max(0, 7 - $buHaftaGunNo + 1);
                if ($buHaftaSayi >= $haftalikHedef || (($buHaftaSayi + $kalanGun) >= $haftalikHedef && $fark <= (8 - $haftalikHedef))) {
                    $kacirilanGun = 0;
                } else {
                    $kacirilanGun = max(0, $fark - (8 - $haftalikHedef));
                }
            } else {
                $kacirilanGun = max(0, $fark - 1);
            }
        } catch (Exception $e) {
            $kacirilanGun = 0;
        }
    }

    $ceza = min(35.0, $kacirilanGun * 6.0);
    return max(0, min(100, (int)round(($bazPuan + $seriPuan + $rekorPuan) - $ceza)));
}

/**
 * rutinTamamlamaIsle — Günlük ödül sınırına göre rutin tamamlama ve seri güncellemesi
 */
function rutinTamamlamaIsle(&$rutin, $bugun) {
    odulLimitleriniKontrolEt();

    $rutin['bugun_tamamlandi'] = true;
    $rutin['toplam_tamamlama'] = (int)($rutin['toplam_tamamlama'] ?? 0) + 1;
    $rutin['streak'] = rutinStreakHesapla($rutin, $bugun);

    $mevcutEnUzun = (int)($rutin['en_uzun_streak'] ?? 0);
    if ($rutin['streak'] > $mevcutEnUzun) {
        $rutin['en_uzun_streak'] = $rutin['streak'];
    }
    $rutin['son_tamamlama'] = $bugun;

    if (!isset($rutin['tamamlama_tarihleri']) || !is_array($rutin['tamamlama_tarihleri'])) {
        $rutin['tamamlama_tarihleri'] = [];
    }
    if (!in_array($bugun, $rutin['tamamlama_tarihleri'], true)) {
        $rutin['tamamlama_tarihleri'][] = $bugun;
        if (count($rutin['tamamlama_tarihleri']) > 35) {
            $rutin['tamamlama_tarihleri'] = array_slice($rutin['tamamlama_tarihleri'], -35);
        }
    }

    if ((int)($_SESSION['bugun_odullu_rutin'] ?? 0) >= RUTIN_GUNLUK_ODUL_LIMIT) {
        $yeniRozetler = rozetKontrolEt($_SESSION);
        $rozetEki = !empty($yeniRozetler) ? ' | YENİ BAŞARIM AÇILDI!' : '';
        return [
            'odul_verildi'    => false,
            'kazanilan_puan'  => 0,
            'kazanilan_elmas' => 0,
            'mesaj'           => 'Rutin tamamlandı! Serin ' . $rutin['streak'] . ' güne çıktı; günlük ödül sınırına (' . RUTIN_GUNLUK_ODUL_LIMIT . '/' . RUTIN_GUNLUK_ODUL_LIMIT . ') ulaşıldığı için 0 Puan ve 0 💎 eklendi.' . $rozetEki,
            'mesaj_tur'       => 'bilgi',
            'ses'             => !empty($yeniRozetler) ? 'levelup' : 'basari',
        ];
    }

    $kazanilanXP = xpHesapla('Kolay', true, $rutin['streak']);
    $kazanilanPuan = 15;
    $boostKullanildi = false;
    if (($_SESSION['xp_boost_kalan'] ?? 0) > 0) {
        $kazanilanXP *= 2;
        $kazanilanPuan *= 2;
        $_SESSION['xp_boost_kalan']--;
        $boostKullanildi = true;
    }
    $kazanilanElmas = 15;

    $_SESSION['bugun_odullu_rutin'] = (int)($_SESSION['bugun_odullu_rutin'] ?? 0) + 1;
    $_SESSION['toplam_xp'] = (int)($_SESSION['toplam_xp'] ?? 0) + $kazanilanXP;
    $_SESSION['haftalik_puan'] = (int)($_SESSION['haftalik_puan'] ?? 0) + $kazanilanPuan;
    $_SESSION['bugun_puan'] = (int)($_SESSION['bugun_puan'] ?? 0) + $kazanilanPuan;
    $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + $kazanilanElmas;

    yetenekGelisimEkle((string)($rutin['kategori'] ?? 'Genel'), 15, 1, 0);

    $yeniRozetler = rozetKontrolEt($_SESSION);
    $rozetEki = !empty($yeniRozetler) ? ' | YENİ BAŞARIM AÇILDI!' : '';
    $boostMetni = $boostKullanildi ? ' (2x Boost!)' : '';

    return [
        'odul_verildi'    => true,
        'kazanilan_puan'  => $kazanilanPuan,
        'kazanilan_elmas' => $kazanilanElmas,
        'mesaj'           => '🔥 Harika! Rutini tamamladın: +' . $kazanilanPuan . ' Puan' . $boostMetni . ' ve +' . $kazanilanElmas . ' 💎 kazandın! (Serin: ' . $rutin['streak'] . ' gün)' . $rozetEki,
        'mesaj_tur'       => 'basari',
        'ses'             => !empty($yeniRozetler) ? 'levelup' : 'basari',
    ];
}

/**
 * yeniRutinHazirla — Alışkanlık girdisini doğrular ve standart rutin dizisi üretir
 */
function yeniRutinHazirla($girdi) {
    $baslik = trim((string)($girdi['baslik'] ?? ''));
    $uzunluk = mb_strlen($baslik, 'UTF-8');
    if ($baslik === '' || $uzunluk < 2) {
        return ['hata' => 'Alışkanlık adı en az 2 karakter olmalıdır.'];
    }
    if ($uzunluk > 100) {
        return ['hata' => 'Alışkanlık adı en fazla 100 karakter olabilir.'];
    }

    $ikon = trim((string)($girdi['ikon'] ?? ''));
    if ($ikon === '' || mb_strlen($ikon, 'UTF-8') > 8) {
        $ikon = '📋';
    }

    $hedefGunHam = trim((string)($girdi['hedef_gun'] ?? ''));
    if ($hedefGunHam === '') {
        $hedefGun = 30;
    } else {
        if (!ctype_digit($hedefGunHam)) {
            return ['hata' => 'Hedef gün sayısı 1 ile 365 arasında olmalıdır.'];
        }
        $hedefGun = (int)$hedefGunHam;
        if ($hedefGun < 1 || $hedefGun > 365) {
            return ['hata' => 'Hedef gün sayısı 1 ile 365 arasında olmalıdır.'];
        }
    }

    $kategori = trim((string)($girdi['kategori'] ?? ''));
    if ($kategori === '') {
        $kategori = 'Genel';
    } else {
        $kategori = mb_substr($kategori, 0, 50, 'UTF-8');
    }

    $siklik = trim((string)($girdi['siklik'] ?? 'her_gun'));
    if (!in_array($siklik, ['her_gun', 'iki_gunde_bir', 'haftada_3', 'haftada_5'], true)) {
        $siklik = 'her_gun';
    }

    $vakit = trim((string)($girdi['vakit'] ?? 'genel'));
    if (!in_array($vakit, ['genel', 'sabah', 'ogle', 'aksam'], true)) {
        $vakit = 'genel';
    }

    $sonrakiHam = trim((string)($girdi['sonraki_rutin_id'] ?? ''));
    $sonrakiId = '';
    if ($sonrakiHam !== '' && isset($_SESSION['rutinler']) && is_array($_SESSION['rutinler'])) {
        foreach ($_SESSION['rutinler'] as $mevcutR) {
            if (($mevcutR['id'] ?? '') === $sonrakiHam) {
                $sonrakiId = $sonrakiHam;
                break;
            }
        }
    }

    return [
        'rutin' => [
            'id'                  => uniqid('r_'),
            'baslik'              => $baslik,
            'ikon'                => $ikon,
            'kategori'            => $kategori,
            'siklik'              => $siklik,
            'vakit'               => $vakit,
            'sonraki_rutin_id'    => $sonrakiId,
            'tamamlama_tarihleri' => [],
            'streak'              => 0,
            'en_uzun_streak'      => 0,
            'bugun_tamamlandi'    => false,
            'son_tamamlama'       => null,
            'toplam_tamamlama'    => 0,
            'hedef_gun'           => $hedefGun,
        ],
    ];
}

/**
 * birakmaTemizGunHesapla — Bırakma sayacının temiz gün sayısını hesaplar
 */
function birakmaTemizGunHesapla(array $kayit, ?string $bugun = null): int {
    $bugunStr = $bugun ?: efektifBugunTarihi();
    $baslangic = trim((string)($kayit['baslangic_tarihi'] ?? ''));
    if ($baslangic === '') {
        return max(0, (int)($kayit['temiz_gun'] ?? 0));
    }
    try {
        $basDt = new DateTime($baslangic);
        $bugunDt = new DateTime($bugunStr);
        $fark = (int)$basDt->diff($bugunDt)->format('%r%a');
        return max(0, $fark);
    } catch (Exception $e) {
        return max(0, (int)($kayit['temiz_gun'] ?? 0));
    }
}

/**
 * birakmaGunlukKontrolEt — Bırakma sayaçlarının temiz gün ve en uzun seri bilgilerini günceller
 */
function birakmaGunlukKontrolEt(): void {
    if (!isset($_SESSION['birakma_sayaclari']) || !is_array($_SESSION['birakma_sayaclari'])) {
        return;
    }
    $bugun = efektifBugunTarihi();
    foreach ($_SESSION['birakma_sayaclari'] as &$kayit) {
        $temiz = birakmaTemizGunHesapla($kayit, $bugun);
        $kayit['temiz_gun'] = $temiz;
        $kayit['en_uzun_seri'] = max($temiz, (int)($kayit['en_uzun_seri'] ?? 0));
        $kayit['toplam_bozma'] = max(0, (int)($kayit['toplam_bozma'] ?? 0));
    }
    unset($kayit);
}

/**
 * yeniBirakmaHazirla — Yeni bırakma sayacı girdisini doğrular ve standart kayıt üretir
 */
function yeniBirakmaHazirla(array $girdi): array {
    $baslik = trim((string)($girdi['baslik'] ?? ''));
    $uzunluk = mb_strlen($baslik, 'UTF-8');
    if ($baslik === '' || $uzunluk < 2) {
        return ['hata' => 'Bırakma sayacı adı en az 2 karakter olmalıdır.'];
    }
    if ($uzunluk > 100) {
        return ['hata' => 'Bırakma sayacı adı en fazla 100 karakter olabilir.'];
    }

    $ikon = trim((string)($girdi['ikon'] ?? ''));
    if ($ikon === '' || mb_strlen($ikon, 'UTF-8') > 8) {
        $ikon = '🚫';
    }

    return [
        'birakma' => [
            'id'               => uniqid('b_'),
            'baslik'           => $baslik,
            'ikon'             => $ikon,
            'baslangic_tarihi' => efektifBugunTarihi(),
            'temiz_gun'        => 0,
            'en_uzun_seri'     => 0,
            'toplam_bozma'     => 0,
            'son_bozma_tarihi' => null,
        ],
    ];
}

/**
 * birakmaSayaciBozIsle — Temiz sayacı 0'a çeker, rekoru korur, can kaybı uygulamaz
 */
function birakmaSayaciBozIsle(array &$kayit, ?string $bugun = null): void {
    $bugunStr = $bugun ?: efektifBugunTarihi();
    $mevcutTemiz = birakmaTemizGunHesapla($kayit, $bugunStr);
    $kayit['en_uzun_seri'] = max($mevcutTemiz, (int)($kayit['en_uzun_seri'] ?? 0));
    $kayit['baslangic_tarihi'] = $bugunStr;
    $kayit['temiz_gun'] = 0;
    $kayit['toplam_bozma'] = max(0, (int)($kayit['toplam_bozma'] ?? 0)) + 1;
    $kayit['son_bozma_tarihi'] = $bugunStr;
}
