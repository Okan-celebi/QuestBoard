<?php
if (!defined('QB_AJAX_GIRIS')) {
    http_response_code(403);
    exit;
}

switch ($islem) {
    // ========================================================
    // 6) GÜNLÜK CHALLENGE ÖDÜL SANDIĞI AÇ
    // ========================================================
    case 'challenge_odul_al':
        $chId = trim($_POST['challenge_id'] ?? '');
        $challengesListe = gunlukChallengeDurumuGetir();
        $hedefCh = null;

        foreach ($challengesListe as $ch) {
            if ($ch['id'] === $chId) {
                $hedefCh = $ch;
                break;
            }
        }

        if (!$hedefCh) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Challenge bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        if (!empty($hedefCh['alindi'])) {
            jsonYanit([
                'basarili'     => false,
                'mesaj'        => 'Bu challenge ödülü bugün zaten alındı.',
                'mesaj_tur'    => 'bilgi',
                'ses'          => null,
                'challenge_id' => $chId,
                'ozet'         => canliOzetOlustur(),
            ]);
            return;
        }

        if (empty($hedefCh['tamamlandi'])) {
            jsonYanit([
                'basarili'     => false,
                'mesaj'        => 'Ödül sandığını açmak için hedefi tamamlamalısın.',
                'mesaj_tur'    => 'hata',
                'ses'          => null,
                'challenge_id' => $chId,
                'ozet'         => canliOzetOlustur(),
            ]);
            return;
        }

        $odul = (int)$hedefCh['odul_elmas'];
        $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + $odul;
        $_SESSION['challenge_alindi'][$chId] = true;

        jsonYanit([
            'basarili'     => true,
            'mesaj'        => '"' . $hedefCh['baslik'] . '" sandığı açıldı! +' . $odul . ' 💎 kazandın!',
            'mesaj_tur'    => 'basari',
            'ses'          => 'levelup',
            'odul_etiket'  => '+' . $odul . ' 💎',
            'challenge_id' => $chId,
            'ozet'         => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 6B) GÜNLÜK BÜYÜK SANDIK (3/3 BONUS +40 💎)
    // ========================================================
    case 'challenge_bonus_al':
        $bonusDurum = gunlukChallengeBonusDurumuGetir();
        if (!empty($bonusDurum['alindi'])) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Günlük Büyük Sandık bugün zaten açıldı.',
                'mesaj_tur' => 'bilgi',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }
        if (empty($bonusDurum['tamamlandi'])) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Büyük sandığı açmak için bugünün 3 challenge hedefini de tamamlamalısın.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $bonusElmas = (int)$bonusDurum['odul_elmas'];
        $_SESSION['elmas'] = (int)($_SESSION['elmas'] ?? 0) + $bonusElmas;
        $_SESSION['challenge_bonus_alindi'] = true;

        jsonYanit([
            'basarili'    => true,
            'mesaj'       => 'Günlük Büyük Sandık açıldı! +' . $bonusElmas . ' 💎 kazandın!',
            'mesaj_tur'   => 'basari',
            'ses'         => 'levelup',
            'odul_etiket' => '+' . $bonusElmas . ' 💎',
            'ozet'        => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 9) AYARLAR KAYDET (GECE KUŞU, GERİ SAYIM & ANAHTARLAR)
    // ========================================================
    case 'ayar_kaydet':
        if (!isset($_SESSION['ayarlar']) || !is_array($_SESSION['ayarlar'])) {
            $_SESSION['ayarlar'] = [
                'gun_sifirlama_saati'  => 0,
                'geri_sayim'           => ['baslik' => '', 'tarih' => ''],
                'rutin_vakit_gruplama' => false,
                'kapanis_notu_aktif'   => true,
            ];
        }

        $altIslem = trim((string)($_POST['alt_islem'] ?? ''));
        $mesaj = 'Ayarlar güncellendi.';
        $mesajTur = 'basari';

        if ($altIslem === 'anahtar_degistir' || isset($_POST['anahtar'])) {
            $anahtar = trim((string)($_POST['anahtar'] ?? ''));
            $izinliAnahtarlar = [
                'rutin_vakit_gruplama' => 'Alışkanlık vakit gruplaması',
                'kapanis_notu_aktif'   => 'Kapanış notu istemi',
            ];
            if (!isset($izinliAnahtarlar[$anahtar])) {
                jsonYanit([
                    'basarili'  => false,
                    'mesaj'     => 'Geçersiz ayar anahtarı.',
                    'mesaj_tur' => 'hata',
                    'ses'       => null,
                    'ozet'      => canliOzetOlustur(),
                ]);
                return;
            }
            $hamDeger = $_POST['deger'] ?? '0';
            $yeniDeger = in_array((string)$hamDeger, ['1', 'true', 'on'], true);
            $_SESSION['ayarlar'][$anahtar] = $yeniDeger;
            $mesaj = $izinliAnahtarlar[$anahtar] . ($yeniDeger ? ' açıldı.' : ' kapatıldı.');
            $mesajTur = 'basari';
        } else {
            if (array_key_exists('rutin_vakit_gruplama', $_POST)) {
                $_SESSION['ayarlar']['rutin_vakit_gruplama'] = in_array((string)$_POST['rutin_vakit_gruplama'], ['1', 'true', 'on'], true);
            }
            if (array_key_exists('kapanis_notu_aktif', $_POST)) {
                $_SESSION['ayarlar']['kapanis_notu_aktif'] = in_array((string)$_POST['kapanis_notu_aktif'], ['1', 'true', 'on'], true);
            }
        }

        if ($altIslem === 'geri_sayim_temizle' || !empty($_POST['geri_sayim_temizle'])) {
            $_SESSION['ayarlar']['geri_sayim'] = ['baslik' => '', 'tarih' => ''];
            $mesaj = 'Geri sayım hedefi temizlendi.';
            $mesajTur = 'bilgi';
        } elseif ($altIslem === 'geri_sayim_kaydet' || isset($_POST['geri_sayim_baslik']) || isset($_POST['geri_sayim_tarih'])) {
            $baslik = trim((string)($_POST['geri_sayim_baslik'] ?? ''));
            $tarih  = trim((string)($_POST['geri_sayim_tarih'] ?? ''));

            if ($baslik === '' && $tarih === '') {
                $_SESSION['ayarlar']['geri_sayim'] = ['baslik' => '', 'tarih' => ''];
                $mesaj = 'Geri sayım hedefi temizlendi.';
                $mesajTur = 'bilgi';
            } elseif (mb_strlen($baslik, 'UTF-8') < 2 || mb_strlen($baslik, 'UTF-8') > 60) {
                jsonYanit([
                    'basarili'  => false,
                    'mesaj'     => 'Geri sayım başlığı 2 ile 60 karakter arasında olmalıdır.',
                    'mesaj_tur' => 'hata',
                    'ses'       => null,
                    'ozet'      => canliOzetOlustur(),
                ]);
                return;
            } else {
                $parcalar = explode('-', $tarih);
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tarih) ||
                    count($parcalar) !== 3 ||
                    !checkdate((int)$parcalar[1], (int)$parcalar[2], (int)$parcalar[0])) {
                    jsonYanit([
                        'basarili'  => false,
                        'mesaj'     => 'Geçerli bir hedef tarih seçiniz.',
                        'mesaj_tur' => 'hata',
                        'ses'       => null,
                        'ozet'      => canliOzetOlustur(),
                    ]);
                    return;
                }
                $_SESSION['ayarlar']['geri_sayim'] = [
                    'baslik' => $baslik,
                    'tarih'  => $tarih,
                ];
                $mesaj = '"' . $baslik . '" geri sayımı kaydedildi!';
            }
        }

        if ($altIslem === 'gece_kusu' || isset($_POST['gun_sifirlama_saati'])) {
            $saatHam = trim((string)($_POST['gun_sifirlama_saati'] ?? '0'));
            if (!preg_match('/^[0-5]$/', $saatHam)) {
                jsonYanit([
                    'basarili'  => false,
                    'mesaj'     => 'Gün sıfırlama saati 00:00 ile 05:00 arasında olmalıdır.',
                    'mesaj_tur' => 'hata',
                    'ses'       => null,
                    'ozet'      => canliOzetOlustur(),
                ]);
                return;
            }
            $gkSonuc = geceKusuSaatiKaydet((int)$saatHam);
            if ($altIslem === 'gece_kusu') {
                $mesaj = $gkSonuc['mesaj'];
                $mesajTur = $gkSonuc['mesaj_tur'];
            }
        }

        $aktifSaat = (int)($_SESSION['ayarlar']['gun_sifirlama_saati'] ?? 0);
        $bekleyenSaat = $_SESSION['ayarlar']['bekleyen_gun_sifirlama_saati'] ?? null;
        $bekleyenTarih = (string)($_SESSION['ayarlar']['bekleyen_aktif_tarih'] ?? '');

        jsonYanit([
            'basarili'                => true,
            'mesaj'                   => $mesaj,
            'mesaj_tur'               => $mesajTur,
            'ses'                     => 'basari',
            'ayarlar'                 => $_SESSION['ayarlar'],
            'aktif_saat'              => $aktifSaat,
            'aktif_saat_metin'        => sprintf('%02d:00', $aktifSaat),
            'bekleyen_saat'           => $bekleyenSaat,
            'bekleyen_saat_metin'     => ($bekleyenSaat !== null) ? sprintf('%02d:00', (int)$bekleyenSaat) : '',
            'bekleyen_aktif_tarih'    => $bekleyenTarih,
            'bekleyen_aktif_tarih_tr' => tarihiFormatlaTR($bekleyenTarih),
            'efektif_bugun'           => efektifBugunTarihi(),
            'geri_sayim'              => geriSayimDurumuGetir(),
            'ozet'                    => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 12) YETENEK AĞACI: YENİ ALAN / KATEGORİ EKLE
    // ========================================================
    case 'kategori_ekle':
        $hamAd = trim((string)($_POST['kategori_adi'] ?? $_POST['kategori'] ?? $_POST['baslik'] ?? ''));
        $uzunluk = mb_strlen($hamAd, 'UTF-8');
        if ($hamAd === '' || $uzunluk < 2 || $uzunluk > 40) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Alan adı 2 ile 40 karakter arasında olmalıdır.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $mevcutlar = kategorileriGetir();
        foreach ($mevcutlar as $mKat) {
            if (mb_strtolower($mKat, 'UTF-8') === mb_strtolower($hamAd, 'UTF-8')) {
                jsonYanit([
                    'basarili'  => false,
                    'mesaj'     => '"' . $mKat . '" alanı zaten mevcut.',
                    'mesaj_tur' => 'bilgi',
                    'ses'       => null,
                    'ozet'      => canliOzetOlustur(),
                ]);
                return;
            }
        }

        if (!isset($_SESSION['ozel_kategoriler']) || !is_array($_SESSION['ozel_kategoriler'])) {
            $_SESSION['ozel_kategoriler'] = [];
        }
        $_SESSION['ozel_kategoriler'][] = $hamAd;
        yetenekleriSenkronla();
        $veri = $_SESSION['yetenekler'][$hamAd] ?? ['puan' => 0, 'tamamlanan' => 0, 'odak_dk' => 0];

        jsonYanit([
            'basarili'     => true,
            'mesaj'        => '"' . $hamAd . '" alanı Yetenek Ağacına eklendi (Sv. 1)!',
            'mesaj_tur'    => 'basari',
            'ses'          => 'basari',
            'kategori'     => $hamAd,
            'seviye_bilgi' => yetenekSeviyeHesapla((int)$veri['puan']),
            'kart_html'    => yetenekKartiHtmlOlustur($hamAd, $veri),
            'kategoriler'  => kategorileriGetir(),
            'ozet'         => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 15) KISA KAPANIŞ NOTU KAYDET
    // ========================================================
    case 'kapanis_notu_kaydet':
        $kaynak = trim((string)($_POST['kaynak'] ?? 'pomodoro'));
        $baslik = trim((string)($_POST['baslik'] ?? ''));
        $not = trim((string)($_POST['not'] ?? $_POST['kapanis_notu'] ?? ''));
        $sonuc = kapanisNotuKaydetIslem($kaynak, $baslik, $not);
        $sonuc['ozet'] = canliOzetOlustur();
        jsonYanit($sonuc);
        return;
}
