<?php
// ============================================================
// sil.php — Kayıt Silme Yöneticisi (Yalnızca POST & MySQL PDO)
// ============================================================
session_start();
require_once __DIR__ . '/inc/db.php';
require_once 'functions.php';
girisZorunlu(false);
varsayilanVerileriYukle();

// Yalnızca POST isteklerine izin ver; GET ile silme denemelerini reddet
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $_SESSION['mesaj'] = 'Güvenlik uyarısı: Silme işlemi yalnızca POST isteğiyle gerçekleştirilebilir. GET ile silme isteği reddedildi.';
    $_SESSION['mesaj_tur'] = 'hata';
    header('Location: liste.php');
    exit;
}

if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
    $_SESSION['mesaj'] = 'Güvenlik doğrulaması başarısız oldu. Silme işlemi reddedildi.';
    $_SESSION['mesaj_tur'] = 'hata';
    header('Location: liste.php');
    exit;
}

$tur   = trim((string)($_POST['tur'] ?? 'gorev'));
$donus = trim((string)($_POST['donus'] ?? ''));

$varsayilanHedef = ($tur === 'rutin' || $tur === 'birakma') ? 'rutinler.php' : 'liste.php';
$hedef = $varsayilanHedef;

if ($donus !== '' && strpos($donus, '://') === false && strpos($donus, '\\') === false && strpos($donus, '..') === false) {
    $yolKismi = strtok($donus, '?');
    if (in_array($yolKismi, ['liste.php', 'rutinler.php'], true)) {
        $hedef = $donus;
    }
}

if ($tur === 'gorev') {
    $hamId   = $_POST['id'] ?? $_POST['gorev_id'] ?? null;
    $gorevId = filter_var($hamId, FILTER_VALIDATE_INT);

    if ($gorevId === false || $gorevId <= 0) {
        $_SESSION['mesaj'] = 'Geçersiz görev numarası. Silinecek görev kaydı bulunamadı.';
        $_SESSION['mesaj_tur'] = 'hata';
    } else {
        try {
            $aktifUid = aktifKullaniciId();
            $secStmt = $pdo->prepare('SELECT * FROM gorevler WHERE id = ? AND kullanici_id = ?');
            $secStmt->execute([$gorevId, $aktifUid]);
            $mevcutGorev = $secStmt->fetch() ?: null;

            $stmt = $pdo->prepare('DELETE FROM gorevler WHERE id = ? AND kullanici_id = ?');
            $stmt->execute([$gorevId, $aktifUid]);

            if ($stmt->rowCount() === 0) {
                $_SESSION['mesaj'] = 'Silinecek görev kaydı bulunamadı veya bu işlem için yetkiniz yok.';
                $_SESSION['mesaj_tur'] = 'hata';
            } else {
                if ($mevcutGorev && ($mevcutGorev['durum'] ?? '') === 'Tamamlandı') {
                    gorevTamamlamaGeriAl($mevcutGorev, true);
                }
                $_SESSION['gorevler'] = gorevleriVeritabanindanGetir($pdo);
                $silinenBaslik = (string)($mevcutGorev['baslik'] ?? ('#' . $gorevId));
                $_SESSION['mesaj'] = '"' . $silinenBaslik . '" başlıklı görev başarıyla silindi.';
                $_SESSION['mesaj_tur'] = 'bilgi';
            }
        } catch (PDOException $e) {
            $_SESSION['mesaj'] = 'Görev silinirken bir veritabanı hatası oluştu.';
            $_SESSION['mesaj_tur'] = 'hata';
        }
    }
} elseif ($tur === 'rutin') {
    $id = trim((string)($_POST['id'] ?? $_POST['rutin_id'] ?? ''));
    if ($id === '' || !isset($_SESSION['rutinler']) || !is_array($_SESSION['rutinler'])) {
        $_SESSION['mesaj'] = 'Silinecek rutin bulunamadı.';
        $_SESSION['mesaj_tur'] = 'hata';
    } else {
        $silindi = false;
        $silinenBaslik = '';
        foreach ($_SESSION['rutinler'] as $index => $rutin) {
            if (($rutin['id'] ?? '') === $id) {
                $silinenBaslik = (string)($rutin['baslik'] ?? '');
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
            $_SESSION['mesaj'] = '"' . $silinenBaslik . '" rutini başarıyla silindi.';
            $_SESSION['mesaj_tur'] = 'bilgi';
        } else {
            $_SESSION['mesaj'] = 'Silinecek rutin bulunamadı.';
            $_SESSION['mesaj_tur'] = 'hata';
        }
    }
} elseif ($tur === 'birakma') {
    $id = trim((string)($_POST['id'] ?? $_POST['birakma_id'] ?? ''));
    if ($id === '' || !isset($_SESSION['birakma_sayaclari']) || !is_array($_SESSION['birakma_sayaclari'])) {
        $_SESSION['mesaj'] = 'Silinecek bırakma sayacı bulunamadı.';
        $_SESSION['mesaj_tur'] = 'hata';
    } else {
        $silindi = false;
        $silinenBaslik = '';
        foreach ($_SESSION['birakma_sayaclari'] as $index => $kayit) {
            if (($kayit['id'] ?? '') === $id) {
                $silinenBaslik = (string)($kayit['baslik'] ?? '');
                array_splice($_SESSION['birakma_sayaclari'], $index, 1);
                $silindi = true;
                break;
            }
        }
        if ($silindi) {
            $_SESSION['mesaj'] = '"' . $silinenBaslik . '" bırakma sayacı silindi.';
            $_SESSION['mesaj_tur'] = 'bilgi';
        } else {
            $_SESSION['mesaj'] = 'Silinecek bırakma sayacı bulunamadı.';
            $_SESSION['mesaj_tur'] = 'hata';
        }
    }
}

// PRG (Post-Redirect-Get) ile yönlendir
header("Location: $hedef");
exit;
