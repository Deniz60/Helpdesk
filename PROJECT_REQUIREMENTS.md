# Stajyer Ortak Projesi: Destek Talebi (Helpdesk) Sistemi --- Süreç Rehberi

> Bu dosya, verilen staj projesi PDF'inin Claude/Antigravity tarafından
> okunabilmesi için Markdown biçimine dönüştürülmüş halidir.

## Amaç

Bu doküman, tüm stajyerlere ortak olarak verilecek "Helpdesk / Destek
Talebi Sistemi" projesinin sürecini, aşamalarını ve değerlendirme
kriterlerini tanımlar.

**Önemli:** Veritabanı şeması, tablo isimleri, kolonlar ve ilişki
tasarımı stajyerin kendi kararına bırakılmıştır. Mentör yalnızca "ne
yapılması gerektiğini" belirtmektedir, "nasıl modelleneceğini" değil.
Amaç; veritabanı tasarımı, normalizasyon ve ilişki kurma becerisini
değerlendirmektir.

## Proje Senaryosu

Bir şirketin müşteri destek ekibi için bir "ticket" (destek talebi)
sistemi geliştirilecektir.

-   Müşteriler destek talebi (ticket) açabilmeli.
-   Her talebin konusu, açıklaması, önceliği ve kategorisi olmalı.
-   Destek ekibi üyeleri (agent) taleplere atanabilmeli.
-   Talep üzerinde hem müşteri hem agent yorum/cevap yazabilmeli.
-   Talebin durumu olmalı (örn. açık, işlemde, kapalı) ve
    değiştirilebilmeli.
-   Talebe dosya/ekran görüntüsü eklenebilmeli.
-   Yeni yorum, durum değişikliği ve kapanma gibi olaylarda ilgili
    kişiye bildirim/mail gitmeli.
-   Yalnızca yetkili kişiler ilgili talebi görebilmeli veya üzerinde
    işlem yapabilmeli:
    -   Müşteri yalnızca kendi talebini görür.
    -   Agent yalnızca kendisine atanmış talepleri görür.
    -   Admin tüm talepleri görür.
-   Veritabanı tasarımı, tablolar ve ilişkiler stajyer tarafından
    belirlenmeli ve kararlar gerekçelendirilebilmelidir.

Bu brief bilinçli olarak "ne" yapılacağını söyler; "nasıl" yapılacağını
belirlemez.

------------------------------------------------------------------------

# Süreç Aşamaları

## Aşama 0 --- Tasarım ve Onay (1--2 gün)

### Stajyerden beklenen çıktı

-   Kendi çizdiği ER diyagramı (elle çizim, draw.io, dbdiagram.io vb.).
-   Hangi tabloların hangi ilişki tipleriyle (1-N, N-N, polymorphic vb.)
    kurulacağının kısa yazılı gerekçesi.

### Mentör rolü

Tasarımı onaylamadan önce düşündürücü sorular sorulur. Örneğin:

-   Bir ticket'ın birden fazla dosyası olacaksa bunu nasıl tutacaksın?
-   Agent'ın rolünü nerede tutuyorsun?

Mentör şemayı çizmez; yalnızca foreign key eksikliği veya gereksiz
denormalizasyon gibi açık hataları işaret eder.

**Bu aşamada kod yazımına geçilmez.**

### Çıkış kriteri

Tasarım mentör tarafından sözlü/yazılı olarak onaylanmış olmalıdır.

------------------------------------------------------------------------

## Aşama 1 --- Temel Altyapı (Auth & Roller)

### Kapsanan konular

-   Migration
-   Eloquent model temelleri
-   Authentication
-   Middleware
-   Gate/Policy temelleri

### Beklenen çıktı

-   Kayıt/giriş sistemi çalışıyor.
-   En az 3 rol bulunuyor: `customer`, `agent`, `admin`.
-   Roller birbirinden ayrışıyor.
-   Rol bazlı en az bir yetkilendirme kuralı çalışıyor (örn. yalnızca
    admin panele girebiliyor).

### Review checklist

-   Migration'lar rollback edilebiliyor mu?
-   Şifreler hash'leniyor mu; varsayılan Laravel davranışı korunmuş mu?
-   Rol kontrolü route/middleware seviyesinde mi?
-   Rol kontrolünün yalnızca view tarafında yapılması yetersiz kabul
    edilir.

------------------------------------------------------------------------

## Aşama 2 --- Ticket CRUD & Yetkilendirme

### Kapsanan konular

-   Form Request Validation
-   Eloquent ilişkiler
-   Policy
-   Route Model Binding

### Beklenen çıktı

-   Müşteri ticket açabiliyor.
-   Agent/admin ticket listesini görebiliyor.
-   Müşteri yalnızca kendi ticket'larını görebiliyor.
-   Validasyon hataları kullanıcıya düzgün şekilde dönüyor.

### Review checklist

-   Validasyon Controller içinde mi yazılmış, yoksa Form Request
    kullanılmış mı?
-   Yetkilendirme mantığı Controller içinde if/else yığını halinde mi,
    yoksa Policy kullanılmış mı?
-   N+1 query problemi var mı?
-   `with()` kullanımı kontrol edilmeli.

------------------------------------------------------------------------

## Aşama 3 --- Yorum Sistemi, Dosya Yükleme, Arama/Filtreleme

### Kapsanan konular

-   İlişkisel veri yazma (nested create)
-   Storage / File Upload
-   Query Builder
-   Scope
-   Pagination

### Beklenen çıktı

-   Ticket altına yorum eklenebiliyor.
-   Dosya yükleme çalışıyor.
-   Dosya tipi ve boyutu kontrol ediliyor.
-   Ticket listesi durum, öncelik ve kategoriye göre filtrelenebiliyor.
-   Ticket listesi sayfalanıyor.

### Review checklist

-   Dosya validasyonu var mı (`mime type`, `max size`)?
-   Filtreleme mantığı Controller'da mı, yoksa modelde Scope olarak mı
    yazılmış?
-   Yüklenen dosyalara erişim yetkilendirmesi var mı?
-   Dosyalara herkesin public URL ile erişmesi engellenmiş mi?

------------------------------------------------------------------------

## Aşama 4 --- Durum Yönetimi, Event/Listener, Notification, Queue

### Kapsanan konular

-   Enum kullanımı
-   Observer / Event-Listener
-   Notification
-   Mailable
-   Queue

### Beklenen çıktı

-   Ticket durumu değiştiğinde event tetikleniyor.
-   Durum değişikliği veya yeni yorum olduğunda ilgili kişiye
    bildirim/mail gidiyor.
-   Mail gönderimi queue'ya atılmış olmalı; senkron çalışmamalı.

### Review checklist

-   Mail gönderme ve log yazma gibi iş mantığı Controller içine
    sıkıştırılmış mı, yoksa Event/Listener'a ayrılmış mı?
-   Queue worker ile test edilmiş mi?
-   Job'ların `sync` driver'da kalması eksik kabul edilir.
-   Notification kanalları (`mail` / `database`) doğru şekilde ayrılmış
    mı?

------------------------------------------------------------------------

## Aşama 5 (Bonus / İleri Seviye) --- API & Test

### Kapsanan konular

-   API Resource
-   Sanctum
-   Feature Test

### Beklenen çıktı

-   Ticket listeleme/oluşturma en az API endpoint olarak da çalışıyor.
-   En az 3--5 feature test yazılmış:
    -   Authentication
    -   Ticket oluşturma
    -   Yetkilendirme senaryoları

**Not:** Tüm stajyerlerin bu aşamaya gelmesi beklenmez. Seviyeye göre
atlanabilir veya hızlandırılabilir.

------------------------------------------------------------------------

# Mentörlük Sürecini Kolaylaştıracak Pratikler

## 1. Ortak PR / Teslim Şablonu

Her aşama sonunda stajyerden şu formatta kısa özet beklenir:

``` text
## Ne yaptım
## Neden bu şekilde yaptım (varsa alternatif düşündüğüm yollar)
## Nerede takıldım / emin olmadığım nokta
```

Stajyer kendi kararlarını savunabilmeli; mentör bu kararları
sorgulamalıdır.

## 2. Haftalık Grup Review

Mümkünse stajyerlerin o haftaki çıktıları aynı oturumda, birbirlerinin
kodlarını da görebilecekleri şekilde incelenir. Farklı tasarım
kararlarının karşılaştırılması teşvik edilir.

## 3. Sık Yapılan Hatalar Listesi

Tekrarlanan hatalar yaşayan bir dokümana eklenebilir. Örnekler:

-   Controller'da business logic bulunması.
-   N+1 query problemi.
-   Validasyonun Form Request yerine Controller'da yapılması.

## 4. Değerlendirme Yaklaşımı

Her aşama iki boyutta değerlendirilir:

1.  **Çalışıyor mu?** --- Fonksiyonel doğruluk.
2.  **Doğru yerde mi yazılmış?** --- Mimari doğruluk; validasyon,
    yetkilendirme ve iş mantığının doğru katmanda bulunması.

İkinci boyut junior geliştiricilerin sıklıkla atladığı ancak öğretici
olan kısımdır.

------------------------------------------------------------------------

# Özet Zaman Çizelgesi

  ------------------------------------------------------------------------
  Aşama                                 Tahmini süre Odak
  --------------------- ---------------------------- ---------------------
  0 --- Tasarım                             1--2 gün Şema tasarımı,
                                                     gerekçelendirme

  1 --- Auth & Roller                       3--4 gün Auth, Middleware,
                                                     Policy temeli

  2 --- Ticket CRUD                         4--5 gün Validation,
                                                     ilişkiler,
                                                     yetkilendirme

  3 --- Yorum / Dosya /                     4--5 gün Query Builder,
  Filtre                                             Storage, Scope

  4 --- Durum / Event /                     5--6 gün Event/Listener,
  Queue                                              Notification, Queue

  5 --- API & Test                          3--4 gün API Resource,
  (bonus)                                            Sanctum, Test
  ------------------------------------------------------------------------

Toplam yaklaşık **4--5 haftalık** bir program öngörülmektedir. Stajyerin
seviyesine göre aşamalar hızlandırılabilir veya bonus aşama tamamen
çıkarılabilir.

------------------------------------------------------------------------

# Claude / Antigravity İçin Çalışma Talimatı

Bu dosya projenin resmi gereksinim dokümanından dönüştürülmüştür.
Uygulama geliştirirken yukarıdaki aşama ve değerlendirme kriterlerini
temel al.

-   Mevcut Laravel projesini önce incele.
-   Aşamaları sırasıyla uygula.
-   Aşama 0 onaylanmadan Aşama 1'e geçme.
-   Laravel'in standart mimarisini kullan.
-   Controller'lara gereksiz business logic koyma.
-   Validation için Form Request kullan.
-   Yetkilendirmede Middleware / Policy kullan.
-   Eloquent ilişkilerini doğru kur.
-   N+1 problemlerine dikkat et.
-   Filtreleme için uygun Scope / Query Builder yapısı kullan.
-   Event/Listener/Notification/Queue ayrımını koru.
-   Mevcut çalışan dosyaları gereksiz yere değiştirme.
-   Gereksiz paket yükleme.
-   Destructive veritabanı işlemi yapmadan önce kullanıcıya bildir.

Her aşamanın sonunda DUR ve kullanıcıya şu bilgileri ver:

1.  Ne yaptın?
2.  Hangi dosyaları oluşturdun veya değiştirdin?
3.  Neden bu mimariyi seçtin?
4.  Kullanıcının çalıştırması gereken terminal komutları neler?
5.  Kullanıcı özelliği nasıl test edecek?
6.  İlgili aşamanın review checklist maddelerinden hangileri tamamlandı?
7.  Eksik veya riskli kalan bir nokta var mı?

İlk görev: Mevcut projeyi ve bu dosyayı incele. **Kod yazmadan önce
yalnızca Aşama 0 için plan ve veritabanı tasarım değerlendirmesi sun.**
