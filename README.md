# 🧭 QuestBoard (`rutin_takip`)

> **İnternet Programcılığı I** — 5. Hafta Final Sürümü  
> **Teknolojiler:** PHP 8.x (Framework kullanılmamıştır), MySQL / MariaDB (PDO), HTML5, CSS3, Modüler JavaScript (AJAX & Web Audio API)  
> **Geliştirme Ortamı:** XAMPP (`C:\xampp\htdocs\rutin_takip`)

---

## 📌 1. Proje Özeti

**QuestBoard**, klasik yapılacaklar listesi yaklaşımını günlük alışkanlık takibi, Pomodoro odak oturumları, haftalık lig sıralaması ve elmas mağazasıyla birleştiren oyunlaştırılmış bir **Görev & Rutin Takip Sistemi**dir.

### 5. Hafta ile Tamamlanan Özellikler
- **Kullanıcı Kimlik Doğrulama (`inc/auth.php`, `giris.php`, `cikis.php`):**
  - `kullanicilar` tablosu üzerinde `password_hash(..., PASSWORD_DEFAULT)` ve `password_verify()` ile güvenli parola doğrulaması.
  - Tüm uygulama sayfalarında `girisZorunlu(false)` ve `ajax.php` üzerinde `girisZorunlu(true)` (HTTP `401` JSON) erişim kilidi.
  - Hesap değişiminde önceki hesaba ait rutin, elmas, rozet, ayar ve önbellek verilerinin karışmasını engelleyen tam `$_SESSION` izolasyonu (`session_unset()`, `session_regenerate_id(true)`, yeni CSRF token üretimi).
  - Yalnızca `POST` + geçerli `csrf_token` ile çalışan güvenli çıkış (`cikis.php`) ve çerez temizliği.
- **Sunucu Taraflı Kayıt Sahipliği (`kullanici_id`):**
  - `gorevler.kullanici_id` sütunu ve `fk_gorevler_kullanici` (`ON DELETE CASCADE`) yabancı anahtar ilişkisi.
  - Görev ekleme, listeleme, arama, filtreleme, sıralama, düzenleme (`duzenle.php`), silme (`sil.php`) ve tüm AJAX görev işlemlerinde (`inc/ajax/gorevler.php`, `inc/pomodoro.php`) `kullanici_id` yalnızca oturumdan (`aktifKullaniciId()`) okunur.
  - Başka bir kullanıcının görev kaydına yapılan düzenleme veya silme denemeleri sunucu tarafında reddedilir.
- **CSRF Koruması & Canlı Mod (`inc/config.php`):**
  - `GELISTIRICI_MODU` sabiti `false` olarak ayarlanmıştır.
  - Tüm `POST` formlarında (`csrfAlaniHtml()`) ve `ajax.php` isteklerinde `hash_equals()` tabanlı `csrfDogrula()` denetimi uygulanır.

---

## ⚙️ 2. XAMPP ile Sıfırdan Kurulum Adımları

1. **XAMPP Servislerini Başlatın:**
   - **XAMPP Control Panel** üzerinden **Apache** ve **MySQL** modüllerini **Start** ile başlatın.
2. **Proje Dizinini Kontrol Edin:**
   - Proje dosyalarının `C:\xampp\htdocs\rutin_takip` konumunda bulunduğundan emin olun.
3. **Veritabanını Oluşturun ve `kurulum.sql` Dosyasını İçe Aktarın:**
   - **Seçenek A (phpMyAdmin):**
     1. Tarayıcıda `http://localhost/phpmyadmin` adresini açın.
     2. **İçe Aktar (Import)** sekmesinden `C:\xampp\htdocs\rutin_takip\kurulum.sql` dosyasını seçip **Git (Go)** butonuna tıklayın (`questboard_db` veritabanı, `kullanicilar` ve `gorevler` tabloları otomatik oluşturulur).
   - **Seçenek B (Komut Satırı / CLI):**
     ```bat
     c:\xampp\mysql\bin\mysql.exe --default-character-set=utf8mb4 -u root < c:\xampp\htdocs\rutin_takip\kurulum.sql
     ```
4. **Veritabanı Bağlantı Ayarlarını Doğrulayın (`inc/db.php`):**
   ```php
   $dbHost      = 'localhost';
   $dbAdi       = 'questboard_db';
   $dbKullanici = 'root';
   $dbSifre     = '';
   ```
5. **Uygulamayı Açın:**
   - Tarayıcıda `http://localhost/rutin_takip/` adresine gidin. Oturum açılmadığı için sistem otomatik olarak `giris.php` ekranına yönlendirecektir.

---

## 🔐 3. Test Hesapları

Kurulum betiği (`kurulum.sql`) ile birlikte aşağıdaki iki hazır test hesabı ve örnek görev kayıtları oluşturulur:

| Kullanıcı Adı | Ad Soyad | Parola | Örnek Görev Sayısı |
| :--- | :--- | :--- | :---: |
| `kullanici1` | Test Kullanıcı 1 | `Quest2026!` | 4 |
| `kullanici2` | Test Kullanıcı 2 | `Board2026!` | 3 |

---

## 📂 4. Klasör ve Dosya Yapısı

```text
C:\xampp\htdocs\rutin_takip\
│
├── index.php             # Günlük kontrol paneli (Dashboard)
├── giris.php             # Kullanıcı giriş ekranı & oturum izolasyonu
├── cikis.php             # Güvenli POST + CSRF çıkış yöneticisi
├── liste.php             # Görev listesi, arama, filtreleme, sıralama & hızlı ekle
├── ekle.php              # Yeni görev / rutin ekleme formu
├── duzenle.php           # Kayıt sahipliği kontrollü görev düzenleme
├── sil.php               # POST + CSRF + sahiplik kontrollü silme
├── rutinler.php          # Günlük alışkanlıklar & bırakma sayaçları
├── pomodoro.php          # Sıkı Pomodoro odak modu & ses mikseri
├── istatistik.php        # Haftalık lig sıralaması
├── challenges.php        # Günlük challenge hedefleri & sandıklar
├── magaza.php            # Elmas mağazası & kişisel ödüller
├── profil.php            # Profil, envanter, yetenek ağacı & başarımlar
├── ayarlar.php           # Gece Kuşu modu, geri sayım & tema/ses tercihleri
├── ajax.php              # Merkezi POST + CSRF + Auth AJAX yönlendiricisi
├── functions.php         # Merkezi modül yükleyici
├── kurulum.sql           # Temiz veritabanı şeması ve 2 test hesabı
├── README.md             # Kurulum ve proje dokümantasyonu
├── TESTLER.md            # Doğrulama senaryoları ve test sonuçları
│
├── inc/
│   ├── config.php        # Sabitler (GELISTIRICI_MODU=false) & CSRF fonksiyonları
│   ├── auth.php          # girisYapmisMi, aktifKullaniciId, girisZorunlu, csrfAlaniHtml
│   ├── db.php            # PDO bağlantısı & kullanıcıya özel görev sorgusu
│   ├── veriler.php       # Oturum varsayılanları & canlı özet
│   ├── lig.php           # Haftalık lig motoru
│   ├── challenge.php     # Günlük challenge hesaplayıcı
│   ├── pomodoro.php      # Sıkı Pomodoro sunucu doğrulaması
│   ├── yardimcilar.php   # Yardımcı alt modül yükleyici
│   ├── ajax/             # Modüler AJAX işleyicileri
│   └── yardimcilar/      # Temel, oyunlaştırma, görevler, rutinler, bileşenler
│
├── includes/
│   ├── navbar.php        # Sol menü, mobil üst bar & aktif kullanıcı çıkış alanı
│   └── footer.php        # Sağ özet paneli & ortak alt bilgi
│
└── assets/
    ├── style.css         # Açık/Koyu tema & duyarlı arayüz stilleri
    ├── app.js            # AJAX ve arayüz etkileşimleri
    └── pomodoro.js       # Pomodoro zamanlayıcı ve ortam sesi mikseri
```
