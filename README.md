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
  - **Admin:** Sistemdeki tüm biletleri görüntüler, yalnızca `Agent` rolündeki destek uzmanlarını biletlere atar.
  - Yetkilendirme `TicketPolicy` ve Model Scope (`scopeVisibleTo`) mimarisiyle sağlanmaktadır.
- **Gelişmiş Yorum & Dahili Not Sistemi (Internal Notes):**
  - Müşteriler bilet altına genel yanıt yazabilir.
  - Destek ekibi (Agent/Admin) müşteriye görünmeyen **Dahili Not (Internal Note)** bırakabilir.
  - Dahili notlar veritabanı ve model seviyesinde (`Comment::scopeVisibleTo`) müşterilere tam gizlidir.
- **Güvenli Özel Dosya Yükleme (Private Attachment):**
  - Dosyalar `public` klasörüne konulmaz; `storage/app/private/attachments` dizininde saklanır.
  - Doğrudan URL erişimi yoktur. Dosya indirmeleri `GET /attachments/{attachment}/download` rotası üzerinden `AttachmentPolicy` kontrolleriyle yetkilendirilir.
  - Müşteriler Dahili Notlara eklenen dosyaları hiçbir şekilde indiremez.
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
  - Token tabanlı API kimlik doğrulama (`POST /api/login`, `POST /api/logout`) ve rate-limiting güvenliği.
  - API yanıtlarında hassas verileri gizleyen ve `whenLoaded` ile N+1'i önleyen `TicketResource` / `UserResource` mimarisi.
- **Otomatik Testler:**
  - 64 adet Feature & Unit testinin tamamı başarıyla geçmektedir.

---

## 🛠️ Kullanılan Teknolojiler

- **Backend Framework:** Laravel 12.x / PHP 8.2+
- **Frontend / UI:** Blade, Tailwind CSS, Alpine.js (Laravel Breeze)
- **API Authentication:** Laravel Sanctum 4.x
- **Veritabanı & ORM:** SQLite (Aktif / Varsayılan: `database/database.sqlite`) (Eloquent ORM)
- **Kuyruk & Mail:** Database Queue Driver, Log Mail Driver
- **Test Framework:** PHPUnit / Laravel Testing Tools

---

## 📦 Sıfırdan Kurulum Adımları

Projeyi lokal ortamınızda çalıştırmak için aşağıdaki adımları takip ediniz:

### 1. Depoyu Klonlayın ve Proje Dizinine Girin
```bash
git clone https://github.com/Deniz60/Helpdesk.git helpdesk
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
php artisan migrate --seed
```

> 💡 **Not:** Geliştirme ortamında veritabanını tamamen sıfırlamak ve demo verileri yeniden yüklemek isterseniz:
> ```bash
> php artisan migrate:fresh --seed
> ```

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

## 👥 Varsayılan Kullanıcı Hesapları (Seeder)

Veritabanı seeded edildikten sonra aşağıdaki hazır hesaplarla giriş yapabilirsiniz:

| Rol | E-posta | Şifre | Yetki Tanımı |
|---|---|---|---|
| **Admin** | `admin@helpdesk.test` | `password` | Tüm talepleri görüntüleme, agent atama, tüm yetkiler |
| **Agent 1** | `agent1@helpdesk.test` | `password` | Kendisine atanmış talepleri yönetme, dahili not yazma |
| **Agent 2** | `agent2@helpdesk.test` | `password` | Kendisine atanmış talepleri yönetme, dahili not yazma |
| **Müşteri 1** | `customer1@helpdesk.test` | `password` | Kendi açtığı talepleri görüntüleme, yanıt yazma |
| **Müşteri 2** | `customer2@helpdesk.test` | `password` | Kendi açtığı talepleri görüntüleme, yanıt yazma |

---

## 🔌 API Dokümantasyonu (Sanctum REST API)

API istekleri `Accept: application/json` başlığı içermelidir.

#### 1. API Login (Token Alma & Throttle Koruması)
- **HTTP Metodu:** `POST`
- **URL:** `/api/login`
- **Rate Limit:** Dakikada maksimum 5 hatalı/giriş denemesi.
- **Request Body:**
  ```json
  {
    "email": "customer1@helpdesk.test",
    "password": "password"
  }
  ```
- **Response (200 OK):**
  ```json
  {
    "message": "Giriş başarılı.",
    "token": "1|token_string_here",
    "user": {
      "id": 4,
      "name": "Müşteri 1",
      "email": "customer1@helpdesk.test",
      "role": "customer"
    }
  }
  ```

#### 2. API Logout
- **HTTP Metodu:** `POST`
- **URL:** `/api/logout`
- **Header:** `Authorization: Bearer <token>`

#### 3. Bilet Listesini Çekme
- **HTTP Metodu:** `GET`
- **URL:** `/api/tickets` (Opsiyonel query params: `?status=open&priority=high&search=fatura`)
- **Header:** `Authorization: Bearer <token>`

#### 4. Yeni Bilet Oluşturma
- **HTTP Metodu:** `POST`
- **URL:** `/api/tickets`
- **Header:** `Authorization: Bearer <token>`

#### 5. Tekil Bilet Detayı
- **HTTP Metodu:** `GET`
- **URL:** `/api/tickets/{ticket}`
- **Header:** `Authorization: Bearer <token>`

---

## 📄 Lisans

Bu proje [MIT Lisansı](LICENSE) altında lisanslanmıştır.
