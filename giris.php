<?php
// ============================================================
// giris.php — Kullanıcı Giriş Ekranı & Tam Oturum İzolasyonu
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/inc/db.php';
require_once 'functions.php';

if (girisYapmisMi()) {
    header('Location: liste.php');
    exit;
}

$hata = '';
$kullaniciAdi = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $kullaniciAdi = trim((string)($_POST['kullanici_adi'] ?? ''));
    $parola       = (string)($_POST['parola'] ?? '');

    if (!csrfDogrula($_POST['csrf_token'] ?? '')) {
        if (!headers_sent()) {
            http_response_code(403);
        }
        $hata = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
    } elseif ($kullaniciAdi === '' || $parola === '') {
        $hata = 'Lütfen kullanıcı adı ve parola alanlarını doldurun.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT id, kullanici_adi, ad_soyad, parola_hash FROM kullanicilar WHERE kullanici_adi = ? LIMIT 1');
            $stmt->execute([$kullaniciAdi]);
            $hesap = $stmt->fetch() ?: null;

            if ($hesap && password_verify($parola, (string)$hesap['parola_hash'])) {
                // Kritik Oturum İzolasyonu: önceki hesaptan kalabilecek tüm oturum verilerini temizle
                $_SESSION = [];
                session_unset();
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }

                $_SESSION['kullanici_id']  = (int)$hesap['id'];
                $_SESSION['kullanici_adi'] = (string)$hesap['kullanici_adi'];
                $_SESSION['ad_soyad']      = (string)$hesap['ad_soyad'];
                $_SESSION['csrf_token']    = bin2hex(random_bytes(32));

                header('Location: liste.php');
                exit;
            }

            $hata = 'Kullanıcı adı veya parola hatalı.';
        } catch (PDOException $e) {
            $hata = 'Giriş sırasında bir veritabanı hatası oluştu. Lütfen tekrar deneyin.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap — QuestBoard</title>
    <link rel="stylesheet" href="<?php echo guvenliCikti(varlikUrl('assets/style.css')); ?>">
</head>
<body class="giris-sayfa">
    <script>
        (function() {
            var tema = localStorage.getItem('qb_tema') || 'acik';
            document.body.classList.add(tema === 'koyu' ? 'tema-koyu' : 'tema-acik');
        })();
    </script>

    <main class="giris-kapsayici">
        <section class="giris-kart" aria-labelledby="girisBaslik">
            <div class="giris-ust">
                <span class="navbar-logo" role="img" aria-label="QuestBoard">🧭</span>
                <h1 class="giris-marka" id="girisBaslik">QuestBoard</h1>
                <p class="giris-alt-baslik">Görev &amp; Rutin Takip Sistemine Giriş Yap</p>
            </div>

            <?php echo mesajGoster(); ?>

            <?php if ($hata !== ''): ?>
                <div class="bildirim bildirim-hata" role="alert">
                    <?php echo htmlspecialchars($hata, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="giris.php" class="giris-form" novalidate>
                <?php echo csrfAlaniHtml(); ?>

                <div class="form-grup">
                    <label for="kullanici_adi" class="form-etiket">Kullanıcı Adı</label>
                    <input type="text"
                           id="kullanici_adi"
                           name="kullanici_adi"
                           class="form-girdi"
                           value="<?php echo htmlspecialchars($kullaniciAdi, ENT_QUOTES, 'UTF-8'); ?>"
                           placeholder="Ör: kullanici1"
                           autocomplete="username"
                           maxlength="50"
                           required
                           autofocus>
                </div>

                <div class="form-grup">
                    <label for="parola" class="form-etiket">Parola</label>
                    <input type="password"
                           id="parola"
                           name="parola"
                           class="form-girdi"
                           placeholder="Parolanızı girin"
                           autocomplete="current-password"
                           required>
                </div>

                <button type="submit" class="buton buton-birincil giris-buton">
                    Giriş Yap
                </button>
            </form>

            <div class="giris-test-notu" aria-label="Test hesap bilgileri">
                <strong>Test Hesapları:</strong>
                <span><code>kullanici1</code> / <code>Quest2026!</code></span>
                <span><code>kullanici2</code> / <code>Board2026!</code></span>
            </div>
        </section>
    </main>

</body>
</html>
