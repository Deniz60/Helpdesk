# 🎧 Helpdesk Pro — Kurumsal Destek Talebi ve Bilet Yönetim Sistemi

Helpdesk Pro, modern kurumlar ve teknik destek ekipleri için geliştirilmiş; müşteri taleplerini toplama, agent ataması yapma, durum takibi, dahili notlar (internal notes), güvenli dosya eki (private attachment), e-posta/veritabanı bildirimleri ve RESTful API sunan uçtan uca mimariye sahip bir **Laravel Destek Talebi Yönetim Sistemi**dir.

---

## 🚀 Özellikler

- **Authentication & Rol Yönetimi (RBAC):**
  - `Customer` (Müşteri), `Agent` (Destek Uzmanı), `Admin` (Yönetici) rollerine özel dinamik dashboard ve yetkilendirmeler.
  - Rol bilgisi PHP Enum (`UserRole`) ile tip-güvenli cast edilmektedir.
- **Ticket CRUD & Yetkilendirme:**
  - **Müşteri:** Yalnızca kendi oluşturduğu biletleri görür ve yönetir (`1-N customer_id`).
  - **Agent:** Yalnızca kendisine atanmış biletleri görür ve yönetir (`1-N agent_id`).
  - **Admin:** Sistemdeki tüm biletleri görüntüler, istediği destek uzmanını biletlere atar.
  - Yetkilendirme `TicketPolicy` ve Model Scope (`scopeVisibleTo`) mimarisiyle sağlanmaktadır.
- **Gelişmiş Yorum & Dahili Not Sistemi (Internal Notes):**
  - Müşteriler bilet altına genel yanıt yazabilir.
  - Destek ekibi (Agent/Admin) müşteriye görünmeyen **Dahili Not (Internal Note)** bırakabilir.
  - Dahili notlar veritabanı ve model seviyesinde (`Comment::scopeVisibleTo`) müşterilere tam gizlidir.
- **Güvenli Özel Dosya Yükleme (Private Attachment):**
  - Dosyalar `public` klasörüne konulmaz; `storage/app/private/attachments` dizininde saklanır.
  - Doğrudan URL erişimi yoktur. Dosya indirmeleri `GET /attachments/{attachment}/download` rotası üzerinden `AttachmentPolicy` kontrolleriyle yetkilendirilir.
  - Sadece izin verilen dosya türleri (`jpg, png, pdf, doc, docx, zip, txt`) ve maks. 5 MB dosya boyutu kabul edilir.
- **Arama, Filtreleme & Pagination:**
  - Konu/açıklama içi metin arama.
  - Durum (`status`), Öncelik (`priority`), Kategori (`category_id`) filtreleri.
  - Filtreleme mantığı `Ticket::scopeFilter` modeli üzerinde encapsulation edilmiştir.
  - Sayfalamada mevcut filtre parametreleri `paginate(10)->withQueryString()` ile korunur.
- **Durum Yönetimi, Event & Notification (Queue):**
  - Bilet durumu gerçekten değiştiğinde `TicketStatusChanged` event'i tetiklenir (aynı status kaydında spam engellenir).
  - Yorum eklendiğinde `CommentCreated` event'i tetiklenir.
  - Bildirimler `ShouldQueue` ile `database` queue üzerinden asenkron gönderilir.
  - Yorum yazan kişiye kendi bildirimi gönderilmez (anti-spam). Dahili notlarda müşteriye bildirim atılmaz.
- **Laravel Sanctum RESTful API:**
  - Token tabanlı API kimlik doğrulama (`POST /api/login`, `POST /api/logout`).
  - API yanıtlarında hassas verileri gizleyen ve `whenLoaded` ile N+1'i önleyen `TicketResource` / `UserResource` mimarisi.
- **59 Otomatik Test — Tamamı Başarılı:**
  - 59 adet Feature & Unit testinin tamamı başarıyla geçmektedir.

---

## 🛠️ Kullanılan Teknolojiler

- **Backend Framework:** Laravel 12.x / PHP 8.2+
- **Frontend / UI:** Blade, Tailwind CSS, Alpine.js (Laravel Breeze)
- **API Authentication:** Laravel Sanctum 4.x
- **Veritabanı & ORM:** SQLite / MySQL / MariaDB (Eloquent ORM)
- **Kuyruk & Mail:** Database Queue Driver, Log Mail Driver
- **Test Framework:** PHPUnit / Laravel Testing Tools

---

## 📦 Sıfırdan Kurulum Adımları

Projeyi lokal ortamınızda çalıştırmak için aşağıdaki adımları takip ediniz:

### 1. Depoyu Klonlayın ve Proje Dizinine Girin
```bash
git clone <repository-url> helpdesk
cd helpdesk
```

### 2. Bağımlılıkları Yükleyin
```bash
composer install
npm install
```

### 3. Ortam Dosyasını Hazırlayın ve Uygulama Anahtarını Üretin
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Veritabanını Oluşturun ve Verileri Yükleyin (Migration & Seeder)
```bash
php artisan migrate:fresh --seed
```

### 5. Frontend Varlıklarını Derleyin & Geliştirme Sunucularını Başlatın
Ayrı terminallerde aşağıdaki komutları çalıştırın:

**Terminal 1 (Vite Assets):**
```bash
npm run dev
```

**Terminal 2 (Laravel Web Server):**
```bash
php artisan serve
```

**Terminal 3 (Background Queue Worker - Bildirimler & Mailler için):**
```bash
php artisan queue:work
```

Uygulama Varsayılan Adresi: `http://localhost:8000`

---

## 👤 Demo Kullanıcılar & Giriş Bilgileri

Geliştirme ve test süreçlerinde kullanabilmeniz için `DatabaseSeeder` ile varsayılan 3 demo hesabı oluşturulmuştur:

| Rol | E-posta Adresi | Şifre | Erişim Yetkisi |
|-----|----------------|-------|----------------|
| **Yönetici (Admin)** | `admin@helpdesk.test` | `password` | Tüm biletler, Agent atama, Admin Paneli |
| **Destek Uzmanı (Agent)** | `agent@helpdesk.test` | `password` | Kendisine atanmış biletler, Dahili not ekleme |
| **Müşteri (Customer)** | `customer@helpdesk.test` | `password` | Kendi biletlerini açma, takip etme ve yanıtlama |

> ⚠️ *Not: Bu hesaplar yalnızca demo/test amaçlıdır.*

---

## 🔒 Roller ve Yetki Matrisi

| İşlem | Customer | Agent | Admin |
|-------|:--------:|:-----:|:-----:|
| Yeni Bilet Açma | ✅ | ✅ | ✅ |
| Kendi Biletlerini Görüntüleme | ✅ | ✅ | ✅ |
| Başkasının Biletini Görüntüleme | ❌ | ❌ (Atanmamışsa) | ✅ |
| Bilet Durumu Değiştirme | ❌ | ✅ (Atanmışsa) | ✅ |
| Bilet Agent Atama | ❌ | ❌ | ✅ |
| Genel Yorum Ekleme | ✅ | ✅ | ✅ |
| Dahili Not (Internal Note) Ekleme | ❌ | ✅ | ✅ |
| Dahili Notları Görüntüleme | ❌ | ✅ | ✅ |
| Özel Dosya İndirme (Attachment) | ✅ (Kendi bileti) | ✅ (Atanmış bilet) | ✅ |
| Bileti Silme | ❌ | ❌ | ✅ |

---

## 🔌 RESTful API Dokümantasyonu (Laravel Sanctum)

Tüm korumalı API isteklerinde HTTP Başlıklarında `Accept: application/json` ve `Authorization: Bearer <token>` gönderilmelidir.

### API Endpoint'leri

#### 1. Giriş Yapma & Token Alma
- **HTTP Metodu:** `POST`
- **URL:** `/api/login`
- **Request Body:**
  ```json
  {
    "email": "customer@helpdesk.test",
    "password": "password"
  }
  ```
- **Response (200 OK):**
  ```json
  {
    "message": "Giriş başarılı.",
    "token": "1|xxxxxxxxxxxxxxxxxxxxxxxx",
    "user": {
      "id": 3,
      "name": "Customer User",
      "email": "customer@helpdesk.test",
      "role": { "value": "customer", "label": "Müşteri" }
    }
  }
  ```

#### 2. Çıkış Yapma & Token İptali
- **HTTP Metodu:** `POST`
- **URL:** `/api/logout`
- **Header:** `Authorization: Bearer <token>`
- **Response (200 OK):** `{"message": "Çıkış yapıldı. Token iptal edildi."}`

#### 3. Bilet Listesini Çekme
- **HTTP Metodu:** `GET`
- **URL:** `/api/tickets` (Opsiyonel query params: `?status=open&priority=high&search=fatura`)
- **Header:** `Authorization: Bearer <token>`

#### 4. Yeni Bilet Oluşturma
- **HTTP Metodu:** `POST`
- **URL:** `/api/tickets`
- **Header:** `Authorization: Bearer <token>`
- **Request Body:**
  ```json
  {
    "subject": "API Üzerinden Destek Talebi",
    "category_id": 1,
    "priority": "medium",
    "description": "API entegrasyonunda destek talep ediyorum."
  }
  ```
- **Response (201 Created):** `TicketResource` JSON çıktısı.

#### 5. Tekil Bilet Detayı
- **HTTP Metodu:** `GET`
- **URL:** `/api/tickets/{ticket}`
- **Header:** `Authorization: Bearer <token>`

---

## ⚡ Kuyruk (Queue) ve Bildirim Sistemi

Uygulamada mail ve veritabanı bildirimleri senkron sayfa yüklemelerini yavaşlatmamak için **Database Queue** mimarisiyle çalışır.

### Local Mail Testi
.env dosyasında `MAIL_MAILER=log` ayarlanmıştır. Gönderilen tüm e-postalar sayfa yüklenmesini engellemeden arka planda `storage/logs/laravel.log` dosyasına yazılır.

### Kuyruk Çalıştırıcısı (Worker)
Bildirimlerin işlenmesi için arka planda queue worker çalışmalıdır:
```bash
php artisan queue:work
```

---

## 🧪 Otomatik Testler

Projede unit, integration ve API feature testleri mevcuttur. Testleri çalıştırmak için:

```bash
php artisan test
```

### Test Sonuçları (Summary)
```bash
PASS  Tests\Unit\ExampleTest (1)
PASS  Tests\Feature\Api\AuthApiTest (4)
PASS  Tests\Feature\Api\TicketApiTest (6)
PASS  Tests\Feature\AttachmentTest (5)
PASS  Tests\Feature\Auth\AuthenticationTest (4)
PASS  Tests\Feature\Auth\EmailVerificationTest (3)
PASS  Tests\Feature\Auth\PasswordConfirmationTest (3)
PASS  Tests\Feature\Auth\PasswordResetTest (4)
PASS  Tests\Feature\Auth\PasswordUpdateTest (2)
PASS  Tests\Feature\Auth\RegistrationTest (2)
PASS  Tests\Feature\CommentTest (5)
PASS  Tests\Feature\EventNotificationTest (5)
PASS  Tests\Feature\ExampleTest (1)
PASS  Tests\Feature\ProfileTest (5)
PASS  Tests\Feature\TicketFilterTest (4)
PASS  Tests\Feature\TicketTest (5)

Tests:    59 passed (157 assertions)
Duration: 3.12s
```

---

## 🛡️ Güvenlik Kontrolleri

- **CSRF Koruması:** Tüm Blade formlarında `@csrf` mevcuttur.
- **XSS & Injection Koruması:** Blade HTML escaping ve Eloquent PDO sorgu bağlama kullanılır.
- **Sanctum Auth:** API rotaları `auth:sanctum` ile korunan token mekanizmasına sahiptir.
- **Dahili Not Gizliliği:** Model scope seviyesinde müşterilere kapalıdır.
- **Özel Dosya Güvenliği:** Yüklemeler private storage alanında tutulur, doğrudan URL erişimi yoktur; erişim Policy denetimindedir.
