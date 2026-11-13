<?php
// ============================================================
// sil.php — Kayıt Silme Yöneticisi (POST/GET Destekli & PRG Uyumlu)
// ============================================================
session_start();
require_once 'functions.php';
varsayilanVerileriYukle();

// Varsayılan geri dönüş hedefi
$hedef = 'liste.php';

// Hem POST hem GET parametrelerini destekle (Ödevde POST zorunludur, ikisi de desteklenir)
$metot = $_SERVER['REQUEST_METHOD'];
$tur   = ($metot === 'POST') ? ($_POST['tur'] ?? 'gorev') : ($_GET['tur'] ?? 'gorev');
$id    = ($metot === 'POST') ? ($_POST['id'] ?? $_POST['gorev_id'] ?? $_POST['rutin_id'] ?? '') : ($_GET['id'] ?? '');
$donus = ($metot === 'POST') ? ($_POST['donus'] ?? '') : ($_GET['donus'] ?? '');

if (!empty($donus)) {
    $hedef = $donus;
} else {
    $hedef = ($tur === 'rutin') ? 'rutinler.php' : 'liste.php';
}

if (!empty($id)) {
    if ($tur === 'gorev') {
        $silindi = false;
        foreach ($_SESSION['gorevler'] as $index => $gorev) {
            if ($gorev['id'] === $id) {
                // Eğer tamamlanmış bir görevse kazanılan XP'yi toplamdan düş
                if ($gorev['durum'] === 'Tamamlandı' && !empty($gorev['xp'])) {
                    $_SESSION['toplam_xp'] = max(0, $_SESSION['toplam_xp'] - $gorev['xp']);
                }
                $silinenBaslik = $gorev['baslik'];
                array_splice($_SESSION['gorevler'], $index, 1);
                $silindi = true;
                break;
            }
        }

        if ($silindi) {
            $_SESSION['mesaj'] = '🗑️ "' . $silinenBaslik . '" başlıklı görev başarıyla silindi.';
            $_SESSION['mesaj_tur'] = 'bilgi';
        } else {
            $_SESSION['mesaj'] = '⚠️ Silinecek görev bulunamadı.';
            $_SESSION['mesaj_tur'] = 'hata';
        }

    } elseif ($tur === 'rutin') {
        $silindi = false;
        foreach ($_SESSION['rutinler'] as $index => $rutin) {
            if ($rutin['id'] === $id) {
                $silinenBaslik = $rutin['baslik'];
                array_splice($_SESSION['rutinler'], $index, 1);
                $silindi = true;
                break;
            }
        }

        if ($silindi) {
            $_SESSION['mesaj'] = '🗑️ "' . $silinenBaslik . '" rutini başarıyla silindi.';
            $_SESSION['mesaj_tur'] = 'bilgi';
        } else {
            $_SESSION['mesaj'] = '⚠️ Silinecek rutin bulunamadı.';
            $_SESSION['mesaj_tur'] = 'hata';
        }
    }
}

// PRG (Post-Redirect-Get) ile yönlendir
header("Location: $hedef");
exit;
