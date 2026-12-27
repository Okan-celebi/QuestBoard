<?php
if (!defined('QB_AJAX_GIRIS')) {
    http_response_code(403);
    exit;
}

switch ($islem) {
    // ========================================================
    // 8) POMODORO BAŞLAT / İPTAL / TAMAMLA (SIKI MOD)
    // ========================================================
    case 'pomodoro_baslat':
        $sure = (isset($_POST['sure']) && $_POST['sure'] !== '') ? (int)$_POST['sure'] : POMODORO_VARSAYILAN_SURE;
        $etiket = trim($_POST['etiket'] ?? '');
        $gorevId = trim($_POST['gorev_id'] ?? '');
        $sonuc = pomodoroBaslatIslem($sure, $etiket, $gorevId);
        $sonuc['ozet'] = canliOzetOlustur();
        jsonYanit($sonuc);
        return;

    case 'pomodoro_iptal':
        $sebep = trim($_POST['sebep'] ?? 'kullanici');
        $sonuc = pomodoroIptalIslem($sebep);
        $sonuc['ozet'] = canliOzetOlustur();
        jsonYanit($sonuc);
        return;

    case 'pomodoro_tamamla':
        $sonuc = pomodoroTamamlaIslem();
        if (!empty($sonuc['odul_verildi'])) {
            $etiket = odulEtiketiOlustur($sonuc['kazanilan_puan'] ?? 0, $sonuc['kazanilan_elmas'] ?? 0);
            if (!empty($sonuc['kazanilan_jeton'])) {
                $etiket = ($etiket !== '' ? $etiket . ' • ' : '') . '+' . (int)$sonuc['kazanilan_jeton'] . ' 🪙';
            }
            $sonuc['odul_etiket'] = $etiket;
        }
        $sonuc['ozet'] = canliOzetOlustur();
        jsonYanit($sonuc);
        return;
}
