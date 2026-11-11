# 🧭 QuestBoard

> **İnternet Programcılığı I** — 3 Haftalık Bireysel PHP Proje Ödevi (MVP İlk Sürüm)  
> **Son Teslim Tarihi:** 12 Kasım 2026, Perşembe
> **Geliştirme Ortamı:** XAMPP (Apache + PHP 8.x), Saf PHP (Framework Kullanılmamıştır), HTML5, CSS3, JavaScript (Web Audio API)  

---

## 📌 1. Projenin Adı ve Amacı

### 1.1. Projenin Adı
**QuestBoard** — Oyunlaştırılmış Görev & Alışkanlık/Rutin Takip Sistemi 

### 1.2. Projenin Amacı ve Kullanıcıya Sağladığı Faydalar
Geleneksel "Yapılacaklar Listesi" (To-Do List) uygulamaları genellikle tekdüze, sıkıcı ve sürdürülebilirlikten uzaktır; kullanıcılar birkaç gün sonra uygulamayı kullanmayı bırakma eğilimi gösterirler. **QuestBoard**, bu problemi ortadan kaldırmak amacıyla geliştirilmiş oyunlaştırılmış bir görev sistemi ve alışkanlık sistemi sunar

Uygulama, klasik görev yönetimini popüler dil öğrenme platformu **Duolingo** ve **RPG (Rol Yapma Oyunu)** mekanikleriyle harmanlayarak kullanıcının gündelik sorumluluklarını eğlenceli bir maceraya dönüştürür.

#### Kullanıcıya Sağladığı Temel Faydalar:
1. **Sürdürülebilir Alışkanlık Kazanımı (Streak Mekaniği):** Günlük rutinler tamamlandıkça yanan 🔥 **Seri (Streak)** ateşi sayesinde kullanıcılar zinciri kırmamak için her gün sisteme dönmeye motive olur.
2. **Kayıp Korkusunu Önleyen Koruma (Streak Freeze):** Kullanıcı yoğun bir gün geçirip hedefini kaçırsa bile Duolingo benzeri 🛡️ **Seri Kalkanı (Streak Dondurma)** hakkını kullanarak serisini sıfırlanmaktan kurtarabilir.
3. **Başarı Hissi ve Ödüllendirme (XP & Ligler):** Tamamlanan her görev için zorluğuna göre Deneyim Puanı (XP) kazanılır. Toplanan puanlar kullanıcıyı Bronz'dan Elmas Ligine kadar yükseltir.
4. **Zaman Yönetimi ve Önceliklendirme:** Görevlerin hedef tarihine göre sistem kalan gün sayısını hesaplar; "Bugün Son Gün!" veya "X gün gecikti!" gibi dinamik uyarılarla kullanıcıyı uyarır.
5. **Sesli ve Görsel Etkileşim:** Web Audio API ile güçlendirilmiş başarı tonları ve sevimli pusula maskotu **GLYPH 🧭**, kullanıcının motivasyonunu canlı tutar.

---

## 🚀 2. Projede Bulunan Özellikler

Proje, hem dersin gerektirdiği tüm zorunlu teknik isterleri eksiksiz karşılamakta hem de modern web standartlarında oyunlaştırma katmanları barındırmaktadır.

### 2.1. Ders Kapsamındaki Zorunlu Özellikler
- **Dinamik Veri Görüntüleme & PHP Döngüleri:** Sistemdeki tüm görevler ve rutinler, PHP `foreach` döngüleri kullanılarak dinamik kartlar ve listeler halinde üretilir.
- **Zengin Bilgi Alanları (En az 4 bilgi alanı kuralı):** Projedeki her görev kaydı en az 8 farklı veri alanı taşır:
  1. `baslik` (Görev Adı)
  2. `kategori` (Eğitim, Sağlık, Kişisel Gelişim, Günlük vb.)
  3. `detay` (Açıklama ve hedefler)
  4. `zorluk` (Kolay, Orta, Zor)
  5. `oncelik` (Yüksek, Orta, Düşük)
  6. `durum` (Planlanan, Devam Ediyor, Tamamlandı, Ertelendi)
  7. `hedef_tarih` (Bitiş Tarihi)
  8. `xp` (Kazanılan deneyim puanı)
- **Yeni Kayıt Ekleme (`ekle.php`):** HTML5 formları üzerinden kullanıcıdan veri toplanır, veriler güvenli bir şekilde `POST` metodu ile sunucuya gönderilir ve doğrulanarak sisteme işlenir.
- **Sunucu Taraflı Veri Doğrulama (Server-Side Validation):**
  - Boş bırakılan zorunlu alanlar denetlenir (`empty()`).
  - Metin uzunlukları kontrol edilir (başlık en az 3, en fazla 150 karakter).
  - Seçenekler izin verilen liste (whitelist) ile denetlenir (`in_array()`).
  - Hatalı girişlerde kullanıcıya açıklayıcı hata mesajları sunulur ve kullanıcının daha önce yazdığı girdiler (`$eski`) formda korunur.
- **Kayıt Düzenleme (`duzenle.php`):** Var olan bir görevin başlığı, durumu, kategorisi, detayları ve tarihi güncellenebilir.
- **Kayıt Silme (`sil.php`):** Görev ve rutinler `POST` ve `GET` metotlarıyla silinebilir. Eğer silinen görev tamamlanmış bir görevse, sistem dürüstlük gereği kazanılan XP puanını kullanıcının toplamından otomatik olarak geri düşer.
- **Kayıt Filtreleme ve Arama (`liste.php`):**
  - `GET` yöntemiyle Durum Filtresi (Tümü, Tamamlananlar, Devam Edenler, Planlananlar).
  - Kategori Filtresi (Dinamik kategori listesinden seçim).
  - Türkçe uyumlu Canlı Metin Arama (`mb_strpos` ile başlık, detay ve kategoride arama).
  - Akıllı Sıralama (Bitiş tarihine, önceliğe veya zorluğa göre `usort` ile sıralama).
- **Özet Bilgiler & Sayaçlar:**
  - Toplam görev sayısı, tamamlanan görev, devam eden, bekleyen ve süresi geciken görev sayaçları.
  - Rutinlerde bugün tamamlanan, rekor seri ve kalan dondurma kalkanı sayaçları.
- **Güvenli Çıktı (XSS Koruması):**
  - Kullanıcı tarafından girilen hiçbir metin doğrudan HTML'e basılmaz. Tüm çıktılar `functions.php` içerisindeki `guvenliCikti()` fonksiyonu (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) ile sanitize edilir.
- **Kullanıcı Tanımlı Fonksiyonlar (`functions.php`):**
  - Ödevde en az 2 fonksiyon yazılması istenirken, projede tam **16 adet** işlevsel, modüler kullanıcı tanımlı fonksiyon geliştirilmiştir.
- **Oturum Yönetimi (`$_SESSION`):**
  - Sayfa yenilendiğinde verilerin korunması ve kullanıcı oturumu boyunca tüm durumların (görevler, rutinler, XP, rozetler, kalkanlar) hafızada tutulması sağlanmıştır.

### 2.2. Gelişmiş & Oyunlaştırılmış (Gamified) Özellikler
- **Ultra Duolingo Red Tasarım Sistemi:**
  - Duolingo'nun enerjik kırmızı (`#ff4b4b`) renk paleti, 3D basılabilir kalın gölgeli butonlar (`border-bottom: 4px solid ...`) ve `Nunito` yazı tipi ailesi.
  - Arka planda silik topoğrafik yükselti çizgileri (`--harita-kontur` embedded SVG) ile "keşif ve macera" atmosferi.
- **Rehber Maskot "GLYPH" 🧭:**
  - Kullanıcının günlük ilerleme durumuna göre (başlangıç, devam eden veya %100 tamamlama) dinamik konuşma balonunda motive edici mesajlar veren pusula maskotu.
- **Dahili Web Audio API Ses Motoru:**
  - Dışarıdan büyük MP3 dosyaları yüklemeye gerek kalmadan, tarayıcının yerel ses osilatörleriyle sentezlenen Duolingo tarzı başarı akoru (C5 ➔ E5 ➔ G5 arpeji) ve seviye atlama fanfarı.
- **5 Kademeli Duolingo Lig Sistemi:**
  - 🥉 **Bronz Ligi** (0 – 99 XP)
  - 🥈 **Gümüş Ligi** (100 – 199 XP)
  - 🥇 **Altın Ligi** (200 – 399 XP)
  - ♦️ **Yakut Ligi** (400 – 799 XP)
  - 💎 **Elmas Ligi** (800+ XP)
- **Alt-Doğrusal (Sub-linear) Matematiksel Seviye Eğrisi:**
  - `GerekenXP = floor(100 * Seviye^1.5)` formülü uygulanarak erken seviyelerin kolay atlanması, ileri seviyelerin ise istikrar gerektirmesi sağlanmıştır.
- **Dairesel SVG İlerleme Çemberleri & Rutin Yolu:**
  - Rutinler sayfasında her alışkanlık için SVG ile çizilen dairesel ilerleme göstergeleri ve tek tıkla günlük ilerleme (`+1 Tamamla`) butonu.
- **9 Adet Başarım Rozeti:**
  - *İlk Adım*, *Beşli Görev*, *Düzenli Çalışkan*, *Görev Ustası*, *Zorlu Savaşçı*, *Cesur Hamle*, *Ateş Serisi*, *Deneyimli Savaşçı*, *QuestBoard Efsanesi*.
- **Can / Kalp (Hearts) Mekaniği:**
  - Üst barda Duolingo'dan ilham alan 5 adet ❤️ can sayacı.
- **Açık / Koyu Tema (Dark/Light Mode):**
  - Kullanıcı tercihine göre tek tıkla değişen ve `localStorage` ile tarayıcıda hatırlanan koyu tema desteği.

---

## 📂 3. Klasör ve Dosya Yapısı Açıklaması

Proje dosyaları modüler bir mimariyle birbirinden ayrılmış, kod tekrarı önlenmiş ve her dosyanın sorumluluğu net olarak belirlenmiştir:

```text
C:\xampp\htdocs\rutin_takipx\
│
├── index.php             # Karşılama, mod seçimi (Todo/Rutin/Hibrit) ve özet kahraman paneli
├── liste.php             # Görev listeleme, arama, filtreleme, sıralama ve hızlı tamamlama
├── rutinler.php          # Duolingo tarzı alışkanlık yolu, streak takibi, dairesel SVG, GLYPH maskot
├── ekle.php              # Yeni görev veya rutin ekleme formu (kapsamlı POST doğrulama)
├── duzenle.php           # Var olan görev kayıtlarını güncelleme ekranı
├── sil.php               # Güvenli kayıt silme yöneticisi (POST/GET, PRG deseni ve XP iadesi)
├── istatistik.php        # Duolingo ligleri, kategori/zorluk grafikleri ve 9 başarım rozeti
├── functions.php         # 16 adet kullanıcı tanımlı fonksiyon ve $_SESSION varsayılan veri yükleyici
├── README.md             # Proje kapsamlı tanıtım ve kullanım dokümantasyonu
│
├── assets/
│   └── style.css         # Duolingo Red teması, topoğrafik SVG harita deseni, 3D butonlar ve responsive kurallar
│
└── includes/
    ├── navbar.php        # Ortak üst menü, GLYPH logosu, ateş/XP/can sayaçları ve Web Audio ses motoru
    └── footer.php        # Ortak alt bilgi alanı ("Daha iyi bir gelecek için" mottosu)
```

### Dosyaların Ayrıntılı İşlevleri:
1. `index.php`: Kullanıcının sisteme ilk giriş yaptığı karşılama ekranıdır. Kullanıcıya sistemi nasıl kullanmak istediğini sorar (Sadece Görevler, Sadece Rutinler veya Hibrit Mod). Mini istatistik kartları ve genel XP ilerleme çubuğunu barındırır.
2. `liste.php`: Görevlerin kartlar halinde listelendiği ana paneldir. Görev kartlarında tek tıkla tamamlama (toggle), durum değiştirme, düzenleme ve silme butonları bulunur. Üst kısımda kategori filtresi, durum filtre butonları, arama kutusu ve sıralama menüsü yer alır.
3. `rutinler.php`: Alışkanlıkların takip edildiği sayfadır. Duolingo benzeri kartlarda SVG dairesel ilerleme çubuğu, anlık streak ateşi, en uzun seri ve seriyi koruyan dondurma kalkanı aksiyonu bulunur. Sayfanın başında GLYPH maskotunun konuşma balonu yer alır. Ayrıca test kolaylığı için "Yeni Gün Simülasyonu" butonu içerir.
4. `ekle.php`: Yeni bir görev veya yeni bir rutin eklemek için kullanılan formdur. GET parametresiyle görev ve rutin sekmeleri arasında geçiş yapar. Hatalı veri girişlerinde uyarı listesi gösterir ve girilen verileri hafızada tutar.
5. `duzenle.php`: Seçilen görevin ID değerini alarak form alanlarını mevcut bilgilerle doldurur ve kullanıcının görevi güncellemesini sağlar.
6. `sil.php`: Silme taleplerini karşılayan kontrolördür. Kaydı sildikten sonra session flash mesajı oluşturur ve kullanıcıyı geldiği sayfaya yönlendirir (Post-Redirect-Get deseni).
7. `istatistik.php`: Kullanıcının toplam XP'sine göre Duolingo Ligini (Bronz -> Elmas) gösteren şık bir afiş, kategori bazlı görev dağılımı çubuk grafikleri ve kilitli/açık 9 adet başarım rozetinin sergilendiği galeri sayfasıdır.
8. `functions.php`: Projenin motorudur. `guvenliCikti()`, `xpHesapla()`, `seviyeHesapla()`, `duolingoLigBelirle()`, `rutinStreakHesapla()`, `ozetIstatistikHesapla()`, `rozetKontrolEt()`, `gorevAra()`, `varsayilanVerileriYukle()` gibi toplam 16 kritik fonksiyon bu dosyada toplanmıştır.
9. `includes/navbar.php`: Tüm sayfalara dahil edilen (`include`) dinamik üst çubuktur. Aktif sayfayı vurgular, seriyi (🔥), elmasları (💎), canları (❤️) ve lig rozetini gösterir. Ayrıca `calDuoSesi()` JavaScript fonksiyonunu içerir.
10. `includes/footer.php`: Sayfa altlarında yer alan ortak telif ve motivasyon alanıdır.
11. `assets/style.css`: Tüm sayfalara uygulanan modern CSS kodları, animasyonlar, topoğrafik SVG dokusu ve açık/koyu tema değişkenlerini içerir.

---

## ⚙️ 4. XAMPP Üzerinde Projeyi Çalıştırma Adımları

Projeyi yerel sunucunuzda sorunsuz çalıştırmak için aşağıdaki adımları sırasıyla uygulayınız:

1. **XAMPP Kontrol Panelini Açın:**  
   Bilgisayarınızda kurulu olan **XAMPP Control Panel** uygulamasını başlatın.
2. **Apache Sunucusunu Başlatın:**  
   Listede bulunan **Apache** modülünün yanındaki **Start** butonuna tıklayın. Modül yeşil renge dönmeli ve `Port(s): 80, 443` bilgisi görünmelidir. (Bu aşamada MySQL gerekmemektedir çünkü proje ilk aşamada session tabanlı çalışmaktadır).
3. **Proje Klasörünün Konumunu Doğrulayın:**  
   Proje dosyalarının şu dizinde yer aldığından emin olun:  
   `C:\xampp\htdocs\rutin_takipx\`  
   *(Dizin içerisinde `index.php`, `liste.php`, `functions.php` vb. dosyalar doğrudan bulunmalıdır).*
4. **Tarayıcıdan Uygulamaya Erişin:**  
   Google Chrome, Mozilla Firefox veya Microsoft Edge tarayıcınızı açın ve adres çubuğuna şunu yazıp Enter tuşuna basın:  
   👉 **`http://localhost/rutin_takipx/`**  
   *(Alternatif olarak: `http://127.0.0.1/rutin_takipx/`)*
5. **Otomatik Örnek Verilerin Yüklenmesi:**  
   Sistem ilk açıldığında `varsayilanVerileriYukle()` fonksiyonu otomatik olarak devreye girer; oturumunuza 6 adet hazır görev ve 6 adet hazır alışkanlık/rutin yükler. Böylece boş bir sayfa yerine hemen test edebileceğiniz zengin bir içerikle karşılaşırsınız.

---

## ⚠️ 5. Projede Bilinen Eksikler ve İkinci Aşama Geliştirme Planları

Ödevin 1. sürümü (MVP) kapsamında sistem eksiksiz çalışmakla birlikte, akademik dürüstlük gereği tespit edilen kısıtlamalar ve sonraki derslerde yapılacak geliştirmeler aşağıda sıralanmıştır:

1. **Kalıcı Olmayan Veritabanı Eksikliği (Session Kısıtlaması):**  
   Veriler şu anda PHP'nin sunucu taraflı oturum belleğinde (`$_SESSION`) saklanmaktadır. Bu sayede sayfa yenilendiğinde veriler korunmakta; ekleme, silme ve düzenleme işlemleri başarıyla yapılabilmektedir. Ancak tarayıcı tamamen kapatıldığında veya oturum süresi dolduğunda veriler sıfırlanıp varsayılan örnek verilere dönmektedir.  
   *Plan:* Dersin sonraki haftalarında veriler MySQL veritabanına taşınacak ve PDO ile kalıcı hale getirilecektir.
2. **Gerçek Zamanlı Cronjob (Zamanlanmış Görev) Eksikliği:**  
   Rutinlerin gün geçişi takibi gerçek bir sunucu zamanlayıcısı (cronjob) yerine kullanıcının sayfayı açtığı tarih (`date('Y-m-d')`) üzerinden simüle edilmektedir. Test sürecini kolaylaştırmak amacıyla Rutinler sayfasına bir "Yeni Gün Simülasyonu" butonu eklenmiştir.  
   *Plan:* İleri aşamada arka planda çalışan zamanlanmış komutlarla gece yarısı otomatik gün sıfırlaması kurgulanacaktır.
3. **Kullanıcı Giriş ve Kimlik Doğrulama (Auth) Sistemi:**  
   Mevcut sürüm tekil kullanıcı deneyimi üzerine kuruludur.  
   *Plan:* Sonraki aşamada `users` tablosu eklenerek `login.php` ve `register.php` ile çok kullanıcılı şifreli (password_hash) üyelik sistemi entegre edilecektir.
4. **E-Posta Bildirim Entegrasyonu:**  
   Son teslim tarihi yaklaşan veya geciken görevler için tarayıcıda görsel uyarı verilmekte ancak e-posta bildirimi gönderilmemektedir.
5. **elmas ve xp sistemi**
  mevcut sürümde Elmas toplanabilmekte ancak harcama işlevi bulunmamaktadır. sonradan kullanıcı bağlılığını ve görev tamamlama motivasyonunu artıracak bir mağaza sistemi eklenecektir. XP sistemi şuanlık ligi yükseltsede XP ayrı bir sistem olacak ligler ise haftalık olarak kullancıların rekebat etmesini sağlayacaktır. 
6. **GLPY**
GLPY şimdilik eklenmiş bir maskotur örnek olamsı amacıyla ileride değiştirelecektir ve daha güzel bir maskot alacak ve ona uygun hareketli görseller de hazırlanacaktır
7. **etkinlik**
kullanıcılar deneyimini zenginleştirme amacıyla sonradan sınırlı süreli etkinlik sistemi getirilecektir.


---

## 🤖 6. Yapay Zekâ Kullanım Açıklaması

Ödev yönergesinde belirtilen *"Yapay zekâ araçlarının kullanılması serbesttir. Ancak her öğrenci geliştirdiği kodu anlamak, açıklamak ve sorulduğunda uygulama üzerinde değişiklik yapabilmek zorundadır"* kuralına istinaden yapay zekâ kullanım detayları şeffaf bir şekilde aşağıda açıklanmıştır:

### 6.1. Kullanılan Yapay Zekâ Araçları
- **Google Gemini & Antigravity AI Coding Assistant**

### 6.2. Bu Araçların Hangi Amaçlarla Kullanıldığı
- **Arayüz Tasarımı & CSS Mimarisi:** kırmızı renk paletinin (`#ff4b4b`), 3D basılabilir buton efektlerinin ve arka plandaki silik topoğrafik SVG harita yükselti çizgilerinin CSS kurallarına dökülmesinde fikir ve kod şablonu desteği alınmıştır.
- **Matematiksel Formülasyon:** Oyun seviye sisteminde seviyeler arası adil bir geçiş sunabilmek için alt-doğrusal (`GerekenXP = 100 * Seviye^1.5`) formülün kurgulanmasında yapay zekadan matematiksel öneri alınmıştır.
- **Web Audio API Entegrasyonu:** Dış ses dosyası indirmeden tarayıcı üzerinde yerel osilatör ile Duolingo doğru cevap arpejinin (C5-E5-G5 notaları) sentezlenmesi kodlanmıştır.
- **Hata Ayıklama & Güvenlik:** PHP 8 sürümünde ortaya çıkabilecek `Undefined array key` uyarılarının null coalescing (`??`) ile temizlenmesi ve XSS açıklarını tamamen kapatan `guvenliCikti()` sarmalayıcısının yazılmasında yararlanılmıştır.

### 6.3. Yapay Zekaya Yazılan Örnek İstem (Prompt) Metni
Proje geliştirilirken yapay zekaya yöneltilen gerçek istemlerden biri:

> *"rutin_takipx dosyasında ki tasarım kodlarını değiştir. tasarımın duolingoya benzet arka planda ağırlıklı olarak krımızı olsun ve duolingonun tarzından örnek al birde rutinler ve istatikler php de hatalar var düzelt ve test et"*


### 6.4. Öğrencinin Kendi Yaptığı Geliştirmeler ve Katkıları
Yapay zekadan ham kod blokları almak yerine projenin mantıksal mimarisi bizzat tarafımdan kurgulanmış ve yönetilmiştir:
1. **Senaryo ve Fikir Bütünlüğü:** sitenin senaryosunu ben yazdım, örnek olarak; Standart bir To-do listesi veya alışkanlık uyuglamasından farklı olarak sitemde rekabet yeni şeylerin alınabilmesi gelişme hissi uygulanması benim fikrimdir
2. **tasarım**
Kullanıcı arayüzünün (UI) renk paletine, karanlık/aydınlık (dark/light) tema geçişlerine ve topografik harita gibi görsel detaylarına karar vererek UI/UX süreçlerini yönettim
3. **test**
yapay zeka tarafından üretilen kodları test ettim. mantıksal veya görsel hataların düzeltilmesini sağladım



---

*QuestBoard — Daha iyi bir gelecek için geliştirildi ve geliştirilmeye devam ediyor.* 🎯🧭
