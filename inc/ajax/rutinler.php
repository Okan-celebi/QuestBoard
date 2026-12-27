<?php
if (!defined('QB_AJAX_GIRIS')) {
    http_response_code(403);
    exit;
}

switch ($islem) {
    // ========================================================
    // 3) RUTİN TAMAMLA (+1)
    // ========================================================
    case 'rutin_tamamla':
        $id = trim($_POST['rutin_id'] ?? '');
        $bugun = efektifBugunTarihi();

        if ($id === '' || !isset($_SESSION['rutinler']) || !is_array($_SESSION['rutinler'])) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Rutin bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $bulundu = false;
        $yanit = null;

        foreach ($_SESSION['rutinler'] as &$rutin) {
            if (($rutin['id'] ?? '') === $id) {
                $bulundu = true;
                if (!empty($rutin['bugun_tamamlandi'])) {
                    $yanit = [
                        'basarili'  => false,
                        'mesaj'     => 'Bu rutin bugün zaten tamamlandı.',
                        'mesaj_tur' => 'bilgi',
                        'ses'       => null,
                        'rutin_id'  => $id,
                        'ozet'      => canliOzetOlustur(),
                    ];
                    break;
                }

                $sonuc = rutinTamamlamaIsle($rutin, $bugun);

                $hedefGun = max(1, (int)($rutin['hedef_gun'] ?? 30));
                $yuzde = (int)min(round(($rutin['toplam_tamamlama'] / $hedefGun) * 100), 100);
                $siklik = (string)($rutin['siklik'] ?? 'her_gun');
                $haftalikHedef = rutinHaftalikHedefGetir($siklik);
                $haftaTamam = ($haftalikHedef > 0) ? rutinHaftalikTamamlamaSayisi($rutin, $bugun) : 0;
                $sonrakiId = (string)($rutin['sonraki_rutin_id'] ?? '');

                $yanit = [
                    'basarili'          => true,
                    'mesaj'             => $sonuc['mesaj'],
                    'mesaj_tur'         => $sonuc['mesaj_tur'],
                    'ses'               => $sonuc['ses'],
                    'odul_etiket'       => !empty($sonuc['odul_verildi']) ? odulEtiketiOlustur($sonuc['kazanilan_puan'], $sonuc['kazanilan_elmas']) : '',
                    'odul_verildi'      => $sonuc['odul_verildi'],
                    'kazanilan_puan'    => $sonuc['kazanilan_puan'],
                    'kazanilan_elmas'   => $sonuc['kazanilan_elmas'],
                    'rutin_id'          => $id,
                    'streak'            => (int)$rutin['streak'],
                    'en_uzun_streak'    => (int)$rutin['en_uzun_streak'],
                    'toplam_tamamlama'  => (int)$rutin['toplam_tamamlama'],
                    'hedef_gun'         => $hedefGun,
                    'yuzde'             => $yuzde,
                    'guc_skoru'         => rutinGucSkoruHesapla($rutin),
                    'hafta_rozet_metin' => ($haftalikHedef > 0) ? ('Bu hafta ' . $haftaTamam . '/' . $haftalikHedef) : '',
                    'hafta_hedef_tuttu' => ($haftalikHedef > 0 && $haftaTamam >= $haftalikHedef),
                    'zincir_sonraki'    => null,
                    'ozet'              => null,
                ];
                break;
            }
        }
        unset($rutin);

        if ($bulundu && is_array($yanit)) {
            $sonrakiIdHedef = '';
            foreach ($_SESSION['rutinler'] as $rKontrol) {
                if (($rKontrol['id'] ?? '') === $id) {
                    $sonrakiIdHedef = (string)($rKontrol['sonraki_rutin_id'] ?? '');
                    break;
                }
            }
            if ($sonrakiIdHedef !== '' && $sonrakiIdHedef !== $id) {
                foreach ($_SESSION['rutinler'] as $rSonraki) {
                    if (($rSonraki['id'] ?? '') === $sonrakiIdHedef && empty($rSonraki['bugun_tamamlandi'])) {
                        $yanit['zincir_sonraki'] = [
                            'id'     => (string)$rSonraki['id'],
                            'baslik' => (string)($rSonraki['baslik'] ?? ''),
                            'ikon'   => (string)($rSonraki['ikon'] ?? '📋'),
                        ];
                        break;
                    }
                }
            }
            $yanit['ozet'] = canliOzetOlustur();
        }

        if (!$bulundu) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Rutin bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        jsonYanit($yanit);
        return;

    // ========================================================
    // 4) RUTİN SERİ DONDURMA KALKANI KULLAN
    // ========================================================
    case 'rutin_dondur':
        $id = trim($_POST['rutin_id'] ?? '');
        $kalanKalkan = (int)($_SESSION['dondurma_hakki'] ?? 0);

        if ($kalanKalkan <= 0) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Dondurma kalkanı hakkınız kalmadı!',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $bulundu = false;
        $yanit = null;

        if ($id !== '' && isset($_SESSION['rutinler']) && is_array($_SESSION['rutinler'])) {
            foreach ($_SESSION['rutinler'] as &$rutin) {
                if (($rutin['id'] ?? '') === $id) {
                    $bulundu = true;
                    $_SESSION['dondurma_hakki'] = $kalanKalkan - 1;
                    $efektifBugun = efektifBugunTarihi();
                    $rutin['son_tamamlama'] = date('Y-m-d', strtotime($efektifBugun . ' -1 day'));
                    $rutin['donduruldu_bugun'] = $efektifBugun;

                    $yanit = [
                        'basarili'     => true,
                        'mesaj'        => 'Kalkan Aktif! "' . ($rutin['baslik'] ?? '') . '" serisi dondurularak korundu! Kalan Kalkan: ' . $_SESSION['dondurma_hakki'],
                        'mesaj_tur'    => 'bilgi',
                        'ses'          => 'basari',
                        'rutin_id'     => $id,
                        'kalan_kalkan' => (int)$_SESSION['dondurma_hakki'],
                        'ozet'         => canliOzetOlustur(),
                    ];
                    break;
                }
            }
            unset($rutin);
        }

        if (!$bulundu) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Rutin bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        jsonYanit($yanit);
        return;

    // ========================================================
    // 6D-2) SAYFA İÇİ MODAL İLE ALIŞKANLIK VEYA BIRAKMA SAYACI EKLE
    // ========================================================
    case 'rutin_ekle':
        $kayitTuru = trim((string)($_POST['kayit_turu'] ?? $_POST['tur'] ?? 'iyi'));
        if ($kayitTuru === 'birakma') {
            $hazirBirakma = yeniBirakmaHazirla($_POST);
            if (!empty($hazirBirakma['hata'])) {
                jsonYanit([
                    'basarili'  => false,
                    'mesaj'     => $hazirBirakma['hata'],
                    'mesaj_tur' => 'hata',
                    'ses'       => null,
                    'ozet'      => canliOzetOlustur(),
                ]);
                return;
            }
            $yeniBirakma = $hazirBirakma['birakma'];
            if (!isset($_SESSION['birakma_sayaclari']) || !is_array($_SESSION['birakma_sayaclari'])) {
                $_SESSION['birakma_sayaclari'] = [];
            }
            $_SESSION['birakma_sayaclari'][] = $yeniBirakma;

            jsonYanit([
                'basarili'   => true,
                'kayit_turu' => 'birakma',
                'mesaj'      => '"' . $yeniBirakma['baslik'] . '" bırakma sayacı başlatıldı!',
                'mesaj_tur'  => 'basari',
                'ses'        => 'basari',
                'birakma'    => $yeniBirakma,
                'kart_html'  => birakmaKartiHtmlOlustur($yeniBirakma),
                'ozet'       => canliOzetOlustur(),
            ]);
            return;
        }

        $hazirRutin = yeniRutinHazirla($_POST);
        if (!empty($hazirRutin['hata'])) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => $hazirRutin['hata'],
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $yeniRutin = $hazirRutin['rutin'];
        if (!isset($_SESSION['rutinler']) || !is_array($_SESSION['rutinler'])) {
            $_SESSION['rutinler'] = [];
        }
        $_SESSION['rutinler'][] = $yeniRutin;
        yetenekleriSenkronla();

        jsonYanit([
            'basarili'   => true,
            'kayit_turu' => 'iyi',
            'mesaj'      => '"' . $yeniRutin['baslik'] . '" alışkanlığı eklendi!',
            'mesaj_tur'  => 'basari',
            'ses'        => 'basari',
            'rutin'      => $yeniRutin,
            'kart_html'  => rutinSatirKartiHtmlOlustur($yeniRutin),
            'ozet'       => canliOzetOlustur(),
        ]);
        return;

    case 'birakma_ekle':
        $hazirBirakma = yeniBirakmaHazirla($_POST);
        if (!empty($hazirBirakma['hata'])) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => $hazirBirakma['hata'],
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }
        $yeniBirakma = $hazirBirakma['birakma'];
        if (!isset($_SESSION['birakma_sayaclari']) || !is_array($_SESSION['birakma_sayaclari'])) {
            $_SESSION['birakma_sayaclari'] = [];
        }
        $_SESSION['birakma_sayaclari'][] = $yeniBirakma;

        jsonYanit([
            'basarili'   => true,
            'kayit_turu' => 'birakma',
            'mesaj'      => '"' . $yeniBirakma['baslik'] . '" bırakma sayacı başlatıldı!',
            'mesaj_tur'  => 'basari',
            'ses'        => 'basari',
            'birakma'    => $yeniBirakma,
            'kart_html'  => birakmaKartiHtmlOlustur($yeniBirakma),
            'ozet'       => canliOzetOlustur(),
        ]);
        return;

    case 'birakma_boz':
        $bId = trim((string)($_POST['birakma_id'] ?? $_POST['id'] ?? ''));
        if ($bId === '' || !isset($_SESSION['birakma_sayaclari']) || !is_array($_SESSION['birakma_sayaclari'])) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Bırakma sayacı bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $bulundu = false;
        $yanit = null;
        $bugun = efektifBugunTarihi();
        foreach ($_SESSION['birakma_sayaclari'] as &$kayit) {
            if (($kayit['id'] ?? '') === $bId) {
                $bulundu = true;
                birakmaSayaciBozIsle($kayit, $bugun);
                $yanit = [
                    'basarili'     => true,
                    'mesaj'        => '"' . ($kayit['baslik'] ?? 'Sayaç') . '" sayacı sıfırlandı. Yeniden temiz bir başlangıç yapabilirsin!',
                    'mesaj_tur'    => 'bilgi',
                    'ses'          => null,
                    'birakma_id'   => $bId,
                    'temiz_gun'    => (int)$kayit['temiz_gun'],
                    'en_uzun_seri' => (int)$kayit['en_uzun_seri'],
                    'toplam_bozma' => (int)$kayit['toplam_bozma'],
                    'ozet'         => canliOzetOlustur(),
                ];
                break;
            }
        }
        unset($kayit);

        if (!$bulundu) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Bırakma sayacı bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        jsonYanit($yanit);
        return;

    case 'birakma_sil':
        $bId = trim((string)($_POST['birakma_id'] ?? $_POST['id'] ?? ''));
        if ($bId === '' || !isset($_SESSION['birakma_sayaclari']) || !is_array($_SESSION['birakma_sayaclari'])) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Silinecek bırakma sayacı bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $silindi = false;
        $silinenBaslik = '';
        foreach ($_SESSION['birakma_sayaclari'] as $idx => $kayit) {
            if (($kayit['id'] ?? '') === $bId) {
                $silinenBaslik = (string)($kayit['baslik'] ?? '');
                array_splice($_SESSION['birakma_sayaclari'], $idx, 1);
                $silindi = true;
                break;
            }
        }

        if (!$silindi) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Silinecek bırakma sayacı bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        jsonYanit([
            'basarili'   => true,
            'mesaj'      => '"' . $silinenBaslik . '" bırakma sayacı silindi.',
            'mesaj_tur'  => 'bilgi',
            'ses'        => null,
            'birakma_id' => $bId,
            'ozet'       => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 6E) RUTİN SİL (ÖZEL ONAY MODALI İÇİN AJAX)
    // ========================================================
    case 'rutin_sil':
        $id = trim($_POST['rutin_id'] ?? $_POST['id'] ?? '');
        if ($id === '' || !isset($_SESSION['rutinler']) || !is_array($_SESSION['rutinler'])) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Silinecek alışkanlık bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $silindi = false;
        $silinenBaslik = '';
        foreach ($_SESSION['rutinler'] as $index => $rutin) {
            if (($rutin['id'] ?? '') === $id) {
                $silinenBaslik = $rutin['baslik'] ?? '';
                array_splice($_SESSION['rutinler'], $index, 1);
                $silindi = true;
                break;
            }
        }
        if ($silindi) {
            foreach ($_SESSION['rutinler'] as &$kalanR) {
                if (($kalanR['sonraki_rutin_id'] ?? '') === $id) {
                    $kalanR['sonraki_rutin_id'] = '';
                }
            }
            unset($kalanR);
        }

        if (!$silindi) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Silinecek alışkanlık bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        jsonYanit([
            'basarili'  => true,
            'mesaj'     => '"' . $silinenBaslik . '" alışkanlığı silindi.',
            'mesaj_tur' => 'bilgi',
            'ses'       => null,
            'rutin_id'  => $id,
            'ozet'      => canliOzetOlustur(),
        ]);
        return;
}
