<?php
if (!defined('QB_AJAX_GIRIS')) {
    http_response_code(403);
    exit;
}

switch ($islem) {
    // ========================================================
    // 5) MAĞAZA SATIN AL
    // ========================================================
    case 'magaza_satin_al':
        $urun = trim($_POST['urun'] ?? '');
        $elmas = (int)($_SESSION['elmas'] ?? 0);
        $dondurmaHakki = (int)($_SESSION['dondurma_hakki'] ?? 0);
        $canlar = (int)($_SESSION['canlar'] ?? 5);
        $xpBoostKalan = (int)($_SESSION['xp_boost_kalan'] ?? 0);
        $ustaUnvani = !empty($_SESSION['usta_unvani']);

        $basarili = false;
        $mesaj = '';
        $mesajTur = 'hata';
        $ses = null;

        switch ($urun) {
            case 'kalkan':
                $fiyat = 50;
                if ($dondurmaHakki >= 5) {
                    $mesaj = 'Seri Dondurma Kalkanı zaten maksimum kapasitede (5/5).';
                } elseif ($elmas < $fiyat) {
                    $mesaj = 'Yetersiz elmas! Seri Dondurma Kalkanı için ' . $fiyat . ' 💎 gerekiyor (Mevcut: ' . $elmas . ' 💎).';
                } else {
                    $_SESSION['elmas'] = $elmas - $fiyat;
                    $_SESSION['dondurma_hakki'] = $dondurmaHakki + 1;
                    $basarili = true;
                    $mesaj = 'Seri Dondurma Kalkanı satın alındı! Toplam Kalkan: ' . $_SESSION['dondurma_hakki'] . '/5';
                    $mesajTur = 'basari';
                    $ses = 'basari';
                }
                break;

            case 'can':
                $fiyat = 40;
                if ($canlar >= 5) {
                    $mesaj = 'Canların zaten dolu (5/5).';
                } elseif ($elmas < $fiyat) {
                    $mesaj = 'Yetersiz elmas! Tam Can Yenileme için ' . $fiyat . ' 💎 gerekiyor (Mevcut: ' . $elmas . ' 💎).';
                } else {
                    $_SESSION['elmas'] = $elmas - $fiyat;
                    $_SESSION['canlar'] = 5;
                    $basarili = true;
                    $mesaj = 'Canların tamamen yenilendi! Mevcut Can: 5/5';
                    $mesajTur = 'basari';
                    $ses = 'basari';
                }
                break;

            case 'xp_boost':
                $fiyat = 80;
                if ($elmas < $fiyat) {
                    $mesaj = 'Yetersiz elmas! 2x Puan İksiri için ' . $fiyat . ' 💎 gerekiyor (Mevcut: ' . $elmas . ' 💎).';
                } else {
                    $_SESSION['elmas'] = $elmas - $fiyat;
                    if (!isset($_SESSION['envanter']) || !is_array($_SESSION['envanter'])) {
                        $_SESSION['envanter'] = ['iksir_2x' => 0];
                    }
                    $_SESSION['envanter']['iksir_2x'] = (int)($_SESSION['envanter']['iksir_2x'] ?? 0) + 1;
                    $basarili = true;
                    $mesaj = '2x Puan İksiri envanterine eklendi! Profil sayfasından istediğin zaman aktifleştirebilirsin.';
                    $mesajTur = 'basari';
                    $ses = 'basari';
                }
                break;

            case 'usta_unvani':
                $fiyat = 150;
                if ($ustaUnvani) {
                    $mesaj = 'Usta Çerçevesi & Unvanına zaten sahipsin.';
                    $mesajTur = 'bilgi';
                } elseif ($elmas < $fiyat) {
                    $mesaj = 'Yetersiz elmas! Usta Çerçevesi & Unvanı için ' . $fiyat . ' 💎 gerekiyor (Mevcut: ' . $elmas . ' 💎).';
                } else {
                    $_SESSION['elmas'] = $elmas - $fiyat;
                    $_SESSION['usta_unvani'] = true;
                    $basarili = true;
                    $mesaj = 'Tebrikler! Usta Çerçevesi & Unvanı açıldı!';
                    $mesajTur = 'basari';
                    $ses = 'levelup';
                }
                break;

            default:
                $mesaj = 'Geçersiz mağaza ürünü seçildi.';
                break;
        }

        jsonYanit([
            'basarili'  => $basarili,
            'mesaj'     => $mesaj,
            'mesaj_tur' => $mesajTur,
            'ses'       => $ses,
            'urun'      => $urun,
            'ozet'      => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 6C) ENVANTERDEN 2x PUAN İKSİRİ AKTİFLEŞTİR
    // ========================================================
    case 'iksir_aktiflestir':
        if (!isset($_SESSION['envanter']) || !is_array($_SESSION['envanter'])) {
            $_SESSION['envanter'] = ['iksir_2x' => 0];
        }
        $adet = (int)($_SESSION['envanter']['iksir_2x'] ?? 0);
        if ($adet < 1) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Envanterinde aktif edilecek 2x Puan İksiri bulunmuyor.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $_SESSION['envanter']['iksir_2x'] = $adet - 1;
        $_SESSION['xp_boost_kalan'] = (int)($_SESSION['xp_boost_kalan'] ?? 0) + 3;

        jsonYanit([
            'basarili'    => true,
            'mesaj'       => '2x Puan İksiri aktifleştirildi! Sonraki ' . $_SESSION['xp_boost_kalan'] . ' tamamlamada 2x Lig Puanı kazanacaksın.',
            'mesaj_tur'   => 'basari',
            'ses'         => 'levelup',
            'odul_etiket' => '2x Boost (+3 Hak)',
            'ozet'        => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 11) KİŞİSEL MAĞAZA ÖDÜLÜ EKLE / AL / SİL
    // ========================================================
    case 'kisisel_odul_ekle':
        $baslik = trim((string)($_POST['baslik'] ?? ''));
        $fiyatHam = trim((string)($_POST['fiyat'] ?? ''));

        $uzunluk = mb_strlen($baslik, 'UTF-8');
        if ($baslik === '' || $uzunluk < 2 || $uzunluk > 80) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Ödül adı 2 ile 80 karakter arasında olmalıdır.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        if (!ctype_digit($fiyatHam) || (int)$fiyatHam < 1 || (int)$fiyatHam > 10000) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Elmas bedeli 1 ile 10000 arasında bir tam sayı olmalıdır.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $yeniOdul = [
            'id'       => uniqid('ko_'),
            'baslik'   => $baslik,
            'fiyat'    => (int)$fiyatHam,
            'kullanim' => 0,
        ];
        if (!isset($_SESSION['kisisel_oduller']) || !is_array($_SESSION['kisisel_oduller'])) {
            $_SESSION['kisisel_oduller'] = [];
        }
        $_SESSION['kisisel_oduller'][] = $yeniOdul;

        $mevcutElmas = (int)($_SESSION['elmas'] ?? 0);
        jsonYanit([
            'basarili'  => true,
            'mesaj'     => '"' . $baslik . '" (' . $yeniOdul['fiyat'] . ' 💎) kişisel ödüllerine eklendi!',
            'mesaj_tur' => 'basari',
            'ses'       => 'basari',
            'odul'      => $yeniOdul,
            'kart_html' => kisiselOdulKartiHtmlOlustur($yeniOdul, $mevcutElmas),
            'ozet'      => canliOzetOlustur(),
        ]);
        return;

    case 'kisisel_odul_al':
        $odulId = trim((string)($_POST['odul_id'] ?? ''));
        if ($odulId === '' || !isset($_SESSION['kisisel_oduller']) || !is_array($_SESSION['kisisel_oduller'])) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Kişisel ödül bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $bulundu = false;
        $yanit = null;

        foreach ($_SESSION['kisisel_oduller'] as &$odul) {
            if (($odul['id'] ?? '') === $odulId) {
                $bulundu = true;
                $fiyat = max(1, (int)($odul['fiyat'] ?? 1));
                $mevcutElmas = (int)($_SESSION['elmas'] ?? 0);

                if ($mevcutElmas < $fiyat) {
                    $yanit = [
                        'basarili'  => false,
                        'mesaj'     => 'Yetersiz elmas! "' . ($odul['baslik'] ?? 'Ödül') . '" için ' . $fiyat . ' 💎 gerekiyor (Mevcut: ' . $mevcutElmas . ' 💎).',
                        'mesaj_tur' => 'hata',
                        'ses'       => null,
                        'odul_id'   => $odulId,
                        'ozet'      => canliOzetOlustur(),
                    ];
                    break;
                }

                $_SESSION['elmas'] = $mevcutElmas - $fiyat;
                $odul['kullanim'] = (int)($odul['kullanim'] ?? 0) + 1;

                $yanit = [
                    'basarili'    => true,
                    'mesaj'       => '"' . ($odul['baslik'] ?? 'Ödül') . '" ödülünü aldın! Keyfini çıkar (-' . $fiyat . ' 💎).',
                    'mesaj_tur'   => 'basari',
                    'ses'         => 'levelup',
                    'odul_etiket' => '-' . $fiyat . ' 💎',
                    'odul_id'     => $odulId,
                    'fiyat'       => $fiyat,
                    'kullanim'    => $odul['kullanim'],
                    'ozet'        => canliOzetOlustur(),
                ];
                break;
            }
        }
        unset($odul);

        if (!$bulundu) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Kişisel ödül bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        jsonYanit($yanit);
        return;

    case 'kisisel_odul_sil':
        $odulId = trim((string)($_POST['odul_id'] ?? $_POST['id'] ?? ''));
        if ($odulId === '' || !isset($_SESSION['kisisel_oduller']) || !is_array($_SESSION['kisisel_oduller'])) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Silinecek kişisel ödül bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $silindi = false;
        $silinenAd = '';
        foreach ($_SESSION['kisisel_oduller'] as $idx => $odul) {
            if (($odul['id'] ?? '') === $odulId) {
                $silinenAd = (string)($odul['baslik'] ?? '');
                array_splice($_SESSION['kisisel_oduller'], $idx, 1);
                $silindi = true;
                break;
            }
        }

        if (!$silindi) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Silinecek kişisel ödül bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        jsonYanit([
            'basarili'  => true,
            'mesaj'     => '"' . $silinenAd . '" kişisel ödülü silindi.',
            'mesaj_tur' => 'bilgi',
            'ses'       => null,
            'odul_id'   => $odulId,
            'ozet'      => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 13) ODAK JETONU BOZDUR (1 🪙 -> +20 💎)
    // ========================================================
    case 'jeton_bozdur':
        if (!isset($_SESSION['kullanici']) || !is_array($_SESSION['kullanici'])) {
            $_SESSION['kullanici'] = ['odak_jetonu' => 0];
        }
        $jeton = max(0, (int)($_SESSION['kullanici']['odak_jetonu'] ?? 0));
        if ($jeton < 1) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Bozdurmak için en az 1 🪙 Odak Jetonu gerekiyor.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $_SESSION['kullanici']['odak_jetonu'] = $jeton - 1;
        $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + 20;

        jsonYanit([
            'basarili'    => true,
            'mesaj'       => '1 🪙 Odak Jetonu bozduruldu! +20 💎 Elmas kazandın.',
            'mesaj_tur'   => 'basari',
            'ses'         => 'basari',
            'odul_etiket' => '+20 💎',
            'ozet'        => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 14) SÜRPRİZ SANDIK AÇ (3 🪙 VEYA 100 💎)
    // ========================================================
    case 'surpriz_kutu_ac':
        $odemeTuru = trim((string)($_POST['odeme_turu'] ?? 'jeton'));
        $sonuc = surprizSandikAcIslem($odemeTuru);
        $sonuc['ozet'] = canliOzetOlustur();
        jsonYanit($sonuc);
        return;
}
