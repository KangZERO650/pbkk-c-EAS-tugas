# PRODUCT REQUIREMENTS DOCUMENT

## TIKETIN
### Online Ticket Booking & Management System
Aplikasi Pemesanan Tiket Online  
Berbasis CodeIgniter 4 (CI4), PHP 8.3, PostgreSQL 16, Bootstrap 5.3, dan Docker Compose  

**Versi Dokumen:** 2.0 *(As-Built & Design Overhaul)*  
**Tanggal:** 17 Desember 2026  
**Status:** Implemented & Verified *(Baseline awal v1.0 diarsipkan di `PRD_original.md`)*  

---

### Informasi Dokumen

| Atribut | Keterangan |
| --- | --- |
| Nama Produk | TIKETIN – Online Ticket Booking & Management System |
| Jenis Produk | Aplikasi web pemesanan dan pengelolaan tiket |
| Framework Backend | CodeIgniter 4 (`v4.7.6`) + PHP 8.3 |
| Database | PostgreSQL 16 (`postgres:16-alpine`, SQL DB-agnostic) |
| Frontend & Design System | HTML5, CSS3, JavaScript, Bootstrap 5.3 — *Box-Office Transit & Ticket Stub* (Graphite & Hanko Vermilion) |
| Runtime & Container | Docker Compose (`tiketin` `php:8.3-apache` + `tiketin-db` `postgres:16-alpine`) |
| Versi PRD | 2.0 (Pembaruan dari v1.0 pada `PRD_original.md`) |
| Tanggal | 17 Desember 2026 |
| Status | Implementasi lengkap (Ticket01–Ticket06 + Full Visual Overhaul) & lulus 14 suite PHPUnit |

---

Dokumen ini mendefinisikan kebutuhan produk, ruang lingkup, aktor, fitur, aturan bisnis, rancangan data, arsitektur, sistem desain UI/UX, routing, pengujian, dan deployment **TIKETIN** sesuai kondisi aktual aplikasi yang telah dibangun dan diverifikasi. Dokumen kebutuhan awal sebelum implementasi dan overhaul visual tersimpan utuh di `PRD_original.md`.

### Daftar Isi

- 1. Project Overview
- 2. Product Objectives
- 3. User Roles & Permissions
- 4. Functional Requirements
- 5. Business Process & Workflow
- 6. Non-Functional Requirements
- 7. System Architecture & Technology Stack
- 8. Database Design & ERD
- 9. UI/UX Requirements (*Box-Office Transit & Ticket Stub*)
- 10. API & Routing Requirements
- 11. Business Rules & System Logic
- 12. Testing Requirements & Verification Matrix
- 13. Development Roadmap & Realisasi
- 14. Deployment Requirements (Docker Compose & Production)
- 15. MVP Scope & Future Development
- 16. Acceptance Criteria
- 17. Assumptions & Constraints
- 18. Ringkasan Arsitektur & Pemeliharaan
- 19. Daftar Artefak & Referensi Dokumen

---

### 1. Project Overview

#### 1.1 Latar Belakang
Pemesanan tiket secara konvensional memiliki kendala berupa proses transaksi manual, keterbatasan informasi ketersediaan tiket secara real-time, kesulitan pengelolaan data pemesanan, serta validasi tiket di pintu masuk yang rawan duplikasi. TIKETIN dikembangkan sebagai platform web terintegrasi untuk membantu pelanggan mencari acara, memilih kategori tiket, melakukan pemesanan dan pembayaran terverifikasi, serta memperoleh tiket elektronik (e-ticket) ber-QR Code.

#### 1.2 Deskripsi Produk
TIKETIN adalah aplikasi web dengan arsitektur client-server berbasis **CodeIgniter 4 (`v4.7.6`)** dan **PHP 8.3** dengan **PostgreSQL 16** sebagai database utama (menggantikan MySQL/MariaDB pada draf v1.0 sambil menjaga query SQL tetap *DB-agnostic*), dikemas dalam **Docker Compose** (2 container: `tiketin` dan `tiketin-db`). Pengelola memperoleh Management Portal untuk mengelola pengguna, kategori acara, acara, kategori tiket, transaksi booking, pembayaran, e-ticket, validasi check-in QR, dan 7 jenis laporan PDF/Excel.

#### 1.3 Jenis Tiket (5 Kategori Seed Utama)
* Seminar & Workshop (`seminar-workshop`).
* Konser & Pertunjukan (`konser-pertunjukan`).
* Kegiatan Pendidikan (`kegiatan-pendidikan`).
* Festival & Pameran (`festival-pameran`).
* Kegiatan Komunitas (`kegiatan-komunitas`).

#### 1.4 Product Vision
Menjadi platform pemesanan dan pengelolaan tiket digital yang presisi, aman, transparan, dan efisien bagi penyelenggara maupun pelanggan—dengan pengalaman visual setara loket cetak modern (*Box-Office Transit & Ticket Stub*).

#### 1.5 Ruang Lingkup Modul

| Modul | Deskripsi Implementasi |
| --- | --- |
| Authentication & RBAC | Registrasi customer, login, logout, lupa & reset password (token SHA-256), manajemen profil, dan RBAC 4 role (`AuthFilter`, `RoleFilter`). |
| User & Category Management | CRUD pengguna, aktivasi/nonaktivasi akun, konfigurasi aplikasi, serta CRUD master kategori acara (khusus Super Admin). |
| Event Management | CRUD acara, upload/preview/hapus thumbnail poster (`16:10`), penugasan `event_officers`, publikasi (`draft`/`published`/`archived`), katalog publik & pencarian. |
| Ticket Management | CRUD kategori tiket, harga, kuota, batas per transaksi, periode penjualan, status aktif/nonaktif, dan penandaan otomatis habis terjual (`Sold`). |
| Booking | Checkout, reservasi stok atomik (`SELECT ... FOR UPDATE`), nomor booking unik, countdown batas bayar, pembatalan, riwayat transaksi, dan Spark command `bookings:release-expired`. |
| Payment | Pembuatan tagihan, webhook callback HMAC-SHA256 (`X-Tiketin-Signature`), idempotency `gateway_event_id`, audit `payment_logs`, sandbox simulator (dev), dan verifikasi manual Admin/Organizer. |
| E-Ticket | Penerbitan otomatis e-ticket unik + QR Code (`chillerlan/php-qrcode`) setelah status `Paid`, tampilan kartu *die-cut stub* di portal customer, dan unduh PDF offline (`Dompdf`). |
| QR Validation | Portal Officer Scanner berbasis kamera (`html5-qrcode`) dan input manual, validasi atomik anti-double scan, serta pencatatan riwayat `check_ins`. |
| Reporting & Dashboard | Dashboard KPI + grafik tren pendapatan 7 hari (`Chart.js`) dan 7 jenis laporan PRD (`FR-061`–`FR-067`) dengan ekspor PDF (`Dompdf`) & Excel `.xlsx` (`PhpSpreadsheet`). |

---

### 2. Product Objectives
* Mempermudah masyarakat mencari dan memesan tiket acara secara online.
* Menyediakan informasi jadwal, lokasi, dan sisa kuota tiket secara transparan dan real-time.
* Mengotomatisasi reservasi kuota, pemrosesan pembayaran, dan penerbitan e-ticket PDF ber-QR Code.
* Mengurangi penggunaan tiket fisik serta mencegah overselling dan pemakaian tiket ganda.
* Mempermudah penyelenggara mengelola acara, kategori tiket, transaksi, peserta, dan petugas gerbang.
* Menyediakan 7 laporan operasional dan keuangan terintegrasi dalam format PDF dan Excel (`.xlsx`).

#### 2.1 Key Performance Indicators

| Indikator | Target Awal |
| --- | --- |
| Keberhasilan transaksi | ≥ 95% |
| Waktu respons halaman | ≤ 3 detik |
| Akurasi stok tiket | 100% (dijamin lewat transaksi DB & row locking) |
| Penerbitan e-ticket | ≤ 1 menit setelah pembayaran terverifikasi (instan pada callback `Paid`) |
| Validasi QR Code | ≤ 3 detik |
| Ketersediaan sistem | ≥ 99% |

Target KPI merupakan sasaran operasional yang perlu divalidasi lanjutan saat pengujian beban (*load testing*) pada infrastruktur produksi.

---

### 3. User Roles & Permissions

| Role | Slug Filter | Tanggung Jawab |
| --- | --- | --- |
| Super Admin | `admin` | Akses penuh terhadap pengguna, master kategori acara, seluruh acara, tiket, transaksi, pengaturan sistem, validasi QR, dan laporan. |
| Event Organizer | `organizer` | Mengelola acara miliknya (`organizer_id`), kategori tiket, penugasan petugas, booking/pembayaran terkait, validasi QR, dan laporan acara yang dikelolanya. |
| Ticket Officer | `officer` | Memindai QR Code pada `/officer/scanner`, memvalidasi keaslian tiket, dan memantau riwayat check-in pada acara yang ditugaskan di `event_officers`. |
| Customer | `customer` | Mencari acara, melakukan checkout & pembayaran, mengelola profil, melihat riwayat booking, dan mengunduh e-ticket PDF. |

| Fitur | Admin | Organizer | Officer | Customer |
| --- | --- | --- | --- | --- |
| Dashboard | Ya | Ya (scope sendiri) | Scanner Portal | Ya |
| Kelola pengguna & settings | Ya | Tidak | Tidak | Tidak |
| Master kategori acara | Ya | Tidak | Tidak | Tidak |
| Kelola acara | Ya | Ya* | Tidak | Tidak |
| Kelola kategori tiket | Ya | Ya* | Tidak | Tidak |
| Pemesanan & riwayat | Ya | Ya* | Tidak | Ya (milik sendiri) |
| Verifikasi pembayaran | Ya | Ya* | Tidak | Simulasi sandbox (dev) |
| Validasi QR (`/officer/scanner`) | Ya | Ya* | Ya* | Tidak |
| Laporan PDF / Excel | Ya | Ya* | Tidak | Riwayat sendiri |

*\*Event Organizer dibatasi kepemilikan `events.organizer_id` dan Ticket Officer dibatasi penugasan pada tabel `event_officers` (penolakan mengembalikan HTTP `403`).*

---

### 4. Functional Requirements

#### 4.1 Authentication & Authorization

| ID | Kebutuhan Fungsional | Prioritas | Status Implementasi |
| --- | --- | --- | --- |
| FR-001 | Pengguna dapat melakukan registrasi akun Customer. | High | Terimplementasi (`AuthController::processRegister`) |
| FR-002 | Login menggunakan email dan password. | High | Terimplementasi (`AuthController::processLogin`) |
| FR-003 | Pengguna dapat logout (`POST /logout` + CSRF). | High | Terimplementasi (`AuthController::logout`) |
| FR-004 | Fitur lupa dan reset password. | Medium | Terimplementasi (token hash SHA-256 + kedaluwarsa + *dev reset URL preview*) |
| FR-005 | Admin dapat mengelola akun pengguna (CRUD). | High | Terimplementasi (`UserController`) |
| FR-006 | Sistem menerapkan Role-Based Access Control (RBAC). | High | Terimplementasi (`AuthFilter`, `RoleFilter`, isolasi `organizer_id` & `user_id`) |
| FR-007 | Admin dapat mengaktifkan atau menonaktifkan akun. | Medium | Terimplementasi (`POST /admin/users/{id}/toggle-status`, akun `inactive` ditolak login) |

#### 4.2 Event Management

| ID | Kebutuhan Fungsional | Prioritas | Status Implementasi |
| --- | --- | --- | --- |
| FR-008 | Menambahkan data acara baru. | High | Terimplementasi (`EventController::store`) |
| FR-009 | Mengubah informasi acara. | High | Terimplementasi (`EventController::update`) |
| FR-010 | Menghapus atau mengarsipkan acara. | High | Terimplementasi (soft delete + arsip di `EventController::delete`) |
| FR-011 | Mengunggah, pratinjau, dan menghapus poster/thumbnail acara. | Medium | Terimplementasi (JPG/PNG/WEBP ≤ 2 MB, live preview `16:10`, checkbox `remove_poster`, proteksi `.htaccess` tolak `.php`) |
| FR-012 | Menentukan kategori acara (master CRUD oleh Admin). | High | Terimplementasi (`EventCategoryController`) |
| FR-013 | Menentukan tanggal dan waktu mulai/selesai acara. | High | Terimplementasi |
| FR-014 | Menentukan lokasi/venue dan alamat lengkap acara. | High | Terimplementasi |
| FR-015 | Mengatur status publikasi acara (`draft`, `published`, `archived`). | High | Terimplementasi |
| FR-016 | Menampilkan daftar acara kepada pelanggan (`/` & `/events`). | High | Terimplementasi (`HomeController`, `EventController::index`) |
| FR-017 | Menyediakan pencarian dan filter acara (`q`, `category`, paginasi). | Medium | Terimplementasi (portabel PostgreSQL `LOWER(...) LIKE`) |

Atribut tabel `events`: `id`, `organizer_id`, `category_id`, `event_name`, `slug`, `description`, `poster`, `event_date`, `start_time`, `end_time`, `venue`, `address`, `status`, `created_at`, `updated_at`, `deleted_at`.

#### 4.3 Ticket Management

| ID | Kebutuhan Fungsional | Prioritas | Status Implementasi |
| --- | --- | --- | --- |
| FR-018 | Membuat kategori tiket per acara. | High | Terimplementasi (`TicketController::store`) |
| FR-019 | Menentukan harga tiket. | High | Terimplementasi |
| FR-020 | Menentukan kuota tiket. | High | Terimplementasi |
| FR-021 | Menentukan periode penjualan (`sale_start`, `sale_end`). | High | Terimplementasi (`TicketService::getAvailabilityInfo`) |
| FR-022 | Mengatur jumlah maksimal pembelian per transaksi (`max_per_order`). | Medium | Terimplementasi |
| FR-023 | Menampilkan sisa tiket tersedia secara real-time. | High | Terimplementasi (`TicketService::summarizeEventTickets`) |
| FR-024 | Menghentikan penjualan saat kuota habis dan menandai status `Sold`. | High | Terimplementasi (validasi server + visual *Engineered Tear-Out `Sold`* saat `quota > 0 && available_qty <= 0`) |
| FR-025 | Mengatur status aktif/nonaktif kategori tiket. | Medium | Terimplementasi (`POST /admin/tickets/{id}/toggle-status`) |

#### 4.4 Booking / Pemesanan

| ID | Kebutuhan Fungsional | Prioritas | Status Implementasi |
| --- | --- | --- | --- |
| FR-026 | Menampilkan detail acara (`/events/{slug}`). | High | Terimplementasi (`EventController::show`) |
| FR-027 | Memilih kategori tiket pada halaman checkout. | High | Terimplementasi (`BookingController::checkout`) |
| FR-028 | Menentukan jumlah tiket sesuai `max_per_order` dan stok tersedia. | High | Terimplementasi |
| FR-029 | Menghitung total pembayaran otomatis (subtotal + biaya admin - diskon). | High | Terimplementasi (kalkulasi server di `BookingService` + pratinjau live JS) |
| FR-030 | Mengisi data pemesan/peserta (`attendee_name`, `attendee_email`). | High | Terimplementasi |
| FR-031 | Menghasilkan nomor booking unik (`booking_code`). | High | Terimplementasi |
| FR-032 | Menyimpan data pemesanan & mereservasi stok secara atomik. | High | Terimplementasi (`SELECT ... FOR UPDATE` di `BookingService`) |
| FR-033 | Menentukan batas waktu pembayaran (`BOOKING_EXPIRY_MINUTES`, default 15 menit). | High | Terimplementasi (dengan countdown live di halaman detail booking) |
| FR-034 | Membatalkan booking yang kedaluwarsa & melepas stok `reserved_qty`. | High | Terimplementasi (auto-release + CLI `php spark bookings:release-expired`) |
| FR-035 | Menampilkan riwayat pemesanan customer & manajemen. | High | Terimplementasi (`BookingController::index`, `detail`, `adminIndex`, `adminDetail`) |

#### 4.5 Payment / Pembayaran

| ID | Kebutuhan Fungsional | Prioritas | Status Implementasi |
| --- | --- | --- | --- |
| FR-036 | Menampilkan ringkasan tagihan dan referensi aktif. | High | Terimplementasi |
| FR-037 | Membuat/mengganti transaksi pembayaran (`POST /customer/payments`). | High | Terimplementasi (`PaymentController::create`) |
| FR-038 | Integrasi alur payment gateway (webhook + sandbox simulator dev). | Medium | Terimplementasi (endpoint webhook siap produksi + simulator dev) |
| FR-039 | Menerima notifikasi pembayaran (`POST /webhooks/payment`, bebas CSRF). | High | Terimplementasi (`PaymentController::webhook`) |
| FR-040 | Memvalidasi callback pembayaran menggunakan HMAC-SHA256 (`X-Tiketin-Signature`). | High | Terimplementasi (`PaymentService::computeSignature`) |
| FR-041 | Mengubah status pembayaran & booking otomatis (`reserved_qty → sold_qty`). | High | Terimplementasi (idempotent via `gateway_event_id`) |
| FR-042 | Menyimpan histori pembayaran dan audit log (`payments`, `payment_logs`). | High | Terimplementasi |
| FR-043 | Menangani pembayaran gagal atau kedaluwarsa. | High | Terimplementasi |
| FR-044 | Menyediakan bukti transaksi & verifikasi manual Admin/Organizer. | Medium | Terimplementasi (`POST /admin/payments/{id}/verify`) |

Metode pembayaran: `virtual_account`, `qris`, `e_wallet`, `bank_transfer`, dan `manual`. Status: `Pending`, `Paid`, `Failed`, `Expired`, dan `Refunded`.

#### 4.6 E-Ticket

| ID | Kebutuhan Fungsional | Prioritas | Status Implementasi |
| --- | --- | --- | --- |
| FR-045 | Menghasilkan e-ticket otomatis setelah pembayaran terverifikasi (`Paid`). | High | Terimplementasi (`QRCodeService` dipicu dari `PaymentService`) |
| FR-046 | Menghasilkan kode tiket unik (`ticket_code`). | High | Terimplementasi |
| FR-047 | Membuat QR Code untuk setiap tiket (`chillerlan/php-qrcode`). | High | Terimplementasi (token acak kriptografis + data URI) |
| FR-048 | Menampilkan e-ticket pada akun pelanggan (`/customer/tickets`). | High | Terimplementasi (kartu *die-cut stub* + proteksi kepemilikan) |
| FR-049 | Mengunduh e-ticket dalam format PDF (`/customer/tickets/{code}/pdf`). | High | Terimplementasi (`Dompdf`, offline `DejaVu Sans`, proteksi `403` akun lain) |
| FR-050 | Mengirim e-ticket melalui email (SMTP eksternal). | Medium | *Ditunda ke rilis lanjutan (Future Development)* — e-ticket langsung tersedia di portal & PDF |
| FR-051 | Menampilkan informasi lengkap acara & peserta pada e-ticket. | High | Terimplementasi |

#### 4.7 QR Code Validation

| ID | Kebutuhan Fungsional | Prioritas | Status Implementasi |
| --- | --- | --- | --- |
| FR-052 | Petugas dapat login dan membuka portal `/officer/scanner`. | High | Terimplementasi |
| FR-053 | Petugas dapat memindai QR Code via kamera (`html5-qrcode`) atau input manual. | High | Terimplementasi (`ValidationController::scanner`) |
| FR-054 | Sistem memeriksa keaslian tiket dan penugasan `event_officers`. | High | Terimplementasi (`ValidationController::validateQr`) |
| FR-055 | Sistem memeriksa status pembayaran booking terkait (`Paid`). | High | Terimplementasi |
| FR-056 | Sistem memeriksa status penggunaan tiket (`Valid` vs `Used`/`Cancelled`). | High | Terimplementasi |
| FR-057 | Sistem mengubah status tiket menjadi `Used` secara atomik. | High | Terimplementasi (`SELECT ... FOR UPDATE`) |
| FR-058 | Sistem menolak tiket yang sudah digunakan (`already_used`). | High | Terimplementasi |
| FR-059 | Sistem mencatat waktu, petugas, dan status check-in di `check_ins`. | High | Terimplementasi |
| FR-060 | Admin dan Organizer dapat melihat rekap kehadiran. | Medium | Terimplementasi (Dashboard KPI + Laporan Kehadiran) |

#### 4.8 Reporting

| ID | Laporan | Format | Status Implementasi |
| --- | --- | --- | --- |
| FR-061 | Daftar acara (`events`) | PDF / Excel (`.xlsx`) | Terimplementasi (`ReportService`) |
| FR-062 | Penjualan tiket (`ticket_sales`) | PDF / Excel (`.xlsx`) | Terimplementasi |
| FR-063 | Transaksi pembayaran (`payments`) | PDF / Excel (`.xlsx`) | Terimplementasi |
| FR-064 | Pendapatan per acara (`revenue_per_event`) | PDF / Excel (`.xlsx`) | Terimplementasi |
| FR-065 | Penjualan per kategori tiket (`sales_by_ticket_category`) | PDF / Excel (`.xlsx`) | Terimplementasi |
| FR-066 | Daftar peserta (`attendees`) | PDF / Excel (`.xlsx`) | Terimplementasi |
| FR-067 | Kehadiran peserta (`attendance`) | PDF / Excel (`.xlsx`) | Terimplementasi |
| FR-068 | Dashboard statistik & grafik tren 7 hari | Web Dashboard (`Chart.js`) | Terimplementasi (`DashboardController::admin`) |

---

### 5. Business Process & Workflow

#### 5.1 Alur End-to-End
* Admin/Organizer membuat acara, mengunggah thumbnail poster, mengatur kategori tiket & kuota, serta menugaskan Ticket Officer (`event_officers`).
* Customer mencari acara di Beranda (`/`) atau Katalog (`/events`), lalu membuka detail acara (`/events/{slug}`).
* Saat checkout, sistem mengunci baris kategori tiket (`SELECT ... FOR UPDATE`), memeriksa stok & batas `max_per_order`, lalu membuat booking (`Pending`) serta menambah `reserved_qty`.
* Customer memilih metode pembayaran dan menyelesaikan pembayaran (melalui webhook gateway bertanda tangan HMAC-SHA256, sandbox simulator dev, atau verifikasi manual Admin/Organizer).
* Sistem memvalidasi signature & nominal secara idempoten (`gateway_event_id`), memindahkan `reserved_qty → sold_qty`, mengubah status menjadi `Paid`, dan langsung menerbitkan `e_tickets` ber-QR token unik.
* Customer membuka `/customer/tickets` atau mengunduh PDF e-ticket resmi.
* Di lokasi acara, Ticket Officer memindai QR di `/officer/scanner`; sistem memvalidasi secara atomik, mengubah tiket ke `Used`, dan mencatat `check_ins`.
* Booking `Pending` yang melewati `expired_at` dibatalkan otomatis / via `php spark bookings:release-expired` dan mengembalikan `reserved_qty`.
* Admin & Organizer memantau KPI di `/admin/dashboard` serta mengunduh 7 laporan PDF/Excel di `/admin/reports`.

#### 5.2 Booking & Payment Flow
```text
Customer
  |
  v
Pilih Event dan Kategori Tiket
  |
  v
Periksa Stok (SELECT ... FOR UPDATE)
  |-- Tidak tersedia --> Tampilkan stok habis / status Sold
  |
  +-- Tersedia --> Buat Booking (Pending) & Reservasi Stok (reserved_qty += qty)
  |
  v
Proses Pembayaran (Webhook HMAC / Sandbox / Verifikasi Manual)
  |
  v
Pembayaran berhasil?
  / \
Ya   Tidak
 |     |
 v     v
Validasi Signature & Idempotency   Periksa Expired (expired_at)
 |                                   / \
 v                               Belum  Ya
Update Paid (reserved -> sold)     |     |
 |                                 v     v
 v                              Tunggu  Batalkan Booking (Expired)
Generate E-Ticket & QR Token            & Lepas Stok (reserved_qty -= qty)
 |
 v
E-Ticket & PDF Siap Dipindai
```

---

### 6. Non-Functional Requirements

| ID | Kategori | Kebutuhan & Implementasi |
| --- | --- | --- |
| NFR-001 | Performance | Halaman utama dimuat cepat tanpa build-step Node berlebih dan tanpa query N+1 pada katalog. |
| NFR-002 | Security | Password di-hash menggunakan `password_hash(..., PASSWORD_DEFAULT)` dan token reset disimpan dalam bentuk SHA-256 hash. |
| NFR-003 | Security | Halaman transaksi mendukung HTTPS (diterapkan di reverse proxy/web server produksi). |
| NFR-004 | Security | CSRF Protection aktif global di `app/Config/Filters.php`, dengan pengecualian ketat hanya untuk `webhooks/payment` yang wajib HMAC-SHA256. |
| NFR-005 | Security | Validasi input dilakukan di sisi server (Model & Controller validation rules). |
| NFR-006 | Security | Query menggunakan CI4 Query Builder / parameterized queries (bebas SQL Injection), output di-escape dengan `esc()` (bebas XSS), dan `public/uploads/.htaccess` memblokir eksekusi `.php` (HTTP 403). |
| NFR-007 | Reliability | Reservasi stok, pembayaran, penerbitan e-ticket, dan check-in QR dijalankan di dalam database transaction + row locking (`FOR UPDATE`). |
| NFR-008 | Scalability | Desain Service Layer terpisah dan database PostgreSQL 16 siap dikembangkan untuk beban lebih tinggi. |
| NFR-009 | Usability | Antarmuka *Box-Office Transit & Ticket Stub* yang konsisten, kontras tinggi, *tabular numerals*, serta menghormati `prefers-reduced-motion`. |
| NFR-010 | Compatibility | Mendukung browser modern desktop dan mobile. |
| NFR-011 | Responsive | Responsif di desktop, tablet, dan smartphone berbasis grid Bootstrap 5.3 + offcanvas mobile sidebar Admin. |
| NFR-012 | Availability | Target uptime minimal 99% dengan container `restart: unless-stopped` & PostgreSQL healthcheck. |
| NFR-013 | Maintainability | Struktur MVC + Service Layer CodeIgniter 4 yang bersih dan *DB-agnostic*. |
| NFR-014 | Backup | Volume PostgreSQL terpisah (`tiketin_pgdata`) siap untuk backup terjadwal (`pg_dump`). |
| NFR-015 | Audit | Aktivitas autentikasi, transaksi, dan callback dicatat pada `activity_logs` dan `payment_logs`. |

---

### 7. System Architecture & Technology Stack

#### 7.1 Arsitektur Aplikasi & Infrastruktur Docker (2 Container)
```text
CLIENT LAYER
Customer | Super Admin | Event Organizer | Ticket Officer
  |
  v
PRESENTATION LAYER
HTML5 | CSS3 (Box-Office Tokens) | Bootstrap 5.3 | Vanilla JS | Chart.js | DataTables | html5-qrcode
  |
  v
APPLICATION LAYER — CONTAINER "tiketin" (php:8.3-apache, port 8080:80)
CodeIgniter 4.7.6: Routes | Filters (Auth/Role/CSRF) | Controllers | Services | Models | Views | Spark CLI
  |
  v
DATA LAYER — CONTAINER "tiketin-db" (postgres:16-alpine, 127.0.0.1:5433:5432)
PostgreSQL 16 (tiketin_db & tiketin_test, volume: tiketin_pgdata)
  |
  v
LIBRARIES & INTEGRATIONS
chillerlan/php-qrcode (QR) | Dompdf (PDF Offline) | PhpSpreadsheet (Excel) | HMAC-SHA256 Payment Webhook
```

Controller menangani validasi HTTP request/response dan otorisasi rute, Model menangani akses data dan relasi, View (+ reusable partials) menyajikan antarmuka, sedangkan **Service Layer** (`TicketService`, `BookingService`, `PaymentService`, `QRCodeService`, `ReportService`) menampung seluruh logika bisnis krusial.

#### 7.2 Technology Stack

| Komponen | Teknologi & Versi Aktual |
| --- | --- |
| Backend Framework | CodeIgniter 4 (`codeigniter4/framework ^4.7`, terpasang `v4.7.6`) |
| Programming Language | PHP `8.3` (`ext-intl`, `ext-pgsql`, `ext-pdo_pgsql`, `ext-gd`, `ext-zip`) |
| Database | PostgreSQL 16 (`postgres:16-alpine`) — DB utama `tiketin_db` & DB uji `tiketin_test` |
| Frontend | HTML5, CSS3 (`tiketin.css` tanpa build-step Node), Vanilla JavaScript |
| UI Framework & Icon | Bootstrap `5.3.3` & Bootstrap Icons `1.11.3` |
| Typography | `Bricolage Grotesque` (Display/Stamps) + `Plus Jakarta Sans` (Body/UI, `tabular-nums`); `DejaVu Sans` (PDF offline) |
| Data Table & Chart | DataTables `1.13.8` (Bootstrap 5) & Chart.js `4.4.3` |
| QR Code (Generate & Scan) | `chillerlan/php-qrcode ^5.0` (server) & `html5-qrcode 2.3.8` (kamera browser) |
| PDF & Excel Export | `dompdf/dompdf ^3.0` & `phpoffice/phpspreadsheet ^5.12` |
| Automated Testing | `phpunit/phpunit ^10.5.16` (14 test suites: Unit, DB/Service, Feature/HTTP) |
| Payment Integration | Webhook API HMAC-SHA256 (`X-Tiketin-Signature`) + Dev Sandbox Simulator |
| Containerization & Web Server | Docker, Docker Compose, Apache 2 (`mod_rewrite`, `mod_headers`) |
| Version Control | Git & GitHub |

#### 7.3 Struktur Folder Proyek Aktual
```text
Quiz Codeigniter/
├── Dockerfile
├── docker-compose.yml
├── docker/
│   ├── apache.conf
│   ├── php.ini
│   └── postgres/
│       └── init-test-db.sql
├── PRD.md                            # PRD v2.0 (dokumen ini)
├── PRD_original.md                   # Arsip PRD v1.0 original
└── tiketin/
    ├── app/
    │   ├── Commands/
    │   │   └── ReleaseExpiredBookings.php
    │   ├── Config/                   # Routes.php, Filters.php, Database.php, dll.
    │   ├── Controllers/
    │   │   ├── AuthController.php
    │   │   ├── BaseController.php
    │   │   ├── BookingController.php
    │   │   ├── CustomerController.php
    │   │   ├── DashboardController.php
    │   │   ├── ETicketController.php
    │   │   ├── EventCategoryController.php
    │   │   ├── EventController.php
    │   │   ├── HomeController.php
    │   │   ├── PaymentController.php
    │   │   ├── ReportController.php
    │   │   ├── TicketController.php
    │   │   ├── UserController.php
    │   │   └── ValidationController.php
    │   ├── Database/
    │   │   ├── Migrations/           # 13 migrasi PostgreSQL-safe (2026-12-01-000001..000013)
    │   │   └── Seeds/                # RoleSeeder, UserSeeder, EventCategorySeeder, DatabaseSeeder, DemoSeeder
    │   ├── Filters/                  # AuthFilter.php, RoleFilter.php
    │   ├── Models/                   # 13 Model (RoleModel .. ActivityLogModel)
    │   ├── Services/                 # BookingService, PaymentService, TicketService, QRCodeService, ReportService
    │   └── Views/
    │       ├── layouts/              # public.php, admin.php, officer.php
    │       ├── partials/             # event_stub_card.php, sold_tear_out.php
    │       ├── public/               # home.php, events/index.php, events/detail.php
    │       ├── auth/                 # login, register, forgot_password, reset_password
    │       ├── customer/             # dashboard, profile, booking/*, tickets/* (+ pdf_template.php)
    │       ├── admin/                # dashboard, users/*, event_categories/*, events/*, tickets/*, bookings/*, payments/*, etickets/*, reports/* (+ pdf_template.php), settings/*
    │       ├── officer/              # scanner.php
    │       └── errors/html/          # error_403.php, dll.
    ├── public/
    │   ├── assets/
    │   │   ├── css/tiketin.css
    │   │   ├── img/hero-bg.jpg
    │   │   └── js/landing.js
    │   ├── uploads/
    │   │   ├── .htaccess             # HTTP 403 untuk file .php/.phtml/.phar
    │   │   └── posters/
    │   └── index.php
    ├── tests/
    │   ├── unit/
    │   ├── database/
    │   └── feature/
    ├── writable/                     # Volume Docker tiketin_writable
    ├── vendor/                       # Volume Docker tiketin_vendor
    ├── .env                          # Tidak di-track Git
    ├── spark
    └── composer.json
```

---

### 8. Database Design & ERD

Database menggunakan **PostgreSQL 16** dengan 13 tabel relasional yang dibangun melalui 13 migrasi CI4 yang *DB-agnostic* (tanpa `UNSIGNED`, `ENUM`, backtick MySQL, `IFNULL`, `DATE_FORMAT()`, atau `MONTH()`).

| No. | Tabel | Fungsi |
| --- | --- | --- |
| 1 | `roles` | Daftar 4 hak akses RBAC (`Super Admin`, `Event Organizer`, `Ticket Officer`, `Customer`) |
| 2 | `users` | Data pengguna, status akun, serta hash token reset password |
| 3 | `event_categories` | Master kategori acara beserta slug unik |
| 4 | `events` | Data acara, jadwal, venue, poster, dan status publikasi |
| 5 | `ticket_categories` | Kategori tiket per acara, harga, kuota, `reserved_qty`, `sold_qty`, dan periode jual |
| 6 | `event_officers` | Penugasan Ticket Officer terhadap acara tertentu |
| 7 | `bookings` | Transaksi pemesanan, rincian biaya, status, dan batas kedaluwarsa |
| 8 | `booking_items` | Detail tiket dipesan, snapshot `unit_price`, serta data peserta |
| 9 | `payments` | Percobaan transaksi pembayaran dan referensi tagihan |
| 10 | `payment_logs` | Audit log webhook/callback gateway dan idempotency `gateway_event_id` |
| 11 | `e_tickets` | Tiket elektronik unik beserta `qr_token` |
| 12 | `check_ins` | Riwayat pemindaian dan validasi check-in oleh petugas |
| 13 | `activity_logs` | Jejak audit aktivitas autentikasi dan manajemen |

#### 8.1 Ringkasan Struktur Tabel (Sesuai Migrasi Aktual)

| Tabel | Field Utama |
| --- | --- |
| `roles` | `id` (PK), `role_name` (UQ), `description`, `created_at`, `updated_at` |
| `users` | `id` (PK), `role_id` (FK), `name`, `email` (UQ), `password`, `phone`, `status`, `reset_token_hash`, `reset_token_expires_at`, `created_at`, `updated_at`, `deleted_at` |
| `event_categories` | `id` (PK), `category_name` (UQ), `slug` (UQ), `description`, `created_at`, `updated_at`, `deleted_at` |
| `events` | `id` (PK), `organizer_id` (FK), `category_id` (FK), `event_name`, `slug` (UQ), `description`, `poster`, `event_date`, `start_time`, `end_time`, `venue`, `address`, `status`, `created_at`, `updated_at`, `deleted_at` |
| `ticket_categories` | `id` (PK), `event_id` (FK), `ticket_name`, `price`, `quota`, `reserved_qty`, `sold_qty`, `max_per_order`, `sale_start`, `sale_end`, `status`, `created_at`, `updated_at`, `deleted_at` |
| `event_officers` | `id` (PK), `event_id` (FK), `officer_id` (FK), `assigned_at` |
| `bookings` | `id` (PK), `booking_code` (UQ), `user_id` (FK), `event_id` (FK), `booking_date`, `subtotal`, `admin_fee`, `discount`, `total_amount`, `status`, `expired_at`, `created_at`, `updated_at` |
| `booking_items` | `id` (PK), `booking_id` (FK), `ticket_category_id` (FK), `quantity`, `unit_price`, `subtotal`, `attendee_name`, `attendee_email`, `created_at`, `updated_at` |
| `payments` | `id` (PK), `booking_id` (FK), `payment_reference` (UQ), `payment_method`, `amount`, `payment_status`, `paid_at`, `created_at`, `updated_at` |
| `payment_logs` | `id` (PK), `payment_id` (FK nullable, `ON DELETE SET NULL`), `gateway_event_id` (UQ), `payload`, `signature_valid` (BOOLEAN), `processed_at` |
| `e_tickets` | `id` (PK), `booking_item_id` (FK), `ticket_code` (UQ), `attendee_name`, `attendee_email`, `qr_token` (UQ), `status`, `issued_at`, `created_at`, `updated_at` |
| `check_ins` | `id` (PK), `e_ticket_id` (FK), `officer_id` (FK), `checkin_time`, `status` |
| `activity_logs` | `id` (PK), `user_id` (FK nullable), `activity`, `description`, `ip_address`, `created_at` |

#### 8.2 Relasi ERD
`ROLES 1---N USERS`  
`USERS 1---N EVENTS (organizer)`  
`EVENT_CATEGORIES 1---N EVENTS`  
`EVENTS 1---N TICKET_CATEGORIES`  
`USERS 1---N BOOKINGS`  
`EVENTS 1---N BOOKINGS`  
`BOOKINGS 1---N BOOKING_ITEMS`  
`TICKET_CATEGORIES 1---N BOOKING_ITEMS`  
`BOOKINGS 1---N PAYMENTS`  
`PAYMENTS 1---N PAYMENT_LOGS`  
`BOOKING_ITEMS 1---N E_TICKETS`  
`E_TICKETS 1---N CHECK_INS`  
`USERS 1---N CHECK_INS (officer)`  
`USERS 1---N ACTIVITY_LOGS`  
`EVENTS 1---N EVENT_OFFICERS`  
`USERS 1---N EVENT_OFFICERS`  

#### 8.3 Data Rules dan Integritas
* Foreign key aktif di seluruh relasi untuk menjamin integritas referensial.
* Unique index diterapkan pada `users.email`, `event_categories.slug`, `events.slug`, `bookings.booking_code`, `payments.payment_reference`, `payment_logs.gateway_event_id`, `e_tickets.ticket_code`, dan `e_tickets.qr_token`.
* Snapshot harga disimpan di `booking_items.unit_price` saat transaksi dibuat.
* Soft delete (`deleted_at`) diterapkan pada master `users`, `event_categories`, `events`, dan `ticket_categories` agar histori transaksi tetap utuh.
* Satu booking dapat memiliki beberapa percobaan pembayaran, tetapi hanya satu pembayaran sukses (`Paid`) yang dapat menyelesaikan booking.

#### 8.4 Perhitungan Stok
$$\text{Available} = \text{Quota} - \text{Reserved Qty} - \text{Sold Qty}$$

Stok yang direservasi (`reserved_qty`) dikembalikan saat booking kedaluwarsa atau dibatalkan. Ketika pembayaran diverifikasi `Paid`, kuantitas berpindah secara atomik dari `reserved_qty` ke `sold_qty` menggunakan `SELECT ... FOR UPDATE`.

---

### 9. UI/UX Requirements (*Box-Office Transit & Ticket Stub*)

#### 9.1 Design System (Graphite & Hanko Vermilion)
Sistem desain TIKETIN mengadopsi tema **loket tiket fisik & gedung pertunjukan (*Swiss-Japanese Box-Office*)** yang diterapkan seragam di seluruh portal (Publik, Auth, Customer, Admin/Organizer, Officer Scanner, dan 2 template PDF Dompdf) di atas grid Bootstrap 5.3 tanpa build-step Node.

| Token / Elemen | Nilai / Spesifikasi | Peran |
| --- | --- | --- |
| `--ink` (Architectural Graphite) | `#1C1F24` | Teks utama, sidebar Admin, navbar Officer, footer, tombol sekunder, judul & angka harga |
| `--paper` (Gallery Paper) | `#F6F6F5` | Latar kanvas utama (kertas bersih netral) |
| `--stub` (Pure Stub White) | `#FFFFFF` | Permukaan tiket, panel `.surface-panel`, form, dan tabel |
| `--hanko` (Hanko Vermilion) | `#D9381E` (`hover: #B82B14`) | Aksen primer disiplin (≤ 5% layar): CTA utama, indikator menu aktif sidebar, stempel hero/segel `Sold` |
| `--gate` (Gate Emerald) | `#0F8A5F` | Status validasi `Valid`/`Success`, `Paid`, `Published`, dan kuota tersedia |
| `--rule` (Perforation Hairline) | `#DCDFE4` (`--ink-muted: #5A6270`) | Batas struktur `1px` pengganti `shadow-sm` dan garis perforasi sobekan tiket |
| Void Surface (`Sold`) | `#ECEEF0` + arsir diagonal `45°` (`rgba(28,31,36,0.036)`) | Reses latar tiket terobek netral dingin (tanpa krem/beige hangat `#F3F0EC`) |
| Typography (Web) | `Bricolage Grotesque` (600/700/800) + `Plus Jakarta Sans` (400/500/600/700) | Heading/KPI/stempel tanggal + teks UI & tabel dengan `font-variant-numeric: tabular-nums` |
| Typography (PDF Offline) | `DejaVu Sans` | 100% offline untuk Dompdf dengan palet `#1C1F24`, `#D9381E`, `#0F8A5F`, `#DCDFE4` |
| Prinsip Tata Letak | *Sentence case*, *left-aligned* (Auth simetris), hairline `1px` | Tanpa eyebrow ALL-CAPS, tanpa middle-dot dekoratif (`•`), tanpa pola titik di banner |

**Komponen Visual Khas:**
* **Photo Banner & Fine-Tune Controls (`.tiketin-photo-banner`):** Digunakan bersama oleh Hero Beranda (`.hero-section`) dan Banner Katalog (`.catalog-hero-banner`) memakai `public/assets/img/hero-bg.jpg` + scrim grafit-transparan serta variabel `:root` (`--hero-bg-pos-x/y`, `--catalog-bg-pos-y`, `--hero-bg-scale`, `--hero-overlay-*`, `--event-thumb-pos-x/y`).
* **Ticket-Stub Craft:** Takik setengah lingkaran (*die-cut notch*) + garis perforasi putus-putus (`.stub-seam`) digunakan khusus pada elemen tiket/transaksi (Hero Stub, Ticket-Stub Event Card, Checkout Summary, E-Ticket Customer & PDF).
* **Engineered Tear-Out `Sold` (`partials/sold_tear_out.php`):** Aktif saat `quota > 0 && available_qty <= 0` (aman dari *edge case* acara tanpa kategori tiket `quota === 0`). Menampilkan SVG sobekan *micro-serrated* (`y=8`), reses `#ECEEF0` berarsir `45°`, label tunggal **`Sold`** rata kiri `0deg` Graphite + bilah segel vertikal Hanko (`3.5px`/`4px`) + simbol *void*, tanpa harga atau tombol beli:
  * **Grid Card (`/` & `/events`):** Sejajar sub-piksel dengan `.stub-seam` kartu tersedia di sebelahnya; hover zoom/border dinonaktifkan.
  * **Hero Stub (`/`):** Takik memakai CSS `mask-image: radial-gradient(...)` agar foto `hero-bg.jpg` menembus bersih.
  * **Event Detail (`/events/{slug}` — Opsi A):** Level 1 memakai `.sold-inline-pill` (`Sold`) pada kategori individual yang habis; Level 2 menampilkan 1 blok *Engineered Tear-Out `Sold`* di bawah `.detail-summary-card` saat seluruh kuota acara habis (`!$summary['has_on_sale'] && $summary['total_quota'] > 0 && $summary['total_available'] <= 0`).

#### 9.2 Halaman Publik & Customer

| Halaman | Komponen UI |
| --- | --- |
| Homepage (`/`) | *Asymmetric Box-Office Stub Hero* (pencarian + sobekan tiket unggulan kanan), *Category Index Strip*, *Event Populer* & *Jadwal Terbaru* (*Ticket-Stub Card* + stempel tanggal), *Horizontal Architectural Step Rail* (`1–4`), dan blok CTA penyelenggara Graphite. |
| Katalog Acara (`/events`) | Banner foto tersinkron (`.catalog-hero-banner`), form filter `q` & `category`, chip kategori, grid seragam *Ticket-Stub Card*, dan paginasi. |
| Event Detail (`/events/{slug}`) | Poster/header acara, info jadwal & venue hairline `1px`, deskripsi, serta panel ringkasan kuota kanan (Opsi A Level 1 & 2). |
| Auth (`/login`, `/register`, `/forgot-password`, `/reset-password`) | Kartu simetris `.auth-card` hairline `1px` dengan CTA `.btn-hanko`. |
| Customer Portal (`/customer/*`) | Dashboard KPI hairline, *Checkout* dengan ringkasan ber-perforasi `.stub-seam`, *Riwayat Booking* & detail + countdown + simulator sandbox dev, *My Tickets* bergaya *die-cut stub* + QR + unduh PDF, serta *Profil & Ubah Password*. |

#### 9.3 Halaman Admin & Organizer

| Halaman | Komponen UI |
| --- | --- |
| Shell & Navigasi | **Graphite Sidebar (`#1C1F24`)** + indikator aktif **Hanko Vermilion (`#D9381E`)**, offcanvas mobile Graphite, topbar hairline `1px`, dan **Light Workspace (`#F6F6F5`)**. |
| Dashboard | 4 kartu KPI hairline, grafik tren pendapatan 7 hari (`Chart.js` bar Graphite `#1C1F24` + puncak tertinggi Hanko `#D9381E`), daftar acara terpopuler, dan tabel booking terbaru. |
| Data Users & Event Categories | Filter bar + DataTables dalam `.surface-panel`, form CRUD, dan toggle status (khusus Super Admin). |
| Events & Ticket Categories | Tabel dengan thumbnail mini `.admin-event-thumb` (`56×40px`), form event dengan *live preview* poster `16:10` + checkbox `remove_poster` + penugasan `event_officers`, serta manajemen kuota/periode tiket. |
| Bookings, Payments, E-Tickets, Reports, Settings | Filter + tabel dalam `.surface-panel`, tombol verifikasi manual Gate Emerald, 7 jenis laporan dengan ekspor PDF (Graphite + garis aksen Hanko) & Excel `.xlsx`, serta pengaturan profil & ringkasan konfigurasi sistem. |

#### 9.4 Portal Ticket Officer (`/officer/scanner`)
* Navbar Graphite `#1C1F24` + **Light Scanner Workspace (`#F6F6F5`)**.
* Pilihan acara penugasan, viewport kamera QR (`html5-qrcode`), form fallback input token/kode manual, kotak hasil validasi kontras tinggi (`.scan-result-valid` `#0F8A5F` / `.scan-result-invalid` `#D9381E`), dan tabel riwayat check-in live.

---

### 10. API & Routing Requirements

#### 10.1 Daftar Endpoint Aktual (`app/Config/Routes.php`)

| Method | Endpoint | Filter / Akses | Fungsi |
| --- | --- | --- | --- |
| `GET` | `/` | Publik | Homepage TIKETIN |
| `GET` | `/events` | Publik | Katalog acara + filter `q` & `category` |
| `GET` | `/events/{slug}` | Publik | Detail acara & daftar kategori tiket |
| `GET` / `POST` | `/login`, `/auth/login` | Publik | Form & proses login |
| `GET` / `POST` | `/register`, `/auth/register` | Publik | Form & proses registrasi Customer |
| `POST` | `/logout` | `auth` | Logout sesi |
| `GET` / `POST` | `/forgot-password` | Publik | Permintaan tautan reset password |
| `GET` / `POST` | `/reset-password/{token}`, `/reset-password` | Publik | Form & proses simpan password baru |
| `GET` | `/customer/dashboard` | `auth` | Dashboard Customer |
| `GET` / `POST` | `/customer/profile`, `/customer/profile/password` | `auth` | Kelola profil & ubah password |
| `GET` | `/customer/bookings/checkout/{slug}` | `auth` | Halaman checkout acara |
| `GET` / `POST` | `/customer/bookings` | `auth` | Riwayat booking & buat booking baru |
| `GET` / `POST` | `/customer/bookings/{code}`, `/customer/bookings/{code}/cancel` | `auth` | Detail booking & batalkan booking |
| `POST` | `/customer/payments`, `/customer/payments/{ref}/simulate` | `auth` | Buat tagihan & simulator sandbox (dev) |
| `GET` | `/customer/tickets`, `/customer/tickets/{code}/pdf` | `auth` | Daftar e-ticket & unduh PDF |
| `GET` / `POST` | `/officer/scanner`, `/officer/validate` | `auth`, `role:officer,organizer,admin` | Scanner QR & endpoint validasi AJAX JSON |
| `GET` / `POST` | `/admin/users`, `/new`, `/{id}/edit`, `/{id}`, `/{id}/toggle-status`, `/{id}/delete` | `auth`, `role:admin` | CRUD & aktivasi pengguna |
| `GET` / `POST` | `/admin/event-categories`, `/new`, `/{id}/edit`, `/{id}`, `/{id}/delete` | `auth`, `role:admin` | CRUD master kategori acara |
| `GET` / `POST` | `/admin/settings` | `auth`, `role:admin` | Profil Super Admin & ringkasan konfigurasi |
| `GET` | `/admin/dashboard` | `auth`, `role:admin,organizer` | Dashboard KPI & grafik 7 hari |
| `GET` / `POST` | `/admin/events`, `/new`, `/{id}/edit`, `/{id}`, `/{id}/delete` | `auth`, `role:admin,organizer` | CRUD acara + upload/hapus poster |
| `GET` / `POST` | `/admin/tickets`, `/new`, `/{id}/edit`, `/{id}`, `/{id}/toggle-status`, `/{id}/delete` | `auth`, `role:admin,organizer` | CRUD kategori tiket & kuota |
| `GET` | `/admin/bookings`, `/admin/bookings/{id}` | `auth`, `role:admin,organizer` | Monitor daftar & detail booking |
| `GET` / `POST` | `/admin/payments`, `/admin/payments/{id}/verify` | `auth`, `role:admin,organizer` | Monitor pembayaran & verifikasi manual |
| `GET` | `/admin/etickets`, `/admin/checkin` | `auth`, `role:admin,organizer` | Daftar e-ticket & pintasan scanner |
| `GET` | `/admin/reports`, `/admin/reports/export/pdf`, `/admin/reports/export/excel` | `auth`, `role:admin,organizer` | 7 laporan + ekspor PDF & `.xlsx` |
| `POST` | `/webhooks/payment` | CSRF-exempt + HMAC-SHA256 | Callback notifikasi payment gateway |

#### 10.2 Ringkasan Routing CodeIgniter 4 (`tiketin/app/Config/Routes.php`)
```php
// Public Catalog & Homepage
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// Customer Portal
$routes->group('customer', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'CustomerController::index');
    $routes->get('bookings/checkout/(:segment)', 'BookingController::checkout/$1');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::downloadPdf/$1');
});

// Ticket Officer QR Scanner
$routes->group('officer', ['filter' => ['auth', 'role:officer,organizer,admin']], static function ($routes) {
    $routes->get('scanner', 'ValidationController::scanner');
    $routes->post('validate', 'ValidationController::validateQr');
});

// Super Admin Only & Shared Admin/Organizer
$routes->group('admin', ['filter' => ['auth', 'role:admin']], static function ($routes) {
    $routes->get('users', 'UserController::index');
    $routes->get('event-categories', 'EventCategoryController::index');
    $routes->get('settings', 'UserController::settings');
});
$routes->group('admin', ['filter' => ['auth', 'role:admin,organizer']], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::admin');
    $routes->get('events', 'EventController::adminIndex');
    $routes->get('tickets', 'TicketController::index');
    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/export/pdf', 'ReportController::exportPdf');
    $routes->get('reports/export/excel', 'ReportController::exportExcel');
});

// Payment Webhook (CSRF-exempt, wajib HMAC-SHA256)
$routes->post('webhooks/payment', 'PaymentController::webhook');
```

---

### 11. Business Rules & System Logic

#### 11.1 Perhitungan Harga

| Komponen | Contoh |
| --- | --- |
| Harga tiket VIP | Rp250.000 |
| Jumlah | 2 |
| Subtotal | Rp500.000 |
| Biaya admin (`BOOKING_ADMIN_FEE`) | Rp5.000 |
| Diskon | Rp0 |
| Total pembayaran | Rp505.000 |

$$\text{Total} = (\text{Harga} \times \text{Quantity}) + \text{Admin Fee} - \text{Discount}$$

#### 11.2 Booking Status

| Status | Makna / Perpindahan |
| --- | --- |
| `Pending` | Booking dibuat, stok direservasi (`reserved_qty`), menunggu pembayaran hingga `expired_at` (default 15 menit). |
| `Paid` | Pembayaran terverifikasi, `reserved_qty → sold_qty`, e-ticket terbit otomatis. |
| `Expired` | Batas waktu terlewati; stok reservasi dilepas kembali. |
| `Cancelled` | Booking dibatalkan oleh customer/sistem; stok reservasi dilepas kembali. |
| `Refunded` | Dana dikembalikan sesuai kebijakan penyelenggara. |

#### 11.3 Ticket Status

| Status | Makna |
| --- | --- |
| `Valid` | Tiket telah diterbitkan dan siap dipindai saat check-in. |
| `Used` | Tiket telah berhasil digunakan untuk check-in (tidak dapat dipakai ulang). |
| `Cancelled` | Tiket dibatalkan dan ditolak saat pemindaian. |

#### 11.4 Aturan Keamanan QR Code
* QR Code menyimpan `qr_token` acak kriptografis unik yang diverifikasi di sisi server.
* Validasi memeriksa kepemilikan acara oleh petugas (`event_officers`), status pembayaran `Paid`, dan status tiket `Valid`.
* Check-in dijalankan dalam transaksi DB + row lock (`FOR UPDATE`) untuk mencegah *race condition* atau *double scan*.
* Setiap upaya validasi (berhasil maupun gagal) dicatat di `check_ins`.

#### 11.5 Payment Callback & Idempotency
* Header `X-Tiketin-Signature` wajib cocok dengan HMAC-SHA256 payload menggunakan `PAYMENT_WEBHOOK_SECRET` (signature tidak valid ditolak `401` dan tetap dicatat di `payment_logs` dengan `signature_valid = false`).
* Referensi transaksi dan nominal dicocokkan terhadap tagihan `payments` & `bookings`.
* Idempotency dijamin melalui `gateway_event_id` unik di `payment_logs` sehingga replay webhook tidak memindahkan stok atau menerbitkan tiket ganda.

---

### 12. Testing Requirements & Verification Matrix

Pengujian otomatis dijalankan **secara sekuensial (satu file per perintah)** pada container `tiketin` terhadap database uji PostgreSQL `tiketin_test` dengan batas memori rendah (`php -d memory_limit=128M vendor/bin/phpunit --no-coverage <file>`) agar aman dari OOM.

#### 12.1 Matriks 3 Lapis Pengujian (14 Suite PHPUnit — Lulus)

| Lingkup | Lapis 1 (Unit) | Lapis 2 (Service / DB PostgreSQL) | Lapis 3 (Feature / HTTP) |
| --- | --- | --- | --- |
| **Schema & Models** | `ModelsValidationTest` | `ModelsIntegrationTest` | `migrate` → `rollback` → `migrate` + `DatabaseSeeder` idempoten |
| **Auth & RBAC** | `AuthRoleNormalizationTest` | `AuthUserFlowTest` | `AuthAndRbacTest` (6 tests, 43 assertions) |
| **Events & Tickets** | `TicketServiceTest` | `EventAndTicketIntegrationTest` | `EventManagementTest` (4 tests, 40 assertions) |
| **Booking & Payment** | `BookingCalculationAndSignatureTest` | `BookingPaymentServiceTest` | `BookingAndPaymentHttpTest` (2 tests, 22 assertions) |
| **E-Ticket, QR & Reports** | `QRCodeAndReportHelperTest` | `QRCheckInAndReportServiceTest` | `ETicketCheckInReportHttpTest` (2 tests, 31 assertions, termasuk biner PDF & `.xlsx`) |

#### 12.2 Verifikasi Kualitas Visual & Keamanan
* **PHP Syntax Lint (`php -l`):** 0 error pada seluruh Controller dan 44 file View/Layout/Partial.
* **Audit Residu Desain:** 0 sisa warna lama (`#123B72`, `#2563EB`, `#0C2A54`), 0 warna krem di luar palet (`#F3F0EC`, `#F4F1EA`), 0 `shadow-sm` / `section-eyebrow` di seluruh View & `tiketin.css`.
* **Verifikasi Status `Sold` (*Engineered Tear-Out*):** Teruji untuk Grid Card `Sold`, edge case `quota === 0` (aman tidak memicu `Sold`), Hero Stub `Sold`, dan Detail `/events/{slug}` Opsi A Level 1 & Level 2.
* **Security Testing:** Proteksi CSRF global, penolakan `403` lintas-owner/lintas-role, HMAC signature invalid (`401`), replay webhook idempoten, penolakan upload `.php`, dan validasi anti-double scan QR.

#### 12.3 Skenario User Acceptance Testing (UAT Manual)

| No. | Skenario | Hasil yang Diharapkan |
| --- | --- | --- |
| 1 | Customer registrasi & login | Akun terbuat, masuk ke `/customer/dashboard`. |
| 2 | Admin/Organizer menambah acara + upload poster + kategori tiket | Acara tampil di `/` & `/events` dengan *Ticket-Stub Card*. |
| 3 | Customer checkout tiket | Booking `Pending` terbentuk, stok `reserved_qty` bertambah. |
| 4 | Customer membayar (sandbox / webhook / verifikasi manual) | Status menjadi `Paid`, `reserved_qty → sold_qty`, e-ticket terbit. |
| 5 | Booking kedaluwarsa (`bookings:release-expired`) | Status menjadi `Expired` dan stok reservasi kembali tersedia. |
| 6 | Acara kehabisan seluruh kuota (`available_qty = 0`) | Kartu menampilkan *Engineered Tear-Out `Sold`* tanpa tombol beli. |
| 7 | Customer mengunduh e-ticket PDF | File PDF offline ber-QR Code berhasil diunduh. |
| 8 | Officer scan tiket valid di `/officer/scanner` | Check-in berhasil (`Valid → Used`) dan masuk riwayat. |
| 9 | Officer scan ulang tiket yang sama | Sistem menolak (`already_used`). |
| 10 | Admin/Organizer mengekspor laporan | PDF & Excel `.xlsx` untuk 7 jenis laporan terunduh valid. |

---

### 13. Development Roadmap & Realisasi

| Tahap / Ticket | Fokus | Output & Status |
| --- | --- | --- |
| **Ticket01** | Fondasi CI4, Docker & cleanup prototype | Struktur `tiketin/`, `.htaccess` upload guard, layout publik — **Selesai** |
| **Ticket02** | Skema PostgreSQL, 13 Migrasi, 5 Seeder & 13 Model | Fondasi data PostgreSQL-safe + DB uji `tiketin_test` — **Selesai** |
| **Ticket03** | Auth, RBAC 4 Role & User Management | `AuthFilter`, `RoleFilter`, CSRF global, CRUD User — **Selesai** |
| **Ticket04** | Event Catalog, Thumbnail & Ticket Management | Katalog publik, CRUD Category/Event/Ticket, isolasi `organizer_id` — **Selesai** |
| **Ticket05** | Booking Atomik, Payment & Webhook HMAC | `BookingService`, `PaymentService`, `bookings:release-expired` — **Selesai** |
| **Ticket06** | E-Ticket PDF, QR Scanner, Dashboard & 7 Laporan | `QRCodeService`, `ReportService`, PDF/Excel export — **Selesai** |
| **Visual Overhaul** | *Box-Office Transit & Ticket Stub* + *Engineered Tear-Out `Sold`* | Overhaul `tiketin.css`, 3 layout, 32 view, 2 partial, 2 template PDF — **Selesai** |

---

### 14. Deployment Requirements

#### 14.1 Environment

| Environment | Fungsi |
| --- | --- |
| Development | Docker Compose lokal (`http://localhost:8080`, PostgreSQL `127.0.0.1:5433`, DB `tiketin_db`). |
| Testing | Database terpisah `tiketin_test` dijalankan via PHPUnit sekuensial (`128M --no-coverage`). |
| Staging | Simulasi lingkungan produksi dan UAT (HTTPS + gateway sandbox). |
| Production | Aplikasi publik dengan `CI_ENVIRONMENT = production`, HTTPS, dan backup otomatis. |

#### 14.2 Spesifikasi Runtime & Server

| Komponen | Spesifikasi Aktual / Rekomendasi Produksi |
| --- | --- |
| Container / OS | Docker Compose (`php:8.3-apache` + `postgres:16-alpine`) atau Ubuntu Server LTS |
| Web Server | Apache 2 (`mod_rewrite`, `mod_headers`) di belakang reverse proxy HTTPS (Nginx/NPM) untuk produksi |
| PHP | PHP 8.3 (`intl`, `pgsql`, `pdo_pgsql`, `gd`, `zip`) |
| Database | PostgreSQL 16 (volume persisten `tiketin_pgdata`) |
| Scheduler / Cron | Menjalankan `php spark bookings:release-expired` secara berkala (mis. tiap 1–5 menit) |
| Storage & Backup | SSD untuk `public/uploads/posters/` + `pg_dump` terjadwal & uji pemulihan |

#### 14.3 Prosedur Menjalankan Lokal (Docker Compose)
```powershell
docker compose up -d
# Migrasi & data inti (4 role, 5 kategori PRD, akun Super Admin):
docker exec tiketin php spark migrate
docker exec tiketin php spark db:seed DatabaseSeeder
# Opsional — data demo 5 acara & akun Organizer/Officer/Customer:
docker exec tiketin php spark db:seed DemoSeeder
```

---

### 15. MVP Scope & Future Development

#### 15.1 MVP – Minimum Viable Product *(Seluruhnya Tercapai)*

| Modul | Fitur MVP |
| --- | --- |
| Authentication | Login, register, logout, lupa/reset password |
| User & Category Management | CRUD pengguna, toggle status, CRUD kategori acara |
| Event Management | CRUD acara, upload/hapus thumbnail, publikasi, katalog & filter |
| Ticket Management | Kategori, harga, kuota, periode jual, status `Sold` |
| Booking | Pemesanan tiket, reservasi stok atomik, pembatalan & auto-expiry |
| Payment | Pembayaran, webhook HMAC-SHA256, idempotency, verifikasi manual |
| E-Ticket | Generate QR Code & unduh PDF offline |
| Validation | Scan kamera/manual & validasi anti-double scan |
| Reporting | Dashboard KPI + 7 laporan ekspor PDF & Excel `.xlsx` |

#### 15.2 Future Development
* Pengiriman e-ticket dan tautan reset password via SMTP / transaksional email produksi (`FR-050`).
* Integrasi adapter payment gateway produksi (Midtrans / Xendit) di atas kontrak webhook yang sudah ada.
* Promo, voucher diskon, dan sistem referral.
* Refund otomatis dan notifikasi WhatsApp.
* Seating plan / pemilihan kursi bernomor dan *dynamic pricing*.
* Aplikasi mobile pendamping (Android/iOS) untuk pelanggan dan petugas gerbang.

---

### 16. Acceptance Criteria
* Seluruh 4 role dapat login dan mengakses fitur sesuai hak akses RBAC (`403` untuk akses tidak sah).
* Super Admin dapat mengelola pengguna, kategori acara, pengaturan, dan seluruh acara.
* Event Organizer hanya dapat mengelola acara dan transaksi yang menjadi tanggung jawabnya.
* Customer dapat mencari acara, memesan tiket, membayar, dan mengunduh e-ticket PDF miliknya.
* Sistem mengelola stok secara atomik (`FOR UPDATE`) dan mencegah overselling.
* Webhook pembayaran memverifikasi HMAC-SHA256 secara idempoten dan mencatat `payment_logs`.
* Pembayaran `Paid` otomatis menerbitkan e-ticket dengan `qr_token` unik.
* Ticket Officer dapat memvalidasi QR Code dan tiket yang sudah `Used` selalu ditolak.
* Seluruh 7 laporan dapat dilihat dan diekspor ke PDF dan Excel (`.xlsx`).
* Identitas visual *Box-Office Transit & Ticket Stub* (termasuk *Engineered Tear-Out `Sold`*) konsisten di desktop & mobile tanpa merusak 14 suite PHPUnit.

---

### 17. Assumptions & Constraints
* Aplikasi berbasis web dengan CodeIgniter 4 (`v4.7.6`), PHP 8.3, dan Bootstrap 5.3 tanpa build-step Node.
* **PostgreSQL 16** digunakan sebagai database utama dan database pengujian (`tiketin_db` & `tiketin_test`) melalui Docker Compose.
* Satu tiket berlaku untuk satu peserta dan satu kali check-in.
* Batas waktu pembayaran awal adalah `15` menit (`BOOKING_EXPIRY_MINUTES`) dan biaya admin awal `Rp5.000` (`BOOKING_ADMIN_FEE`), keduanya dapat dikonfigurasi lewat `.env`.
* Satu akun Organizer dapat mengelola banyak acara, dan satu acara dapat memiliki banyak kategori tiket serta beberapa Ticket Officer.
* Pada lingkungan development, pembayaran dapat diuji melalui simulator sandbox atau webhook bertanda tangan HMAC tanpa memerlukan akun payment gateway eksternal; pengiriman email SMTP real berada di luar lingkup rilis lokal.
* Pengujian PHPUnit dijalankan satu suite per perintah (`memory_limit=128M --no-coverage`) untuk efisiensi memori perangkat pengembang.

---

### 18. Ringkasan Arsitektur & Pemeliharaan

TIKETIN terbagi ke dalam dua area utama yang saling terintegrasi melalui Service Layer:

| Public & Customer Portal | Management & Officer Portal |
| --- | --- |
| Beranda, pencarian, dan katalog acara (`/`, `/events`) | Dashboard KPI & grafik pendapatan 7 hari (`/admin/dashboard`) |
| Detail acara & status kuota / `Sold` (`/events/{slug}`) | Manajemen pengguna, kategori, acara, dan tiket (`/admin/*`) |
| Checkout, reservasi stok, dan pembayaran (`/customer/bookings/*`) | Monitor transaksi, verifikasi pembayaran, dan e-ticket |
| E-Ticket QR, unduh PDF, dan profil (`/customer/tickets`, `/profile`) | Scanner QR check-in (`/officer/scanner`) & 7 laporan PDF/Excel |

Panduan pemeliharaan teknis:
* Pertahankan pemisahan tanggung jawab: seluruh aturan bisnis transaksi, stok, webhook, QR, dan agregasi laporan tetap berada di `app/Services/`.
* Jaga kompatibilitas SQL *DB-agnostic* (PostgreSQL-safe) saat menambah migrasi atau query baru.
* Pertahankan seluruh hook CSS/HTML yang diuji PHPUnit (`tiketin-photo-banner`, `catalog-hero-banner`, `event-poster-img`, `admin-event-thumb`) dan kontrol `:root` di `tiketin.css` saat melakukan penyesuaian visual.

---

### 19. Daftar Artefak & Referensi Dokumen

| No. | Artefak | Lokasi | Fungsi |
| --- | --- | --- | --- |
| 1 | PRD v1.0 (Baseline Original) | `PRD_original.md` & `PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf` | Arsip spesifikasi kebutuhan produk awal sebelum migrasi PostgreSQL dan visual overhaul |
| 2 | PRD v2.0 (As-Built) | `PRD.md` | Spesifikasi produk mutakhir yang selaras dengan codebase, PostgreSQL 16, Docker Compose, dan Design System *Box-Office Transit & Ticket Stub* |
| 3 | Penjelasan & Kredensial Uji | `penjelasan-project.md`, `default-account.txt` | Dokumentasi teknis proyek dan daftar akun uji coba |
| 4 | Source Code & Infrastruktur | `tiketin/`, `Dockerfile`, `docker-compose.yml`, `docker/` | Implementasi penuh CodeIgniter 4, 13 migrasi, 5 seeder, 14 suite PHPUnit, dan konfigurasi container |
