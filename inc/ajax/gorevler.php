<?php
if (!defined('QB_AJAX_GIRIS')) {
    http_response_code(403);
    exit;
}

switch ($islem) {
    // ========================================================
    // 1) GÖREV DURUMU DEĞİŞTİR / HIZLI TAMAMLA
    // ========================================================
    case 'gorev_tamamla':
    case 'gorev_durum':
        $gorevId = filter_var($_POST['gorev_id'] ?? null, FILTER_VALIDATE_INT);
        $yeniDurum = ($islem === 'gorev_tamamla')
            ? 'Tamamlandı'
            : ((isset($_POST['yeni_durum']) && $_POST['yeni_durum'] !== '') ? trim((string)$_POST['yeni_durum']) : null);
        $izinliDurumlar = ['Planlanan', 'Devam Ediyor', 'Tamamlandı', 'Ertelendi'];

        if ($gorevId === false || $gorevId <= 0) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Geçersiz görev numarası.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        try {
            $aktifUid = aktifKullaniciId();
            $secStmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = ? AND kullanici_id = ?');
            $secStmt->execute([$gorevId, $aktifUid]);
            $gorev = $secStmt->fetch() ?: null;
        } catch (PDOException $e) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev bilgisi alınırken bir veritabanı hatası oluştu.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        if ($gorev === null) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev kaydı bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $eskiDurum = (string)($gorev['durum'] ?? 'Planlanan');
        if ($yeniDurum === null) {
            $yeniDurum = ($eskiDurum === 'Tamamlandı') ? 'Planlanan' : 'Tamamlandı';
        }

        if (!in_array($yeniDurum, $izinliDurumlar, true)) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Geçersiz görev durumu seçildi.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $gorev['durum'] = $yeniDurum;
        $mesaj = 'Görev durumu "' . $yeniDurum . '" olarak güncellendi.';
        $mesajTur = 'bilgi';
        $ses = null;
        $odulVerildi = !empty($gorev['odul_verildi']);
        $kazanilanPuan = (int)($gorev['puan'] ?? 0);
        $kazanilanElmas = (int)($gorev['elmas'] ?? 0);

        if ($yeniDurum === 'Tamamlandı' && $eskiDurum !== 'Tamamlandı') {
            $sonuc = gorevTamamlamaIsle($gorev, false);
            $mesaj = $sonuc['mesaj'];
            $mesajTur = $sonuc['mesaj_tur'];
            $ses = $sonuc['ses'];
            $odulVerildi = $sonuc['odul_verildi'];
            $kazanilanPuan = $sonuc['kazanilan_puan'];
            $kazanilanElmas = $sonuc['kazanilan_elmas'];
        } elseif ($eskiDurum === 'Tamamlandı' && $yeniDurum !== 'Tamamlandı') {
            $iade = gorevTamamlamaGeriAl($gorev, false);
            $eskiPuan = $iade['eski_puan'];
            $eskiElmas = $iade['eski_elmas'];
            $odulVerildi = false;
            $kazanilanPuan = 0;
            $kazanilanElmas = 0;
            $mesaj = 'Görev durumu "' . $yeniDurum . '" olarak güncellendi (-' . $eskiPuan . ' Puan, -' . $eskiElmas . ' 💎).';
            $mesajTur = 'bilgi';
        }

        try {
            $guncelleStmt = $pdo->prepare(
                'UPDATE gorevler
                 SET durum = ?, puan = ?, elmas = ?, odul_verildi = ?, kanitli = ?, kanit_notu = ?, kanit_gorsel = ?, tamamlanma_tarihi = ?
                 WHERE id = ? AND kullanici_id = ?'
            );
            $guncelleStmt->execute([
                $gorev['durum'],
                (int)($gorev['puan'] ?? 0),
                (int)($gorev['elmas'] ?? 0),
                !empty($gorev['odul_verildi']) ? 1 : 0,
                !empty($gorev['kanitli']) ? 1 : 0,
                !empty($gorev['kanit_notu']) ? (string)$gorev['kanit_notu'] : null,
                !empty($gorev['kanit_gorsel']) ? (string)$gorev['kanit_gorsel'] : null,
                !empty($gorev['tamamlanma_tarihi']) ? (string)$gorev['tamamlanma_tarihi'] : null,
                $gorevId,
                $aktifUid,
            ]);
            $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($pdo);
            rozetKontrolEt($_SESSION);
        } catch (PDOException $e) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev durumu güncellenirken bir veritabanı hatası oluştu.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $kalanBekleme = ($gorev['durum'] !== 'Tamamlandı') ? gorevKalanBeklemeSuresi($gorev) : 0;
        $odulEtiket = $odulVerildi ? odulEtiketiOlustur($kazanilanPuan, $kazanilanElmas) : '';

        jsonYanit([
            'basarili'            => true,
            'mesaj'               => $mesaj,
            'mesaj_tur'           => $mesajTur,
            'ses'                 => $ses,
            'odul_etiket'         => $odulEtiket,
            'gorev_id'            => (string)$gorevId,
            'gorev_baslik'        => $gorev['baslik'] ?? '',
            'durum'               => $gorev['durum'],
            'tamamlandi'          => ($gorev['durum'] === 'Tamamlandı'),
            'durum_rozet_html'    => durumRozetiOlustur($gorev['durum']),
            'gorev_puan'          => (int)($gorev['puan'] ?? 0),
            'gorev_elmas'         => (int)($gorev['elmas'] ?? 0),
            'odul_verildi'        => $odulVerildi,
            'kazanilan_puan'      => $kazanilanPuan,
            'kazanilan_elmas'     => $kazanilanElmas,
            'kalan_bekleme'       => $kalanBekleme,
            'kalan_bekleme_metin' => ($kalanBekleme > 0) ? beklemeSuresiFormatla($kalanBekleme) : '',
            'kanitli'             => !empty($gorev['kanitli']),
            'kanit_notu'          => $gorev['kanit_notu'] ?? '',
            'kanit_gorsel'        => $gorev['kanit_gorsel'] ?? '',
            'ana_hedef'           => !empty($gorev['ana_hedef']),
            'odak_dakika'         => (int)($gorev['odak_dakika'] ?? 0),
            'gecikme_gun'         => ($gorev['durum'] !== 'Tamamlandı') ? gorevGecikmeGunSayisi($gorev) : 0,
            'ozet'                => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 2) GÖREV SİL
    // ========================================================
    case 'gorev_sil':
        $hamId = $_POST['gorev_id'] ?? $_POST['id'] ?? null;
        $gorevId = filter_var($hamId, FILTER_VALIDATE_INT);

        if ($gorevId === false || $gorevId <= 0) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Geçersiz görev numarası. Silinecek görev bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        try {
            $aktifUid = aktifKullaniciId();
            $secStmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = ? AND kullanici_id = ?');
            $secStmt->execute([$gorevId, $aktifUid]);
            $mevcutGorev = $secStmt->fetch() ?: null;

            $silStmt = $pdo->prepare('DELETE FROM gorevler WHERE id = ? AND kullanici_id = ?');
            $silStmt->execute([$gorevId, $aktifUid]);

            if ($silStmt->rowCount() === 0) {
                jsonYanit([
                    'basarili'  => false,
                    'mesaj'     => 'Silinecek görev kaydı bulunamadı.',
                    'mesaj_tur' => 'hata',
                    'ses'       => null,
                    'ozet'      => canliOzetOlustur(),
                ]);
                return;
            }

            if ($mevcutGorev && ($mevcutGorev['durum'] ?? '') === 'Tamamlandı') {
                gorevTamamlamaGeriAl($mevcutGorev, true);
            }
            $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($pdo);
            $silinenBaslik = (string)($mevcutGorev['baslik'] ?? ('#' . $gorevId));
        } catch (PDOException $e) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev silinirken bir veritabanı hatası oluştu.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        jsonYanit([
            'basarili'  => true,
            'mesaj'     => '"' . $silinenBaslik . '" başlıklı görev başarıyla silindi.',
            'mesaj_tur' => 'bilgi',
            'ses'       => null,
            'gorev_id'  => (string)$gorevId,
            'ozet'      => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 6D) TEK SATIR HIZLI GÖREV EKLE (OPSİYONEL SÜRE / ÖNCELİK / KATEGORİ)
    // ========================================================
    case 'gorev_hizli_ekle':
        $hazir = hizliGorevHazirla($_POST);
        if (!empty($hazir['hata'])) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => $hazir['hata'],
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $gorevVeri = $hazir['gorev'];
        try {
            $aktifUid = aktifKullaniciId();
            $stmt = $pdo->prepare(
                'INSERT INTO gorevler (kullanici_id, baslik, kategori, oncelik, durum, hedef_tarih, ana_hedef)
                 VALUES (:kullanici_id, :baslik, :kategori, :oncelik, :durum, :hedef_tarih, :ana_hedef)'
            );
            $stmt->execute([
                ':kullanici_id' => $aktifUid,
                ':baslik'       => $gorevVeri['baslik'],
                ':kategori'     => $gorevVeri['kategori'],
                ':oncelik'      => $gorevVeri['oncelik'],
                ':durum'        => $gorevVeri['durum'],
                ':hedef_tarih'  => ($gorevVeri['hedef_tarih'] !== '') ? $gorevVeri['hedef_tarih'] : null,
                ':ana_hedef'    => 0,
            ]);

            $yeniId = (int)$pdo->lastInsertId();
            $secStmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = :id AND kullanici_id = :kullanici_id');
            $secStmt->execute([':id' => $yeniId, ':kullanici_id' => $aktifUid]);
            $yeniGorev = $secStmt->fetch() ?: array_merge(['id' => $yeniId], $gorevVeri);
            $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($pdo);
        } catch (PDOException $e) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev kaydedilirken bir veritabanı hatası oluştu.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        jsonYanit([
            'basarili'      => true,
            'mesaj'         => '"' . $yeniGorev['baslik'] . '" hızlı eklendi!',
            'mesaj_tur'     => 'basari',
            'ses'           => 'basari',
            'gorev'         => $yeniGorev,
            'kalan_bekleme' => gorevKalanBeklemeSuresi($yeniGorev),
            'kart_html'     => gorevKartiHtmlOlustur($yeniGorev, 'liste.php'),
            'ozet'          => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 7) KANITLI GÖREV TAMAMLAMA (+%25 BONUS)
    // ========================================================
    case 'gorev_kanitli_tamamla':
        $gorevId = filter_var($_POST['gorev_id'] ?? null, FILTER_VALIDATE_INT);
        $kanitNotu = trim((string)($_POST['kanit_notu'] ?? ''));

        if ($gorevId === false || $gorevId <= 0) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Geçersiz görev numarası.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        try {
            $aktifUid = aktifKullaniciId();
            $secStmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = ? AND kullanici_id = ?');
            $secStmt->execute([$gorevId, $aktifUid]);
            $gorev = $secStmt->fetch() ?: null;
        } catch (PDOException $e) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev bilgisi alınırken bir veritabanı hatası oluştu.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        if ($gorev === null) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev kaydı bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        if (($gorev['durum'] ?? '') === 'Tamamlandı') {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Bu görev zaten tamamlanmış.',
                'mesaj_tur' => 'bilgi',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $kaydedilenGorsel = '';
        if (isset($_FILES['kanit_gorsel']) && ($_FILES['kanit_gorsel']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $dosya = $_FILES['kanit_gorsel'];
            if (($dosya['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                jsonYanit([
                    'basarili'  => false,
                    'mesaj'     => 'Görsel yüklenirken bir hata oluştu.',
                    'mesaj_tur' => 'hata',
                    'ses'       => null,
                    'ozet'      => canliOzetOlustur(),
                ]);
                return;
            }

            if ((int)($dosya['size'] ?? 0) > 3 * 1024 * 1024) {
                jsonYanit([
                    'basarili'  => false,
                    'mesaj'     => 'Görsel boyutu en fazla 3 MB olabilir.',
                    'mesaj_tur' => 'hata',
                    'ses'       => null,
                    'ozet'      => canliOzetOlustur(),
                ]);
                return;
            }

            $uzanti = strtolower(pathinfo((string)($dosya['name'] ?? ''), PATHINFO_EXTENSION));
            $izinliUzantilar = ['jpg', 'jpeg', 'png', 'webp'];
            $izinliMime = ['image/jpeg', 'image/png', 'image/webp'];

            $mime = '';
            if (function_exists('finfo_open') && !empty($dosya['tmp_name'])) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo) {
                    $mime = (string)finfo_file($finfo, $dosya['tmp_name']);
                    finfo_close($finfo);
                }
            }

            if (!in_array($uzanti, $izinliUzantilar, true) || ($mime !== '' && !in_array($mime, $izinliMime, true))) {
                jsonYanit([
                    'basarili'  => false,
                    'mesaj'     => 'Yalnızca JPG, PNG veya WEBP görselleri yüklenebilir.',
                    'mesaj_tur' => 'hata',
                    'ses'       => null,
                    'ozet'      => canliOzetOlustur(),
                ]);
                return;
            }

            $hedefKlasor = dirname(__DIR__, 2) . '/uploads/kanitlar';
            if (!is_dir($hedefKlasor)) {
                mkdir($hedefKlasor, 0755, true);
            }

            $dosyaAdi = 'kanit_' . bin2hex(random_bytes(8)) . '.' . $uzanti;
            $tamYol = $hedefKlasor . '/' . $dosyaAdi;
            if (!move_uploaded_file($dosya['tmp_name'], $tamYol)) {
                jsonYanit([
                    'basarili'  => false,
                    'mesaj'     => 'Kanıt görseli sunucuya kaydedilemedi.',
                    'mesaj_tur' => 'hata',
                    'ses'       => null,
                    'ozet'      => canliOzetOlustur(),
                ]);
                return;
            }
            $kaydedilenGorsel = 'uploads/kanitlar/' . $dosyaAdi;
        }

        if ($kanitNotu === '' && $kaydedilenGorsel === '') {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Kanıt için kısa bir not yazmalı veya fotoğraf yüklemelisin.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $kanitNotu = mb_substr($kanitNotu, 0, 500, 'UTF-8');
        $sonuc = gorevTamamlamaIsle($gorev, true, $kanitNotu, $kaydedilenGorsel);

        try {
            $guncelleStmt = $pdo->prepare(
                'UPDATE gorevler
                 SET durum = ?, puan = ?, elmas = ?, odul_verildi = ?, kanitli = ?, kanit_notu = ?, kanit_gorsel = ?, tamamlanma_tarihi = ?
                 WHERE id = ? AND kullanici_id = ?'
            );
            $guncelleStmt->execute([
                $gorev['durum'],
                (int)($gorev['puan'] ?? 0),
                (int)($gorev['elmas'] ?? 0),
                !empty($gorev['odul_verildi']) ? 1 : 0,
                1,
                ($kanitNotu !== '') ? $kanitNotu : null,
                ($kaydedilenGorsel !== '') ? $kaydedilenGorsel : null,
                !empty($gorev['tamamlanma_tarihi']) ? (string)$gorev['tamamlanma_tarihi'] : null,
                $gorevId,
                $aktifUid,
            ]);
            $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($pdo);
            rozetKontrolEt($_SESSION);
        } catch (PDOException $e) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Kanıtlı görev kaydedilirken bir veritabanı hatası oluştu.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $yanit = [
            'basarili'         => true,
            'mesaj'            => $sonuc['mesaj'],
            'mesaj_tur'        => $sonuc['mesaj_tur'],
            'ses'              => $sonuc['ses'],
            'odul_etiket'      => !empty($sonuc['odul_verildi']) ? odulEtiketiOlustur($sonuc['kazanilan_puan'], $sonuc['kazanilan_elmas']) : '',
            'gorev_id'         => (string)$gorevId,
            'gorev_baslik'     => $gorev['baslik'] ?? '',
            'durum'            => $gorev['durum'],
            'tamamlandi'       => true,
            'durum_rozet_html' => durumRozetiOlustur($gorev['durum']),
            'gorev_puan'       => (int)($gorev['puan'] ?? 0),
            'gorev_elmas'      => (int)($gorev['elmas'] ?? 0),
            'odul_verildi'     => $sonuc['odul_verildi'],
            'kazanilan_puan'   => $sonuc['kazanilan_puan'],
            'kazanilan_elmas'  => $sonuc['kazanilan_elmas'],
            'kalan_bekleme'    => 0,
            'kalan_bekleme_metin' => '',
            'kanitli'          => true,
            'kanit_notu'       => $kanitNotu,
            'kanit_gorsel'     => $kaydedilenGorsel,
            'ana_hedef'        => !empty($gorev['ana_hedef']),
            'odak_dakika'      => (int)($gorev['odak_dakika'] ?? 0),
            'gecikme_gun'      => 0,
            'ozet'             => canliOzetOlustur(),
        ];

        jsonYanit($yanit);
        return;

    // ========================================================
    // 10) KURBAĞAYI YE — GÜNÜN ANA HEDEFİNİ SEÇ
    // ========================================================
    case 'gorev_kurbaga_sec':
        $gorevId = filter_var($_POST['gorev_id'] ?? null, FILTER_VALIDATE_INT);
        if ($gorevId === false || $gorevId <= 0) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Geçersiz görev numarası.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        try {
            $aktifUid = aktifKullaniciId();
            $secStmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = ? AND kullanici_id = ?');
            $secStmt->execute([$gorevId, $aktifUid]);
            $gorev = $secStmt->fetch() ?: null;
        } catch (PDOException $e) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev bilgisi alınırken bir veritabanı hatası oluştu.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        if ($gorev === null) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev kaydı bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        if (($gorev['durum'] ?? '') === 'Tamamlandı') {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Tamamlanmış görev Ana Hedef olarak seçilemez.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $yeniAnaHedef = empty($gorev['ana_hedef']);

        try {
            $sifirlaStmt = $pdo->prepare('UPDATE gorevler SET ana_hedef = 0 WHERE kullanici_id = ? AND ana_hedef <> 0');
            $sifirlaStmt->execute([$aktifUid]);

            if ($yeniAnaHedef) {
                $guncelleStmt = $pdo->prepare('UPDATE gorevler SET ana_hedef = 1 WHERE id = ? AND kullanici_id = ?');
                $guncelleStmt->execute([$gorevId, $aktifUid]);
            }

            $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($pdo);
        } catch (PDOException $e) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Ana hedef güncellenirken bir veritabanı hatası oluştu.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $baslik = (string)($gorev['baslik'] ?? '');
        jsonYanit([
            'basarili'  => true,
            'gorev_id'  => (string)$gorevId,
            'ana_hedef' => $yeniAnaHedef,
            'mesaj'     => $yeniAnaHedef
                ? ('"' . $baslik . '" Günün Ana Hedefi seçildi! (+10 Puan ve +10 💎 bonus)')
                : ('"' . $baslik . '" için Ana Hedef işareti kaldırıldı.'),
            'mesaj_tur' => $yeniAnaHedef ? 'basari' : 'bilgi',
            'ses'       => $yeniAnaHedef ? 'basari' : null,
            'ozet'      => canliOzetOlustur(),
        ]);
        return;

    // ========================================================
    // 11) HIZLI ERTELE (YARINA ERTELE)
    // ========================================================
    case 'gorev_ertele':
        $gorevId = filter_var($_POST['gorev_id'] ?? null, FILTER_VALIDATE_INT);
        if ($gorevId === false || $gorevId <= 0) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Geçersiz görev numarası.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        try {
            $aktifUid = aktifKullaniciId();
            $secStmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = ? AND kullanici_id = ?');
            $secStmt->execute([$gorevId, $aktifUid]);
            $gorev = $secStmt->fetch() ?: null;
        } catch (PDOException $e) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev bilgisi alınırken bir veritabanı hatası oluştu.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        if ($gorev === null) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev kaydı bulunamadı.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        if (($gorev['durum'] ?? '') === 'Tamamlandı') {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Tamamlanmış görev ertelenemez.',
                'mesaj_tur' => 'bilgi',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $bugunTarih = efektifBugunTarihi();
        $yarinTarih = date('Y-m-d', strtotime($bugunTarih . ' +1 day'));

        try {
            $erteleStmt = $pdo->prepare('UPDATE gorevler SET hedef_tarih = ? WHERE id = ? AND kullanici_id = ?');
            $erteleStmt->execute([$yarinTarih, $gorevId, $aktifUid]);
            $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($pdo);
        } catch (PDOException $e) {
            jsonYanit([
                'basarili'  => false,
                'mesaj'     => 'Görev ertelenirken bir veritabanı hatası oluştu.',
                'mesaj_tur' => 'hata',
                'ses'       => null,
                'ozet'      => canliOzetOlustur(),
            ]);
            return;
        }

        $baslik = (string)($gorev['baslik'] ?? '');
        jsonYanit([
            'basarili'       => true,
            'mesaj'          => '"' . $baslik . '" yarına ertelendi.',
            'mesaj_tur'      => 'bilgi',
            'ses'            => null,
            'gorev_id'       => (string)$gorevId,
            'hedef_tarih'    => $yarinTarih,
            'hedef_tarih_tr' => date('d.m.Y', strtotime($yarinTarih)),
            'ozet'           => canliOzetOlustur(),
        ]);
        return;
}
