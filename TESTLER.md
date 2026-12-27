# 🧪 QuestBoard (`rutin_takip`) — 5. Hafta Test Raporu

Bu belge, QuestBoard uygulamasının 5. Hafta güvenlik, kimlik doğrulama, kayıt sahipliği, arama/filtreleme ve oturum izolasyonu testlerinin CLI (`php.exe -l`, `php-cgi.exe` ve `mysql.exe`) üzerinden gerçekleştirilen doğrulama sonuçlarını içerir.

- **Test Ortamı:** Windows, XAMPP PHP 8.2.12 (`php-cgi.exe`), MariaDB 10.4.32 (`questboard_db`)
- **Sözdizimi Kontrolü (`php -l`):** Proje genelindeki **37** `.php` dosyasında **0 sözdizimi hatası**.
- **Canlı Mod Kontrolü:** `GELISTIRICI_MODU === false` doğrulandı.

---

## 1. Temiz Veritabanı Kurulumu (`kurulum.sql`)

### Test Senaryosu
1. `c:\xampp\mysql\bin\mysql.exe --default-character-set=utf8mb4 -u root < c:\xampp\htdocs\rutin_takip\kurulum.sql` komutu çalıştırılır.
2. `kullanicilar` ve `gorevler` tablolarının satır sayıları ve `kullanici_id` dağılımı sorgulanır.

### Beklenen Sonuç
- Mevcut tablolar hatasız silinip yeniden oluşturulmalı (`fk_gorevler_kullanici` yabancı anahtarı dahil).
- `kullanicilar` tablosunda 2 hesap (`kullanici1`, `kullanici2`), `gorevler` tablosunda toplam 7 görev (`kullanici_id=1` için 4, `kullanici_id=2` için 3) bulunmalıdır.

### Doğrulanmış Gerçek Sonuç
- **Durum:** Başarılı (`PASS`).
- `SELECT COUNT(*) FROM kullanicilar` → `2`
- `SELECT COUNT(*) FROM gorevler` → `7` (`kullanici1`: `4`, `kullanici2`: `3`), Türkçe karakterler (`ğüşıöç`) bozulmadan aktarıldı.

---

## 2. Giriş / Çıkış ve Oturumsuz Erişim Yönlendirmesi

### Test Senaryosu
1. Oturum çerezi olmadan `liste.php` (GET) ve `ajax.php` (POST) istekleri gönderilir.
2. `kullanici1` ve `kullanici2` için `password_verify()` doğrulaması ve yanlış parola reddi test edilir.
3. `giris.php` üzerinden yanlış parola ile giriş denenir, ardından `kullanici1` / `Quest2026!` ile doğru giriş yapılır.
4. `cikis.php` sayfasına önce `GET`, ardından `POST` + geçerli `csrf_token` ile istek gönderilir; çıkış sonrası `liste.php` erişimi tekrar denenir.

### Beklenen Sonuç
- Oturumsuz `liste.php` isteği `302` ile `giris.php` adresine yönlendirilmelidir.
- Oturumsuz `ajax.php` isteği HTTP `401` ve `basarili: false` JSON yanıtı döndürmelidir.
- Yanlış parolada *"Kullanıcı adı veya parola hatalı."* mesajı gösterilmelidir.
- `cikis.php` GET isteğini reddedip oturumu kapatmadan `liste.php`'ye yönlendirmeli; POST + CSRF isteğinde oturumu sonlandırıp `giris.php`'ye yönlendirmelidir.

### Doğrulanmış Gerçek Sonuç
- **Durum:** Başarılı (`PASS`).
- Oturumsuz `liste.php` → `HTTP 302`, `Location: giris.php`.
- Oturumsuz `ajax.php` → `HTTP 401`, JSON `{"basarili":false,...}`.
- `password_verify()` her iki test hesabı için doğru parolayı onayladı, yanlış parolayı reddetti.
- `giris.php` yanlış parolada beklenen hata mesajını döndürdü; geçerli giriş `HTTP 302` ile `liste.php`'ye yönlendirdi.
- `cikis.php` GET isteği oturumu kapatmadan `liste.php`'ye yönlendirdi; POST + CSRF sonrası oturum sonlandı ve sonraki `liste.php` isteği `giris.php`'ye yönlendirildi.

---

## 3. Kayıt Ekleme, Listeleme, Güncelleme ve POST ile Silme

### Test Senaryosu
1. `kullanici1` oturumuyla `ekle.php` üzerinden yeni görev eklenir (POST içinde sahte `kullanici_id=2` gönderilerek sunucunun bunu yok saydığı test edilir).
2. `liste.php` çıktısında `kullanici1` görevlerinin göründüğü, `kullanici2` görevlerinin görünmediği kontrol edilir.
3. `sil.php` davranışları (GET reddi ve geçersiz/yetkisiz ID reddi) doğrulanır.

### Beklenen Sonuç
- Eklenen görevde `kullanici_id` değeri formdan değil oturumdan (`1`) alınmalıdır.
- Listede yalnızca oturumdaki kullanıcının görevleri görünmelidir.

### Doğrulanmış Gerçek Sonuç
- **Durum:** Başarılı (`PASS`).
- `ekle.php` POST isteği `HTTP 302 -> liste.php` ile tamamlandı; veritabanında oluşturulan kaydın `kullanici_id` değeri `1` olarak yazıldı (formdaki sahte `kullanici_id=2` dikkate alınmadı).
- `liste.php` yalnızca `kullanici1` görevlerini listeledi (`PHP ve MySQL PDO Bağlantısını Kur` göründü, `kullanici2`'ye ait `Algoritma Notlarını Tekrar Et` görünmedi).

---

## 4. Arama, Durum/Kategori Filtresi, Sıralama ve Boş Sonuç

### Test Senaryosu
1. `kullanici1` oturumuyla `liste.php?arama=PDO&filtre=devam&kategori=Eğitim&siralama=tarih_asc` isteği gönderilir.
2. `liste.php?arama=olmayankelime_xyz` isteği gönderilir.

### Beklenen Sonuç
- Birleşik arama + durum + kategori + sıralama sorgusu eşleşen `PHP ve MySQL PDO Bağlantısını Kur` görevini döndürmelidir.
- Eşleşmeyen aramada *"Arama ve filtre kriterlerine uygun sonuç bulunamadı."* mesajı gösterilmelidir.

### Doğrulanmış Gerçek Sonuç
- **Durum:** Başarılı (`PASS`).
- Birleşik filtreleme ve sıralama isteğinde eşleşen görev eksiksiz listelendi.
- Sonuç bulunmayan aramada *"Arama ve filtre kriterlerine uygun sonuç bulunamadı."* bilgilendirmesi görüntülendi.

---

## 5. İki Hesap Arası Çapraz Yetkisiz Erişim Denemeleri

### Test Senaryosu
1. `kullanici2` (`id=2`) ile oturum açılır.
2. `kullanici1`'e ait `id=1` görevi üzerinde şu yetkisiz işlemler denenir:
   - `duzenle.php?id=1` (GET)
   - `duzenle.php?id=1` (POST + geçerli CSRF, `baslik=HACKED TITLE`)
   - `sil.php` (POST + geçerli CSRF, `tur=gorev`, `id=1`)
   - `ajax.php` (`islem=gorev_sil`, `gorev_id=1`, geçerli CSRF)
   - `ajax.php` (`islem=gorev_durum`, `gorev_id=1`, `yeni_durum=Tamamlandı`, geçerli CSRF)
3. Denemeler öncesi ve sonrası `SELECT * FROM gorevler WHERE id = 1` satırı karşılaştırılır.

### Beklenen Sonuç
- `duzenle.php?id=1` GET isteği HTTP `404` ve yetki/kayıt hatası döndürmeli, düzenleme formunu göstermemelidir.
- POST güncelleme, `sil.php` ve `ajax.php` silme/durum güncelleme denemelerinin tamamı reddedilmelidir.
- Veritabanında `id=1` kaydı hiçbir şekilde değişmemelidir.

### Doğrulanmış Gerçek Sonuç
- **Durum:** Başarılı (`PASS`).
- `duzenle.php?id=1` GET → `HTTP 404`, form gizlendi ve yetki hatası gösterildi.
- `duzenle.php?id=1` POST → `HTTP 404` ile reddedildi.
- `sil.php` POST (`id=1`) → `HTTP 302 -> liste.php`, 0 satır etkilendi.
- `ajax.php` `gorev_sil` ve `gorev_durum` → `basarili: false` döndü.
- Veritabanındaki `id=1` kaydı tüm denemelerden önce ve sonra birebir aynı kaldı.

---

## 6. Hesap Değişiminde Oturum İzolasyonu ve CSRF Token Koruması

### Test Senaryosu
1. `kullanici2` oturumunda `ajax.php` (`islem=kategori_ekle`, `kategori_adi=IzolasyonTestAlani`) ile oturum verisi eklenir ve `profil.php` üzerinde göründüğü doğrulanır.
2. Aynı çerez bağlamında çıkış yapılıp `giris.php` üzerinden `kullanici1` ile giriş yapılır ve `profil.php` kontrol edilir.
3. CSRF token olmadan `ekle.php` ve `ajax.php` uçlarına `POST` istekleri gönderilir.

### Beklenen Sonuç
- Hesap değişimi sonrası `kullanici1` oturumunda `kullanici2`'ye ait `IzolasyonTestAlani` verisi bulunmamalıdır.
- CSRF tokensız `POST` istekleri HTTP `403` ile reddedilmelidir.

### Doğrulanmış Gerçek Sonuç
- **Durum:** Başarılı (`PASS`).
- `kullanici1` oturumuna geçildiğinde `Test Kullanıcı 1` profili açıldı ve `IzolasyonTestAlani` tamamen temizlenmişti.
- CSRF tokensız `ekle.php` ve `ajax.php` POST istekleri `HTTP 403` ile reddedildi.
- Testlerin tamamlanmasının ardından `kurulum.sql` tekrar içe aktarılarak veritabanı temiz başlangıç durumuna (`kullanicilar`: 2, `gorevler`: 7) döndürüldü.
