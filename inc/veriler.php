<?php
// ============================================================
// inc/veriler.php — Session Başlatma, Varsayılan Veriler ve Canlı Özet
// ============================================================

/**
 * varsayilanVerileriYukle — Session başlatma ve örnek veriler
 */
function varsayilanVerileriYukle() {
    if (!isset($_SESSION['ayarlar']) || !is_array($_SESSION['ayarlar'])) {
        $_SESSION['ayarlar'] = [];
    }
    $_SESSION['ayarlar']['gun_sifirlama_saati'] = max(0, min(5, (int)($_SESSION['ayarlar']['gun_sifirlama_saati'] ?? 0)));
    if (!array_key_exists('bekleyen_gun_sifirlama_saati', $_SESSION['ayarlar']) || $_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati'] === null || $_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati'] === '') {
        $_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati'] = null;
    } else {
        $_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati'] = max(0, min(5, (int)$_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati']));
    }
    $_SESSION['ayarlar']['bekleyen_aktif_tarih'] = trim((string)($_SESSION['ayarlar']['bekleyen_aktif_tarih'] ?? ''));

    if (!isset($_SESSION['ayarlar']['geri_sayim']) || !is_array($_SESSION['ayarlar']['geri_sayim'])) {
        $_SESSION['ayarlar']['geri_sayim'] = ['baslik' => '', 'tarih' => ''];
    } else {
        $_SESSION['ayarlar']['geri_sayim']['baslik'] = trim((string)($_SESSION['ayarlar']['geri_sayim']['baslik'] ?? ''));
        $_SESSION['ayarlar']['geri_sayim']['tarih'] = trim((string)($_SESSION['ayarlar']['geri_sayim']['tarih'] ?? ''));
    }

    $_SESSION['ayarlar']['rutin_vakit_gruplama'] = array_key_exists('rutin_vakit_gruplama', $_SESSION['ayarlar'])
        ? (bool)$_SESSION['ayarlar']['rutin_vakit_gruplama']
        : false;
    $_SESSION['ayarlar']['kapanis_notu_aktif'] = array_key_exists('kapanis_notu_aktif', $_SESSION['ayarlar'])
        ? (bool)$_SESSION['ayarlar']['kapanis_notu_aktif']
        : true;

    if (!isset($_SESSION['kullanici']) || !is_array($_SESSION['kullanici'])) {
        $_SESSION['kullanici'] = [];
    }
    $_SESSION['kullanici']['odak_jetonu'] = max(0, (int)($_SESSION['kullanici']['odak_jetonu'] ?? 0));

    geceKusuBekleyenKontrolEt();

    $efektifBugun = efektifBugunTarihi();
    $_SESSION['gorevler'] = gorevleriVeritabanindanGetir();

    if (!isset($_SESSION['rutinler'])) {
        $dunEfektif = date('Y-m-d', strtotime($efektifBugun . ' -1 day'));
        $ucGunOnceEfektif = date('Y-m-d', strtotime($efektifBugun . ' -3 day'));
        $_SESSION['rutinler'] = [
            [
                'id'                => 'r_1',
                'baslik'            => 'Sabah Egzersizi',
                'ikon'              => '🏋️',
                'kategori'          => 'Sağlık',
                'siklik'            => 'her_gun',
                'vakit'             => 'sabah',
                'sonraki_rutin_id'  => '',
                'tamamlama_tarihleri' => [$dunEfektif],
                'streak'            => 5,
                'en_uzun_streak'    => 12,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => $dunEfektif,
                'toplam_tamamlama'  => 28,
                'hedef_gun'         => 30
            ],
            [
                'id'                => 'r_2',
                'baslik'            => 'Kitap Okuma',
                'ikon'              => '📖',
                'kategori'          => 'Kişisel Gelişim',
                'siklik'            => 'her_gun',
                'vakit'             => 'aksam',
                'sonraki_rutin_id'  => '',
                'tamamlama_tarihleri' => [$dunEfektif],
                'streak'            => 12,
                'en_uzun_streak'    => 15,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => $dunEfektif,
                'toplam_tamamlama'  => 45,
                'hedef_gun'         => 60
            ],
            [
                'id'                => 'r_3',
                'baslik'            => 'Su İçme (2L)',
                'ikon'              => '💧',
                'kategori'          => 'Sağlık',
                'siklik'            => 'her_gun',
                'vakit'             => 'genel',
                'sonraki_rutin_id'  => '',
                'tamamlama_tarihleri' => [$dunEfektif],
                'streak'            => 3,
                'en_uzun_streak'    => 20,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => $dunEfektif,
                'toplam_tamamlama'  => 60,
                'hedef_gun'         => 90
            ],
            [
                'id'                => 'r_4',
                'baslik'            => 'Kod Yazma Pratiği',
                'ikon'              => '💻',
                'kategori'          => 'Eğitim',
                'siklik'            => 'her_gun',
                'vakit'             => 'ogle',
                'sonraki_rutin_id'  => '',
                'tamamlama_tarihleri' => [$dunEfektif],
                'streak'            => 8,
                'en_uzun_streak'    => 10,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => $dunEfektif,
                'toplam_tamamlama'  => 35,
                'hedef_gun'         => 50
            ],
            [
                'id'                => 'r_5',
                'baslik'            => 'Meditasyon',
                'ikon'              => '🧘',
                'kategori'          => 'Kişisel Gelişim',
                'siklik'            => 'her_gun',
                'vakit'             => 'genel',
                'sonraki_rutin_id'  => '',
                'tamamlama_tarihleri' => [$ucGunOnceEfektif],
                'streak'            => 0,
                'en_uzun_streak'    => 7,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => $ucGunOnceEfektif,
                'toplam_tamamlama'  => 15,
                'hedef_gun'         => 30
            ],
            [
                'id'                => 'r_6',
                'baslik'            => 'Günlük Yürüyüş',
                'ikon'              => '🚶',
                'kategori'          => 'Sağlık',
                'siklik'            => 'her_gun',
                'vakit'             => 'genel',
                'sonraki_rutin_id'  => '',
                'tamamlama_tarihleri' => [$dunEfektif],
                'streak'            => 14,
                'en_uzun_streak'    => 14,
                'bugun_tamamlandi'  => false,
                'son_tamamlama'     => $dunEfektif,
                'toplam_tamamlama'  => 40,
                'hedef_gun'         => 60
            ]
        ];
    }

    if (is_array($_SESSION['rutinler'])) {
        $izinliSiklik = ['her_gun', 'iki_gunde_bir', 'haftada_3', 'haftada_5'];
        $izinliVakit = ['genel', 'sabah', 'ogle', 'aksam'];
        foreach ($_SESSION['rutinler'] as &$vRutin) {
            unset($vRutin['bugun_pas_gecildi'], $vRutin['son_pas_tarihi'], $vRutin['onceki_pas_tarihi']);
            $siklik = (string)($vRutin['siklik'] ?? 'her_gun');
            $vRutin['siklik'] = in_array($siklik, $izinliSiklik, true) ? $siklik : 'her_gun';
            $vakit = (string)($vRutin['vakit'] ?? 'genel');
            $vRutin['vakit'] = in_array($vakit, $izinliVakit, true) ? $vakit : 'genel';
            $vRutin['sonraki_rutin_id'] = (string)($vRutin['sonraki_rutin_id'] ?? '');
            $kat = trim((string)($vRutin['kategori'] ?? ''));
            $vRutin['kategori'] = ($kat !== '') ? $kat : 'Genel';
            if (!isset($vRutin['tamamlama_tarihleri']) || !is_array($vRutin['tamamlama_tarihleri'])) {
                $vRutin['tamamlama_tarihleri'] = !empty($vRutin['son_tamamlama']) ? [(string)$vRutin['son_tamamlama']] : [];
            }
        }
        unset($vRutin);
    }

    if (!isset($_SESSION['birakma_sayaclari']) || !is_array($_SESSION['birakma_sayaclari'])) {
        $ucGunOnceBirakma = date('Y-m-d', strtotime($efektifBugun . ' -3 day'));
        $_SESSION['birakma_sayaclari'] = [
            [
                'id'               => 'b_1',
                'baslik'           => 'Gece Geç Saat Atıştırma',
                'ikon'             => '🚫',
                'baslangic_tarihi' => $ucGunOnceBirakma,
                'temiz_gun'        => 3,
                'en_uzun_seri'     => 7,
                'toplam_bozma'     => 1,
                'son_bozma_tarihi' => null,
            ],
        ];
    }

    if (!isset($_SESSION['ozel_kategoriler']) || !is_array($_SESSION['ozel_kategoriler'])) {
        $_SESSION['ozel_kategoriler'] = [];
    }
    if (!isset($_SESSION['yetenekler']) || !is_array($_SESSION['yetenekler'])) {
        $_SESSION['yetenekler'] = [];
    }
    if (!isset($_SESSION['kapanis_notlari']) || !is_array($_SESSION['kapanis_notlari'])) {
        $_SESSION['kapanis_notlari'] = [];
    }

    if (!isset($_SESSION['kisisel_oduller']) || !is_array($_SESSION['kisisel_oduller'])) {
        $_SESSION['kisisel_oduller'] = [
            ['id' => 'ko_1', 'baslik' => '1 Bölüm Dizi', 'fiyat' => 80, 'kullanim' => 0],
            ['id' => 'ko_2', 'baslik' => 'Kahve & Tatlı Molası', 'fiyat' => 50, 'kullanim' => 0],
        ];
    }

    if (!isset($_SESSION['toplam_xp'])) {
        $_SESSION['toplam_xp'] = 75;
    }
    if (!isset($_SESSION['rozetler'])) {
        $_SESSION['rozetler'] = ['ilk_adim'];
    }
    if (!isset($_SESSION['mod'])) {
        $_SESSION['mod'] = 'hibrit';
    }
    if (!isset($_SESSION['tema'])) {
        $_SESSION['tema'] = 'koyu';
    }
    if (!isset($_SESSION['dondurma_hakki'])) {
        $_SESSION['dondurma_hakki'] = 2;
    }
    if (!isset($_SESSION['canlar'])) {
        $_SESSION['canlar'] = 5; // Duolingo Can/Kalp Sistemi (5 Kalp)
    }
    if (!isset($_SESSION['elmas'])) {
        $_SESSION['elmas'] = 60; // Harcanabilir mağaza parası
    }
    if (!isset($_SESSION['xp_boost_kalan'])) {
        $_SESSION['xp_boost_kalan'] = 0; // Çifte Puan iksiri kalan kullanım hakkı
    }
    if (!isset($_SESSION['envanter']) || !is_array($_SESSION['envanter'])) {
        $_SESSION['envanter'] = ['iksir_2x' => 0];
    } elseif (!isset($_SESSION['envanter']['iksir_2x'])) {
        $_SESSION['envanter']['iksir_2x'] = 0;
    }
    if (!isset($_SESSION['usta_unvani'])) {
        $_SESSION['usta_unvani'] = false; // Mağazadan alınan özel taç unvanı
    }
    if (!isset($_SESSION['haftalik_puan'])) {
        $_SESSION['haftalik_puan'] = 0; // Her hafta sıfırlanan lig puanı
    }
    if (!isset($_SESSION['mevcut_lig'])) {
        $_SESSION['mevcut_lig'] = 1; // 1: Bronz, 2: Gümüş, 3: Altın, 4: Yakut, 5: Elmas
    }
    if (!isset($_SESSION['lig_hafta_no'])) {
        $_SESSION['lig_hafta_no'] = 1;
    }
    if (!isset($_SESSION['lig_bitis_tarihi'])) {
        $_SESSION['lig_bitis_tarihi'] = time() + (7 * 24 * 60 * 60); // 1 haftalık lig süresi
    }
    if (!isset($_SESSION['lig_rakipler']) || !is_array($_SESSION['lig_rakipler']) || count($_SESSION['lig_rakipler']) !== 9) {
        $_SESSION['lig_rakipler'] = ligRakipleriOlustur($_SESSION['mevcut_lig']);
    }

    if (!isset($_SESSION['aktif_alan'])) {
        $_SESSION['aktif_alan'] = 'gorevler';
    }

    // Haftalık lig süresi dolduysa otomatik değerlendir
    ligHaftaKontrolEt(false);

    // Günlük alışkanlık sıfırlama / seri kontrolü
    rutinGunlukKontrolEt();

    // Günlük challenge sıfırlama / başlangıç değerlerini kontrol et
    gunlukChallengeKontrolEt();

    // Günlük Pomodoro sayacını kontrol et
    pomodoroGunlukKontrolEt();

    // Günlük ödül limitlerini kontrol et
    odulLimitleriniKontrolEt();

    // Yetenek ağacı kategorilerini senkronize et ve bırakma sayaçlarını güncelle
    if (function_exists('yetenekleriSenkronla')) {
        yetenekleriSenkronla();
    }
    if (function_exists('birakmaGunlukKontrolEt')) {
        birakmaGunlukKontrolEt();
    }
}

/**
 * canliOzetOlustur — Sağ panel, mobil bar ve sayfa içi sayaçlar için ortak özet nesnesi
 */
function canliOzetOlustur() {
    rutinGunlukKontrolEt();
    if (function_exists('birakmaGunlukKontrolEt')) {
        birakmaGunlukKontrolEt();
    }
    pomodoroGunlukKontrolEt();
    odulLimitleriniKontrolEt();
    $bugun = efektifBugunTarihi();
    $gorevler = gorevleriVeritabanindanGetir();
    $rutinler = $_SESSION['rutinler'] ?? [];
    $gorevIst = ozetIstatistikHesapla($gorevler);

    $bugunTamamlananGorev = 0;
    $aktifBekleyenGorev = 0;
    if (is_array($gorevler)) {
        foreach ($gorevler as $g) {
            if (($g['durum'] ?? '') === 'Tamamlandı') {
                if (($g['tamamlanma_tarihi'] ?? '') === $bugun) {
                    $bugunTamamlananGorev++;
                }
            } else {
                $aktifBekleyenGorev++;
            }
        }
    }
    $gorevIst['bugun_tamamlanan'] = $bugunTamamlananGorev;
    $gorevIst['aktif_bekleyen'] = $aktifBekleyenGorev;

    $rutinToplam = 0;
    $rutinBugunBiten = 0;
    $enYuksekSeri = 0;
    $rekorSeri = 0;
    if (is_array($rutinler)) {
        foreach ($rutinler as $r) {
            $rutinToplam++;
            if (!empty($r['bugun_tamamlandi'])) {
                $rutinBugunBiten++;
            }
            $stk = (int)($r['streak'] ?? 0);
            $enUzun = (int)($r['en_uzun_streak'] ?? $stk);
            $enYuksekSeri = max($enYuksekSeri, $stk);
            $rekorSeri = max($rekorSeri, $enUzun, $stk);
        }
    }
    $rutinBekleyen = max(0, $rutinToplam - $rutinBugunBiten);
    $gunlukYuzde = ($rutinToplam > 0) ? (int)round(($rutinBugunBiten / $rutinToplam) * 100) : 0;

    $ligSira = 10;
    $ligBolge = 'normal';
    foreach (ligSiralamasiGetir() as $satir) {
        if (!empty($satir['kullanici_mi'])) {
            $ligSira = (int)$satir['sira'];
            $ligBolge = $satir['bolge'];
            break;
        }
    }

    $challenges = gunlukChallengeDurumuGetir();
    $challengeBonus = gunlukChallengeBonusDurumuGetir($challenges);
    $hazirChallengeSayisi = hazirChallengeSayisiGetir($challenges, $challengeBonus);

    return [
        'elmas'                  => (int)($_SESSION['elmas'] ?? 0),
        'canlar'                 => (int)($_SESSION['canlar'] ?? 5),
        'dondurma_hakki'         => (int)($_SESSION['dondurma_hakki'] ?? 0),
        'xp_boost_kalan'         => (int)($_SESSION['xp_boost_kalan'] ?? 0),
        'envanter_iksir_2x'      => max(0, (int)($_SESSION['envanter']['iksir_2x'] ?? 0)),
        'usta_unvani'            => !empty($_SESSION['usta_unvani']),
        'haftalik_puan'          => (int)($_SESSION['haftalik_puan'] ?? 0),
        'bugun_puan'             => max(0, (int)($_SESSION['bugun_puan'] ?? 0)),
        'en_yuksek_seri'         => $enYuksekSeri,
        'rekor_seri'             => $rekorSeri,
        'lig_sira'               => $ligSira,
        'lig_bolge'              => $ligBolge,
        'gorev_istatistik'       => $gorevIst,
        'rutin_istatistik'       => [
            'toplam'       => $rutinToplam,
            'bugun_biten'  => $rutinBugunBiten,
            'bekleyen'     => $rutinBekleyen,
            'gunluk_yuzde' => $gunlukYuzde,
        ],
        'geri_sayim'             => geriSayimDurumuGetir(),
        'efektif_bugun'          => $bugun,
        'challenges'             => $challenges,
        'challenge_bonus'        => $challengeBonus,
        'hazir_challenge_sayisi' => $hazirChallengeSayisi,
        'pomodoro_bugun'         => (int)($_SESSION['pomodoro_bugun_tamamlanan'] ?? 0),
        'pomodoro_odullu_bugun'  => min((int)($_SESSION['pomodoro_bugun_tamamlanan'] ?? 0), POMODORO_GUNLUK_LIMIT),
        'pomodoro_limit'         => POMODORO_GUNLUK_LIMIT,
        'gorev_odullu_bugun'     => min((int)($_SESSION['bugun_odullu_gorev'] ?? 0), GOREV_GUNLUK_ODUL_LIMIT),
        'gorev_odul_limit'       => GOREV_GUNLUK_ODUL_LIMIT,
        'rutin_odullu_bugun'     => min((int)($_SESSION['bugun_odullu_rutin'] ?? 0), RUTIN_GUNLUK_ODUL_LIMIT),
        'rutin_odul_limit'       => RUTIN_GUNLUK_ODUL_LIMIT,
        'odak_jetonu'            => max(0, (int)($_SESSION['kullanici']['odak_jetonu'] ?? 0)),
        'birakma_toplam'         => is_array($_SESSION['birakma_sayaclari'] ?? null) ? count($_SESSION['birakma_sayaclari']) : 0,
        'rutin_vakit_gruplama'   => !empty($_SESSION['ayarlar']['rutin_vakit_gruplama']),
        'kapanis_notu_aktif'     => !empty($_SESSION['ayarlar']['kapanis_notu_aktif']),
    ];
}
