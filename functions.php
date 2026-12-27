<?php
// ============================================================
// functions.php — Merkezi Modül Yükleyici
// Tüm mevcut sayfalardaki require_once 'functions.php'; çağrıları
// bu dosya üzerinden inc/ altındaki modülleri sırasıyla yükler.
// ============================================================

require_once __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/yardimcilar.php';
require_once __DIR__ . '/inc/lig.php';
require_once __DIR__ . '/inc/challenge.php';
require_once __DIR__ . '/inc/pomodoro.php';
require_once __DIR__ . '/inc/veriler.php';
