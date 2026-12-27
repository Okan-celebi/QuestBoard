# QuestBoard — Görev ve Rutin Takip Sistemi

**QuestBoard** (`rutin_takip`), günlük görev yönetimini, alışkanlık/rutin takibini ve Pomodoro odak oturumlarını **Puan & Elmas** ekonomisiyle birleştiren oyunlaştırılmış bir verimlilik uygulamasıdır. Çerçeve (framework) kullanılmadan saf **PHP 8.x**, **MySQL / PDO** ve modüler **Vanilla JavaScript** ile çok kullanıcılı, güvenli ve duyarlı bir web arayüzü olarak geliştirilmiştir.

![PHP 8.x](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL / PDO](https://img.shields.io/badge/MySQL%20%2F%20PDO-InnoDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Vanilla JS](https://img.shields.io/badge/Vanilla%20JS-Mod%C3%BCler%20AJAX-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![CSRF & Session Security](https://img.shields.io/badge/CSRF%20%26%20Session-Security-2EA44F?style=for-the-badge&logo=shield&logoColor=white)
![Responsive & Dark Mode](https://img.shields.io/badge/Responsive%20%26-Dark%20Mode-1F2937?style=for-the-badge)

---

## Öne Çıkan Özellikler

### Görev Yönetimi & Arama
- **MySQL PDO ile Tam CRUD:** Görev ekleme (`ekle.php`), listeleme (`liste.php`), düzenleme (`duzenle.php`) ve `POST` tabanlı güvenli silme (`sil.php`) işlemleri.
- **Dinamik Arama & Birleşik Filtreleme:** Dinamik `WHERE` / `LIKE` kelime araması ile birlikte çalışabilen durum (`Planlanan`, `Devam Ediyor`, `Tamamlandı`) ve kategori filtreleri.
- **Beyaz Listeli 2 Yönlü Sıralama:** İzin verilen sütunlar üzerinden `Tarih ↑/↓` ve `ID ↑/↓` yönlerinde güvenli sıralama.
- **Eisenhower Matrisi Görünümü:** Görevleri aciliyet ve önem eksenlerine göre önceliklendiren matris görünümü.

### Hızlı Aksiyonlar
- **Hızlı Temizlik Modu (Speed Run):** Bekleyen görevleri *Kolaydan Zora*, *Zordan Kolaya* veya *Rastgele* kuyruk düzeniyle tek ekranda işleme alma; *Tamamla*, *Yarına Ertele*, *Atla* ve *Sil* hızlı aksiyonları.
- **Sesli Görev Ekleme:** Web Speech API (`tr-TR`) desteğiyle konuşarak doğrudan görev başlığı oluşturma.

### Odaklanma & Rutinler
- **Sıkı Pomodoro Modu (`pomodoro.php`):** Sunucu tarafında süre ve günlük ödül limiti doğrulamalı odaklanma oturumları.
- **6 Kanallı Stereo Ortam Sesi Mikseri:** Web Audio API ile tarayıcı içinde üretilen 6 kanallı stereo ortam sesi mikseri ve `localStorage` üzerinden ses tercihi kalıcılığı.
- **Günlük Rutinler & Bırakma Sayaçları (`rutinler.php`):** Günlük alışkanlık serileri (streak) ve olumsuz alışkanlıklar için bırakma sayaçları.

### Oyunlaştırma & Arayüz
- **Puan & Elmas Ekonomisi:** Tamamlanan görev, rutin ve odak oturumlarından **Puan** ve **Elmas** kazanımı.
- **Haftalık Lig & Günlük Challenge:** Haftalık lig sıralaması (`istatistik.php`), günlük hedefler ve ödül sandıkları (`challenges.php`).
- **Elmas Mağazası, Profil & Başarımlar:** Kazanılan elmaslarla kişisel ödüllerin açıldığı mağaza (`magaza.php`), yetenek ağacı ve envanter yönetimi (`profil.php`) ile başarım rozetleri (`basarimlar.php`).
- **Tema & Duyarlı Tasarım:** Açık/Koyu tema desteği (`ayarlar.php`) ve masaüstü/mobil uyumlu arayüz kabuğu (`assets/style.css`).

---

## Mimari ve Güvenlik

- **Modüler AJAX Yönlendirici (`ajax.php` → `inc/ajax/*`):** Tüm istemci-sunucu etkileşimleri tek merkezden (`ajax.php`) yönlendirilir; `inc/ajax/` altındaki modüllere doğrudan HTTP erişimi `403 Forbidden` ile engellenir, oturumsuz AJAX çağrıları `401 Unauthorized` JSON yanıtı döndürür.
- **SQL Injection Koruması:** `PDO::ATTR_EMULATE_PREPARES => false` ayarı ile gerçek hazırlanan sorgular (prepared statements) kullanılır; sıralama ölçütleri (`ORDER BY`) yalnızca beyaz listedeki (whitelist) güvenli ifadelerden seçilir.
- **Parola Güvenliği:** Kullanıcı parolaları `password_hash(..., PASSWORD_DEFAULT)` ile özetlenir ve giriş sırasında `password_verify()` ile doğrulanır.
- **Oturum Zorunluluğu & İzolasyon (`inc/auth.php`):** Tüm uygulama sayfaları `girisZorunlu()` denetimiyle korunur. Hesap değişiminde önceki hesaba ait oturum verilerinin taşınmasını önlemek için `session_unset()` ve `session_regenerate_id(true)` ile tam oturum izolasyonu sağlanır.
- **Sunucu Taraflı Kayıt Sahipliği:** Görev okuma, güncelleme ve silme sorgularında `WHERE ... AND kullanici_id = ?` kısıtı uygulanır; `kullanici_id` değeri formdan veya istemciden değil yalnızca aktif oturumdan (`aktifKullaniciId()`) alınır.
- **CSRF Koruması, XSS Kaçışı & Canlı Mod:** Tüm `POST` formlarında ve AJAX isteklerinde `hash_equals()` tabanlı `csrfDogrula()` kontrolü uygulanır; HTML çıktıları `htmlspecialchars()` ile kaçışlanır ve `inc/config.php` içinde `GELISTIRICI_MODU = false` olarak yapılandırılmıştır.

---

## Proje Klasör Yapısı

```text
rutin_takip/
├── index.php                  # Günlük kontrol paneli (Dashboard)
├── giris.php                  # Kullanıcı giriş ekranı ve oturum izolasyonu
├── cikis.php                  # POST + CSRF doğrulamalı güvenli çıkış yöneticisi
├── liste.php                  # Görev listesi, arama, filtreleme, sıralama ve Speed Run
├── ekle.php                   # Yeni görev ve sesli görev ekleme ekranı
├── duzenle.php                # Kayıt sahipliği kontrollü görev düzenleme formu
├── sil.php                    # POST + CSRF + sahiplik kontrollü görev silme uç noktası
├── rutinler.php               # Günlük rutinler, seriler ve bırakma sayaçları
├── pomodoro.php               # Sıkı Pomodoro zamanlayıcısı ve 6 kanallı ses mikseri
├── istatistik.php             # Haftalık lig sıralaması ve istatistik görünümü
├── challenges.php             # Günlük challenge hedefleri ve ödül sandıkları
├── magaza.php                 # Elmas mağazası ve kişisel ödül yönetimi
├── profil.php                 # Kullanıcı profili, envanter ve yetenek ağacı
├── basarimlar.php             # Kazanılan ve kilitli başarım rozetleri sayfası
├── ayarlar.php                # Tema, ses ve sistem tercihleri sayfası
├── ajax.php                   # Merkezi POST + CSRF + Auth AJAX yönlendiricisi
├── functions.php              # Çekirdek modül ve yardımcı yükleyicisi
├── kurulum.sql                # Veritabanı şeması, yabancı anahtar ve test kayıtları
├── README.md                  # Proje ve kurulum dokümantasyonu
├── TESTLER.md                 # Doğrulama senaryoları ve test raporu
│
├── inc/                       # Sunucu tarafı iş mantığı ve güvenlik katmanı
│   ├── config.php             # Sabitler (GELISTIRICI_MODU=false) ve CSRF yardımcıları
│   ├── auth.php               # Oturum denetimi, aktif kullanıcı ve gizli CSRF alanı
│   ├── db.php                 # MySQL PDO bağlantısı ve kullanıcıya özel görev sorgusu
│   ├── veriler.php            # Oturum varsayılanları ve canlı özet hesaplamaları
│   ├── lig.php                # Haftalık lig sıralama motoru
│   ├── challenge.php          # Günlük challenge ilerleme hesaplayıcısı
│   ├── pomodoro.php           # Pomodoro süre ve günlük limit sunucu doğrulaması
│   ├── yardimcilar.php        # Yardımcı alt modül yükleyicisi
│   ├── ajax/                  # Modüler AJAX işleyicileri (doğrudan erişimde 403)
│   │   ├── gorevler.php       # Görev durumu, erteleme, silme ve kanıt işlemleri
│   │   ├── rutinler.php       # Rutin tamamlama ve sayaç sıfırlama işlemleri
│   │   ├── pomodoro.php       # Odak oturumu başlatma ve tamamlama işlemleri
│   │   ├── magaza.php         # Mağaza satın alma ve envanter kullanımı
│   │   └── sistem.php         # Kategori, tema, ayarlar ve challenge sandıkları
│   └── yardimcilar/           # Alan bazlı yardımcı fonksiyon modülleri
│       ├── temel.php          # Ortak biçimlendirme ve güvenlik yardımcıları
│       ├── oyunlastirma.php   # Puan, elmas, lig ve başarım hesaplamaları
│       ├── gorevler.php       # Görev filtreleme, sıralama ve istatistik yardımcıları
│       ├── rutinler.php       # Rutin serisi ve sayaç hesaplama fonksiyonları
│       └── bilesenler.php     # Yeniden kullanılabilir arayüz bileşeni üreticileri
│
├── includes/                  # Ortak sayfa yerleşim şablonları
│   ├── navbar.php             # Sol navigasyon menüsü, mobil üst bar ve çıkış formu
│   └── footer.php             # Sağ özet paneli ve ortak sayfa alt bilgisi
│
├── assets/                    # İstemci tarafı stil ve betik dosyaları
│   ├── style.css              # Açık/Koyu tema ve duyarlı arayüz stilleri
│   ├── app.js                 # AJAX istekleri, sesli ekleme ve arayüz etkileşimleri
│   └── pomodoro.js            # Pomodoro sayacı ve Web Audio API ses mikseri
│
└── uploads/                   # Yüklenen kanıt dosyaları dizini
    └── kanitlar/              # Görev kanıt görselleri (.htaccess ve index.html korumalı)
```

---

## Veritabanı Yapısı

`kurulum.sql` betiği, `utf8mb4_unicode_ci` karakter seti ve `InnoDB` motoru ile `questboard_db` veritabanını oluşturur. Görevler kullanıcıya `1:N` ilişkisiyle (`ON DELETE CASCADE`) bağlıdır:

| Tablo Adı | Temel Sütunlar | İlişki ve Kısıtlar |
| :--- | :--- | :--- |
| `kullanicilar` | `id`, `kullanici_adi`, `ad_soyad`, `parola_hash`, `olusturma_tarihi` | Birincil anahtar: `id` (`AUTO_INCREMENT`), benzersiz: `kullanici_adi` |
| `gorevler` | `id`, `kullanici_id`, `baslik`, `kategori`, `oncelik`, `durum`, `hedef_tarih`, `ana_hedef`, `odak_dakika`, `puan`, `elmas`, `odul_verildi`, `kanitli`, `kanit_notu`, `kanit_gorsel`, `tamamlanma_tarihi`, `olusturma_tarihi` | Birincil anahtar: `id`; Yabancı anahtar: `fk_gorevler_kullanici` (`kullanici_id` → `kullanicilar.id`, `ON DELETE CASCADE`, `1:N`); İndeks: `idx_gorevler_kullanici` |

---

## XAMPP ile Kurulum Adımları

1. **Projeyi Yerleştirin ve Servisleri Başlatın:**
   - Proje klasörünü `C:\xampp\htdocs\rutin_takip` konumuna yerleştirin.
   - **XAMPP Control Panel** üzerinden **Apache** ve **MySQL** servislerini başlatın.

2. **Veritabanını Oluşturun ve İçe Aktarın (`phpMyAdmin`):**
   - Tarayıcıda `http://localhost/phpmyadmin` adresini açın.
   - `questboard_db` veritabanını oluşturup **İçe Aktar (Import)** sekmesinden `kurulum.sql` dosyasını seçerek çalıştırın *(alternatif olarak `kurulum.sql` doğrudan içe aktarıldığında `questboard_db` veritabanını, tabloları ve örnek kayıtları otomatik oluşturur)*.

3. **Bağlantı Ayarlarını Doğrulayın (`inc/db.php`):**
   `inc/db.php` dosyasında tanımlı varsayılan XAMPP PDO bağlantı değerleri aşağıdaki gibidir:

   ```php
   $dbHost      = 'localhost';
   $dbAdi       = 'questboard_db';
   $dbKullanici = 'root';
   $dbSifre     = '';

   $dsn = "mysql:host={$dbHost};dbname={$dbAdi};charset=utf8mb4";
   ```

   | Ayar Değişkeni | Değer |
   | :--- | :--- |
   | `$dbHost` | `localhost` |
   | `$dbAdi` | `questboard_db` |
   | `$dbKullanici` | `root` |
   | `$dbSifre` | `''` *(boş)* |
   | Karakter Seti (`charset`) | `utf8mb4` |

4. **Uygulamayı Çalıştırın:**
   - Tarayıcıda `http://localhost/rutin_takip/` adresine gidin. Aktif oturum yoksa sistem otomatik olarak `giris.php` ekranına yönlendirecektir.

---

## Test Hesapları

`kurulum.sql` içe aktarıldığında aşağıdaki iki test hesabı ve kendilerine ait örnek görev kayıtları hazır olarak gelir:

| Kullanıcı Adı | Ad Soyad | Parola | Örnek Görev Sayısı |
| :--- | :--- | :--- | :---: |
| `kullanici1` | Test Kullanıcı 1 | `Quest2026!` | 4 |
| `kullanici2` | Test Kullanıcı 2 | `Board2026!` | 3 |

---

## Test Senaryoları

Projenin güvenlik, veri izolasyonu ve işlevsellik doğrulamaları `php -l`, `php-cgi.exe` ve `mysql.exe` üzerinden çalıştırılarak [TESTLER.md](TESTLER.md) dosyasında raporlanmıştır. Doğrulanan ana kategoriler:

- **Temiz Veritabanı Kurulumu:** `kurulum.sql` ile şema, yabancı anahtar (`fk_gorevler_kullanici`) ve Türkçe karakterli 7 örnek kaydın hatasız yüklenmesi.
- **Kimlik Doğrulama & Oturumsuz Erişim Engeli:** `giris.php` parola doğrulaması, `cikis.php` `POST + CSRF` zorunluluğu, oturumsuz sayfa isteklerinde `302` yönlendirmesi ve `ajax.php` üzerinde `401` JSON reddi.
- **CRUD & Kayıt Sahipliği:** `ekle.php`, `liste.php`, `duzenle.php` ve `sil.php` işlemlerinde `kullanici_id` değerinin yalnızca aktif oturumdan alınması.
- **Arama, Filtreleme & Sıralama:** Birleşik kelime araması, durum/kategori filtresi, sıralama ve eşleşmeyen aramalarda boş sonuç bildirimi.
- **Çapraz Yetkisiz Erişim Reddi:** Farklı bir kullanıcının görevine `duzenle.php` (`404`), `sil.php` ve `ajax.php` üzerinden yapılan erişim/değişiklik denemelerinin sunucu tarafından engellenmesi.
- **Oturum İzolasyonu & CSRF Koruması:** Hesap değişiminde önceki oturum verilerinin tamamen temizlenmesi ve CSRF token olmadan gelen `POST` isteklerinin `403` ile reddedilmesi.

---

## Proje Bilgisi

- **Ders / Proje:** İnternet Programcılığı I — Vize Sonrası Beş Haftalık Proje Görevi
- **Geliştirici:** Okan Çelebi
- **Depo Bağlantısı:** [https://github.com/Okan-celebi/QuestBoard](https://github.com/Okan-celebi/QuestBoard)
