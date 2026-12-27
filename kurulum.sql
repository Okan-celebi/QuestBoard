-- QuestBoard (rutin_takip) - 5. Hafta Veritabanı Kurulumu

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS questboard_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

ALTER DATABASE questboard_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE questboard_db;

DROP TABLE IF EXISTS gorevler;
DROP TABLE IF EXISTS kullanicilar;

CREATE TABLE kullanicilar (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    kullanici_adi VARCHAR(50) NOT NULL UNIQUE,
    ad_soyad VARCHAR(100) NOT NULL,
    parola_hash VARCHAR(255) NOT NULL,
    olusturma_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gorevler (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT UNSIGNED NOT NULL,
    baslik VARCHAR(150) NOT NULL,
    kategori VARCHAR(50) NOT NULL DEFAULT 'Genel',
    oncelik VARCHAR(20) NOT NULL DEFAULT 'Orta',
    durum VARCHAR(30) NOT NULL DEFAULT 'Planlanan',
    hedef_tarih DATE NULL DEFAULT NULL,
    ana_hedef TINYINT(1) NOT NULL DEFAULT 0,
    odak_dakika INT UNSIGNED NOT NULL DEFAULT 0,
    puan INT UNSIGNED NOT NULL DEFAULT 0,
    elmas INT UNSIGNED NOT NULL DEFAULT 0,
    odul_verildi TINYINT(1) NOT NULL DEFAULT 0,
    kanitli TINYINT(1) NOT NULL DEFAULT 0,
    kanit_notu VARCHAR(500) NULL DEFAULT NULL,
    kanit_gorsel VARCHAR(255) NULL DEFAULT NULL,
    tamamlanma_tarihi DATE NULL DEFAULT NULL,
    olusturma_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_gorevler_kullanici (kullanici_id),
    CONSTRAINT fk_gorevler_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO kullanicilar (id, kullanici_adi, ad_soyad, parola_hash) VALUES
(1, 'kullanici1', 'Test Kullanıcı 1', '$2y$10$oaJRpYjvzvWV.WekLpo6yegvMS2ExnPkfu2WcXrDbIGcDCT8qus1W'),
(2, 'kullanici2', 'Test Kullanıcı 2', '$2y$10$J.Y/GcLPptlxaQs17xlwoetNW7BR3sNpX70YJVVoXqFuhQ3uKUkgS');

INSERT INTO gorevler (
    kullanici_id,
    baslik,
    kategori,
    oncelik,
    durum,
    hedef_tarih,
    ana_hedef,
    odak_dakika,
    puan,
    elmas,
    odul_verildi,
    tamamlanma_tarihi,
    olusturma_tarihi
) VALUES
(
    1,
    'PHP ve MySQL PDO Bağlantısını Kur',
    'Eğitim',
    'Yüksek',
    'Devam Ediyor',
    '2026-12-28',
    1,
    20,
    0,
    0,
    0,
    NULL,
    '2026-12-20 10:00:00'
),
(
    1,
    'Veritabanı ER Diyagramını Gözden Geçir',
    'Eğitim',
    'Orta',
    'Planlanan',
    '2026-12-30',
    0,
    0,
    0,
    0,
    0,
    NULL,
    '2026-12-20 10:05:00'
),
(
    1,
    '30 Dakika Tempolu Yürüyüş Yap',
    'Sağlık',
    'Düşük',
    'Planlanan',
    '2026-12-29',
    0,
    0,
    0,
    0,
    0,
    NULL,
    '2026-12-20 10:10:00'
),
(
    1,
    'Haftalık Çalışma Planını Hazırla',
    'Kişisel Gelişim',
    'Orta',
    'Tamamlandı',
    '2026-12-26',
    0,
    20,
    20,
    15,
    1,
    '2026-12-26',
    '2026-12-20 10:15:00'
),
(
    2,
    'Algoritma Notlarını Tekrar Et',
    'Eğitim',
    'Yüksek',
    'Planlanan',
    '2026-12-28',
    1,
    0,
    0,
    0,
    0,
    NULL,
    '2026-12-20 10:20:00'
),
(
    2,
    'Akşam Esneme ve Koşu Antrenmanı',
    'Spor',
    'Orta',
    'Devam Ediyor',
    '2026-12-29',
    0,
    15,
    0,
    0,
    0,
    NULL,
    '2026-12-20 10:25:00'
),
(
    2,
    'Fotoğrafçılık Albümünü Düzenle',
    'Hobi',
    'Düşük',
    'Tamamlandı',
    '2026-12-25',
    0,
    0,
    20,
    15,
    1,
    '2026-12-25',
    '2026-12-20 10:30:00'
);

-- Kontrol sorguları:
-- SELECT id, kullanici_adi, ad_soyad FROM kullanicilar;
-- SELECT id, kullanici_id, baslik, kategori, durum FROM gorevler;
