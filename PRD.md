# PRODUCT REQUIREMENTS DOCUMENT

## TIKETIN
### Online Ticket Booking & Management System
Aplikasi Pemesanan Tiket Online  
Berbasis CodeIgniter 4 (CI4), PHP, dan MySQL  

**Versi Dokumen:** 1.0  
**Tanggal:** 2 Desember 2026  
**Status:** Draft kebutuhan produk  

---

### Informasi Dokumen

| Atribut | Keterangan |
| --- | --- |
| Nama Produk | TIKETIN – Online Ticket Booking & Management System |
| Jenis Produk | Aplikasi web pemesanan dan pengelolaan tiket |
| Framework Backend | CodeIgniter 4 |
| Database | MySQL 8 / MariaDB |
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5 |
| Versi PRD | 1.0 |
| Tanggal | 2 Desember 2026 |
| Status | Draft untuk acuan system design dan implementasi |

---

Dokumen ini mendefinisikan kebutuhan produk, ruang lingkup, aktor, fitur, aturan bisnis, rancangan data, arsitektur, UI/UX, pengujian, dan rencana implementasi TIKETIN.

### Daftar Isi

- 1. Project Overview dan Product Objectives
- 2. User Roles & Permissions
- 3. Functional Requirements
- 4. Business Process dan Workflow
- 5. Non-Functional Requirements
- 6. System Architecture dan Technology Stack
- 7. Database Design dan ERD
- 8. UI/UX Requirements
- 9. API dan Routing Requirements
- 10. Business Rules & System Logic
- 11. Testing Requirements
- 12. Development Roadmap
- 13. Deployment Requirements
- 14. MVP Scope dan Future Development
- 15. Acceptance Criteria
- 16. Assumptions, Constraints, dan Rekomendasi

---

### 1. Project Overview

#### 1.1 Latar Belakang
Pemesanan tiket secara konvensional memiliki kendala berupa proses transaksi manual, keterbatasan informasi ketersediaan tiket, kesulitan pengelolaan data pemesanan, dan validasi tiket yang memerlukan waktu. TIKETIN dikembangkan sebagai platform web untuk membantu pelanggan mencari acara, memilih tiket, melakukan pemesanan dan pembayaran, serta memperoleh tiket elektronik (e-ticket).

#### 1.2 Deskripsi Produk
TIKETIN adalah aplikasi berbasis web dengan arsitektur client-server. CodeIgniter 4 digunakan sebagai framework backend dan MySQL sebagai database. Pengelola memperoleh dashboard untuk mengelola acara, kategori tiket, transaksi, pengguna, pembayaran, peserta, dan laporan.

#### 1.3 Jenis Tiket
* Seminar dan workshop.
* Konser dan pertunjukan.
* Kegiatan pendidikan.
* Festival dan pameran.
* Kegiatan komunitas.

#### 1.4 Product Vision
Menjadi platform pemesanan dan pengelolaan tiket digital yang mudah digunakan, aman, transparan, dan efisien bagi penyelenggara maupun pelanggan.

#### 1.5 Ruang Lingkup

| Modul | Deskripsi |
| --- | --- |
| Authentication | Registrasi, login, logout, dan pengelolaan sesi. |
| Event Management | Pengelolaan acara, kategori, jadwal, lokasi, dan publikasi. |
| Ticket Management | Pengelolaan kategori, harga, kuota, dan periode penjualan. |
| Booking | Pemesanan, reservasi stok, dan riwayat transaksi. |
| Payment | Pembayaran, callback, verifikasi, dan histori. |
| E-Ticket | Penerbitan tiket digital dan QR Code. |
| QR Validation | Pemindaian dan validasi tiket saat check-in. |
| Reporting | Laporan penjualan, pembayaran, peserta, dan kehadiran. |

---

### 2. Product Objectives
* Mempermudah masyarakat memperoleh tiket secara online.
* Menyediakan informasi acara dan ketersediaan tiket.
* Mengotomatisasi pemesanan dan penerbitan e-ticket.
* Mengurangi penggunaan tiket fisik.
* Mempermudah penyelenggara mengelola acara dan transaksi.
* Menyediakan laporan penjualan terintegrasi.
* Mengurangi risiko tiket ganda melalui validasi QR Code.

#### 2.1 Key Performance Indicators

| Indikator | Target awal |
| --- | --- |
| Keberhasilan transaksi | ≥ 95% |
| Waktu respons halaman | ≤ 3 detik |
| Akurasi stok tiket | 100% |
| Penerbitan e-ticket | ≤ 1 menit setelah pembayaran terverifikasi |
| Validasi QR Code | ≤ 3 detik |
| Ketersediaan sistem | ≥ 99% |

Target KPI merupakan sasaran awal dan harus divalidasi melalui pengujian performa serta kondisi infrastruktur produksi.

---

### 3. User Roles & Permissions

| Role | Tanggung Jawab |
| --- | --- |
| Super Admin | Akses penuh terhadap pengguna, acara, transaksi, konfigurasi, dan laporan. |
| Event Organizer | Mengelola acara, kategori tiket, kuota, peserta, dan laporan acara yang menjadi kewenangannya. |
| Ticket Officer | Memindai QR Code, memvalidasi tiket, dan memeriksa status kehadiran. |
| Customer | Mencari acara, memesan tiket, membayar, mengunduh e-ticket, dan melihat riwayat. |

| Fitur | Admin | Organizer | Officer | Customer |
| --- | --- | --- | --- | --- |
| Dashboard | Ya | Ya | Ya | Ya |
| Kelola pengguna | Ya | Tidak | Tidak | Tidak |
| Kelola acara | Ya | Ya* | Tidak | Tidak |
| Kelola tiket | Ya | Ya* | Tidak | Tidak |
| Pemesanan | Ya | Ya* | Tidak | Ya |
| Verifikasi pembayaran | Ya | Ya* | Tidak | Tidak |
| Validasi QR | Ya | Ya* | Ya* | Tidak |
| Laporan | Ya | Ya* | Tidak | Riwayat sendiri |

*Organizer dan Officer hanya dapat mengakses acara yang ditugaskan atau menjadi tanggung jawabnya.

---

### 4. Functional Requirements

#### 4.1 Authentication & Authorization

| ID | Kebutuhan Fungsional | Prioritas |
| --- | --- | --- |
| FR-001 | Pengguna dapat melakukan registrasi akun. | High |
| FR-002 | Login menggunakan email dan password. | High |
| FR-003 | Pengguna dapat logout. | High |
| FR-004 | Fitur lupa dan reset password. | Medium |
| FR-005 | Admin dapat mengelola akun pengguna. | High |
| FR-006 | Sistem menerapkan Role-Based Access Control (RBAC). | High |
| FR-007 | Admin dapat mengaktifkan atau menonaktifkan akun. | Medium |

#### 4.2 Event Management

| ID | Kebutuhan Fungsional | Prioritas |
| --- | --- | --- |
| FR-008 | Menambahkan data acara baru. | High |
| FR-009 | Mengubah informasi acara. | High |
| FR-010 | Menghapus atau mengarsipkan acara. | High |
| FR-011 | Mengunggah poster acara. | Medium |
| FR-012 | Menentukan kategori acara. | High |
| FR-013 | Menentukan tanggal dan waktu acara. | High |
| FR-014 | Menentukan lokasi dan alamat acara. | High |
| FR-015 | Mengatur status publikasi acara. | High |
| FR-016 | Menampilkan daftar acara kepada pelanggan. | High |
| FR-017 | Menyediakan pencarian dan filter acara. | Medium |

Atribut event: id, organizer_id, category_id, event_name, slug, description, poster, event_date, start_time, end_time, venue, address, status, created_at, updated_at.

#### 4.3 Ticket Management

| ID | Kebutuhan Fungsional | Prioritas |
| --- | --- | --- |
| FR-018 | Membuat kategori tiket. | High |
| FR-019 | Menentukan harga tiket. | High |
| FR-020 | Menentukan kuota tiket. | High |
| FR-021 | Menentukan periode penjualan. | High |
| FR-022 | Mengatur jumlah maksimal pembelian. | Medium |
| FR-023 | Menampilkan sisa tiket tersedia. | High |
| FR-024 | Menghentikan penjualan saat kuota habis. | High |
| FR-025 | Mengatur status aktif/nonaktif kategori tiket. | Medium |

Contoh kategori tiket: Early Bird, Regular, dan VIP. Harga, kuota, batas pembelian, dan periode penjualan ditentukan oleh penyelenggara.

#### 4.4 Booking / Pemesanan

| ID | Kebutuhan Fungsional | Prioritas |
| --- | --- | --- |
| FR-026 | Menampilkan detail acara. | High |
| FR-027 | Memilih kategori tiket. | High |
| FR-028 | Menentukan jumlah tiket. | High |
| FR-029 | Menghitung total pembayaran otomatis. | High |
| FR-030 | Mengisi data pemesan/peserta. | High |
| FR-031 | Menghasilkan nomor booking unik. | High |
| FR-032 | Menyimpan data pemesanan. | High |
| FR-033 | Menentukan batas waktu pembayaran. | High |
| FR-034 | Membatalkan booking yang kedaluwarsa. | High |
| FR-035 | Menampilkan riwayat pemesanan. | High |

#### 4.5 Payment / Pembayaran

| ID | Kebutuhan Fungsional | Prioritas |
| --- | --- | --- |
| FR-036 | Menampilkan ringkasan tagihan. | High |
| FR-037 | Membuat transaksi pembayaran. | High |
| FR-038 | Mengintegrasikan payment gateway. | Medium |
| FR-039 | Menerima notifikasi pembayaran. | High |
| FR-040 | Memvalidasi callback pembayaran. | High |
| FR-041 | Mengubah status pembayaran secara otomatis. | High |
| FR-042 | Menyimpan histori pembayaran. | High |
| FR-043 | Menangani pembayaran gagal atau kedaluwarsa. | High |
| FR-044 | Menyediakan bukti transaksi. | Medium |

Metode pembayaran yang direncanakan: Virtual Account, QRIS, e-wallet, transfer bank, dan konfirmasi manual (opsional). Status: Pending, Paid, Failed, Expired, dan Refunded.

#### 4.6 E-Ticket

| ID | Kebutuhan Fungsional | Prioritas |
| --- | --- | --- |
| FR-045 | Menghasilkan e-ticket setelah pembayaran terverifikasi. | High |
| FR-046 | Menghasilkan kode tiket unik. | High |
| FR-047 | Membuat QR Code untuk setiap tiket. | High |
| FR-048 | Menampilkan e-ticket pada akun pelanggan. | High |
| FR-049 | Mengunduh e-ticket dalam format PDF. | High |
| FR-050 | Mengirim e-ticket melalui email. | Medium |
| FR-051 | Menampilkan informasi acara pada e-ticket. | High |

E-ticket memuat nomor tiket, nomor booking, nama peserta, nama acara, tanggal dan waktu, lokasi, kategori tiket, QR Code, serta status validasi.

#### 4.7 QR Code Validation

| ID | Kebutuhan Fungsional | Prioritas |
| --- | --- | --- |
| FR-052 | Petugas dapat login. | High |
| FR-053 | Petugas dapat memindai QR Code. | High |
| FR-054 | Sistem memeriksa keaslian tiket. | High |
| FR-055 | Sistem memeriksa status pembayaran. | High |
| FR-056 | Sistem memeriksa status penggunaan tiket. | High |
| FR-057 | Sistem mengubah status tiket menjadi Used. | High |
| FR-058 | Sistem menolak tiket yang sudah digunakan. | High |
| FR-059 | Sistem mencatat waktu check-in. | High |
| FR-060 | Admin dapat melihat rekap kehadiran. | Medium |

#### 4.8 Reporting

| ID | Laporan | Format |
| --- | --- | --- |
| FR-061 | Daftar acara | PDF / Excel |
| FR-062 | Penjualan tiket | PDF / Excel |
| FR-063 | Transaksi pembayaran | PDF / Excel |
| FR-064 | Pendapatan per acara | PDF / Excel |
| FR-065 | Penjualan per kategori tiket | PDF / Excel |
| FR-066 | Daftar peserta | PDF / Excel |
| FR-067 | Kehadiran peserta | PDF / Excel |
| FR-068 | Dashboard statistik | Web Dashboard |

---

### 5. Business Process & Workflow

#### 5.1 Alur End-to-End
* Organizer membuat acara dan kategori tiket.
* Admin melakukan persetujuan/publikasi jika mekanisme persetujuan diaktifkan.
* Customer mencari acara dan memilih tiket.
* Sistem memeriksa ketersediaan stok.
* Customer mengisi data pemesanan.
* Sistem membuat booking dan reservasi stok.
* Customer melakukan pembayaran.
* Payment gateway mengirim notifikasi pembayaran.
* Sistem memvalidasi notifikasi dan memperbarui status menjadi Paid.
* Sistem menerbitkan e-ticket dan QR Code.
* Customer menerima atau mengunduh tiket.
* Petugas memindai QR Code dan sistem mencatat check-in.
* Admin dan Organizer melihat laporan.

#### 5.2 Booking & Payment Flow
```
Customer
|
Pilih Event dan Kategori Tiket
|
Periksa Stok
|-- Tidak tersedia --> Tampilkan stok habis
|
+-- Tersedia --> Buat Booking dan Reservasi Stok
|
Proses Pembayaran
|
Pembayaran berhasil?
/ \
Ya Tidak
| |
Validasi Callback Periksa Expired
| / \
Update Paid Belum Ya
| | |
Generate Ticket Tunggu Batalkan Booking
| dan Lepas Stok
Generate QR Code
|
E-Ticket Siap
```

---

### 6. Non-Functional Requirements

| ID | Kategori | Kebutuhan |
| --- | --- | --- |
| NFR-001 | Performance | Halaman utama dimuat maksimal 3 detik pada kondisi pengujian yang ditetapkan. |
| NFR-002 | Security | Password disimpan menggunakan hashing yang aman. |
| NFR-003 | Security | Halaman transaksi menggunakan HTTPS. |
| NFR-004 | Security | CSRF Protection diaktifkan untuk form yang relevan. |
| NFR-005 | Security | Validasi input dilakukan di sisi server. |
| NFR-006 | Security | Perlindungan terhadap SQL Injection dan XSS. |
| NFR-007 | Reliability | Transaksi database menggunakan database transaction. |
| NFR-008 | Scalability | Mendukung peningkatan jumlah pengguna dan transaksi. |
| NFR-009 | Usability | Antarmuka mudah dipahami dan digunakan. |
| NFR-010 | Compatibility | Mendukung browser modern desktop dan mobile. |
| NFR-011 | Responsive | Tampilan mendukung desktop, tablet, dan smartphone. |
| NFR-012 | Availability | Target uptime minimal 99%. |
| NFR-013 | Maintainability | Menggunakan struktur MVC CodeIgniter 4. |
| NFR-014 | Backup | Backup database secara terjadwal. |
| NFR-015 | Audit | Aktivitas penting admin dan transaksi dicatat. |

---

### 7. System Architecture

#### 7.1 Arsitektur Aplikasi
```
CLIENT LAYER
Customer | Admin | Organizer | Ticket Officer
|
PRESENTATION LAYER
HTML5 | CSS3 | Bootstrap 5 | JavaScript
|
APPLICATION LAYER — CODEIGNITER 4
Controllers | Models | Views | Services
Filters | Validation | Business Logic
|
DATA LAYER
MySQL / MariaDB
|
EXTERNAL SERVICES
Payment Gateway | Email Service | QR Code Library
```
Gunakan pola MVC CodeIgniter 4. Controller menangani request dan response, Model mengelola akses data, View menyajikan antarmuka, sedangkan Service Layer menangani logika bisnis seperti booking, pembayaran, penerbitan tiket, dan validasi QR.

#### 7.2 Technology Stack

| Komponen | Teknologi |
| --- | --- |
| Backend Framework | CodeIgniter 4 |
| Programming Language | PHP 8.2+ (sesuaikan dengan versi CI4 yang dipilih) |
| Database | MySQL 8 / MariaDB |
| Frontend | HTML5, CSS3, JavaScript |
| UI Framework | Bootstrap 5 |
| Icon | Bootstrap Icons |
| Data Table | DataTables |
| Chart | Chart.js |
| QR Code | PHP QR Code Library yang terpelihara |
| PDF | Dompdf |
| Excel | PhpSpreadsheet |
| Payment | Payment Gateway API |
| Version Control | Git & GitHub |
| Deployment | Apache / Nginx |

#### 7.3 Struktur Folder CI4
```
tiketin/
├── app/
│   ├── Config/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── EventController.php
│   │   ├── TicketController.php
│   │   ├── BookingController.php
│   │   ├── PaymentController.php
│   │   ├── ETicketController.php
│   │   ├── ValidationController.php
│   │   └── ReportController.php
│   ├── Models/
│   ├── Services/
│   │   ├── BookingService.php
│   │   ├── PaymentService.php
│   │   ├── TicketService.php
│   │   ├── QRCodeService.php
│   │   └── ReportService.php
│   ├── Filters/
│   ├── Views/
│   └── Database/
│       ├── Migrations/
│       └── Seeds/
├── public/
│   ├── assets/
│   ├── uploads/
│   └── index.php
├── writable/
├── tests/
├── vendor/
├── .env
├── spark
└── composer.json
```
File upload poster sebaiknya menggunakan nama acak dan validasi MIME type. Direktori upload tidak boleh menjadi tempat penyimpanan file executable. File konfigurasi rahasia tidak boleh masuk version control.

---

### 8. Database Design
Database menggunakan pendekatan relasional. Rancangan awal mencakup 13 tabel utama.

| No. | Tabel | Fungsi |
| --- | --- | --- |
| 1 | users | Data pengguna |
| 2 | roles | Jenis hak akses |
| 3 | event_categories | Kategori acara |
| 4 | events | Data acara |
| 5 | ticket_categories | Jenis tiket dan kuota |
| 6 | bookings | Transaksi pemesanan |
| 7 | booking_items | Detail tiket yang dipesan |
| 8 | payments | Informasi pembayaran |
| 9 | e_tickets | Tiket elektronik |
| 10 | check_ins | Data validasi tiket |
| 11 | payment_logs | Riwayat notifikasi pembayaran |
| 12 | activity_logs | Riwayat aktivitas pengguna |
| 13 | event_officers | Relasi petugas dengan acara |

#### 8.1 Ringkasan Struktur Tabel

| Tabel | Field penting |
| --- | --- |
| roles | id (PK), role_name, description |
| users | id (PK), role_id (FK), name, email, password, phone, status, created_at, updated_at |
| event_categories | id (PK), category_name, description |
| events | id (PK), organizer_id (FK), category_id (FK), event_name, slug, description, poster, event_date, start_time, end_time, venue, address, status |
| ticket_categories | id (PK), event_id (FK), ticket_name, price, quota, reserved_qty, sold_qty, max_per_order, sale_start, sale_end, status |
| bookings | id (PK), booking_code, user_id (FK), event_id (FK), booking_date, subtotal, admin_fee, discount, total_amount, status, expired_at |
| booking_items | id (PK), booking_id (FK), ticket_category_id (FK), quantity, unit_price, subtotal |
| payments | id (PK), booking_id (FK), payment_reference, payment_method, amount, payment_status, paid_at, created_at |
| e_tickets | id (PK), booking_item_id (FK), ticket_code, attendee_name, attendee_email, qr_token, status, issued_at |
| check_ins | id (PK), e_ticket_id (FK), officer_id (FK), checkin_time, status |
| payment_logs | id (PK), payment_id (FK), gateway_event_id, payload, signature_valid, processed_at |
| activity_logs | id (PK), user_id (FK), activity, description, ip_address, created_at |
| event_officers | id (PK), event_id (FK), officer_id (FK), assigned_at |

#### 8.2 Relasi ERD
ROLES 1---N USERS  
USERS 1---N EVENTS (organizer)  
EVENT_CATEGORIES 1---N EVENTS  
EVENTS 1---N TICKET_CATEGORIES  
USERS 1---N BOOKINGS  
EVENTS 1---N BOOKINGS  
BOOKINGS 1---N BOOKING_ITEMS  
TICKET_CATEGORIES 1---N BOOKING_ITEMS  
BOOKINGS 1---N PAYMENTS  
PAYMENTS 1---N PAYMENT_LOGS  
BOOKING_ITEMS 1---N E_TICKETS  
E_TICKETS 1---N CHECK_INS  
USERS 1---N CHECK_INS (officer)  
USERS 1---N ACTIVITY_LOGS  
EVENTS 1---N EVENT_OFFICERS  
USERS 1---N EVENT_OFFICERS  

#### 8.3 Data Rules dan Integritas
* Gunakan foreign key untuk menjaga integritas relasi.
* Gunakan unique index pada email, booking_code, ticket_code, qr_token, dan referensi gateway yang relevan.
* Gunakan index pada event_id, user_id, status booking, serta payment reference.
* Simpan snapshot harga pada booking_items ketika transaksi dibuat.
* Gunakan transaksi database dan locking yang sesuai saat mengubah stok.
* Gunakan soft delete untuk data master yang masih dibutuhkan histori transaksi.
* Satu booking dapat memiliki beberapa percobaan pembayaran, tetapi hanya satu pembayaran sukses yang boleh menyelesaikan booking.

#### 8.4 Perhitungan Stok
$$\text{Available} = \text{Quota} - \text{Reserved Qty} - \text{Sold Qty}$$

Stok yang direservasi harus dikembalikan ketika booking kedaluwarsa atau dibatalkan. Saat pembayaran sukses, kuantitas berpindah dari reserved menjadi sold. Perubahan harus atomik agar tidak terjadi overselling.

---

### 9. UI/UX Requirements

#### 9.1 Design System

| Elemen | Spesifikasi |
| --- | --- |
| Primary | #123B72 |
| Secondary | #2563EB |
| Accent | #F59E0B |
| Background | #F1F5F9 |
| Typography | Inter atau Poppins |
| UI Framework | Bootstrap 5 |
| Style | Modern, minimalis, responsif, mudah digunakan |

#### 9.2 Halaman Customer

| Halaman | Komponen UI |
| --- | --- |
| Homepage | Hero section, pencarian acara, kategori, event populer, event terbaru. |
| Event Detail | Poster, deskripsi, jadwal, lokasi, kategori tiket, harga, tombol pesan. |
| Booking & Checkout | Pilihan tiket, jumlah, data pemesan, ringkasan biaya, pembayaran. |
| My Tickets | Daftar tiket, QR Code, detail transaksi, unduh PDF. |
| Profile | Data akun, ubah password, riwayat aktivitas. |

#### 9.3 Halaman Admin

| Halaman | Komponen UI |
| --- | --- |
| Dashboard | Statistik, grafik, transaksi terbaru, acara populer. |
| Data Users | Tabel, pencarian, filter, CRUD. |
| Event Categories | Tabel dan form kategori. |
| Events | Tabel acara dan form event. |
| Ticket Categories | Harga, kuota, periode penjualan. |
| Bookings | Tabel pemesanan dan status. |
| Payments | Data pembayaran dan status. |
| E-Tickets | Data tiket dan status. |
| Check-in | QR Scanner dan riwayat. |
| Reports | Filter periode, PDF, Excel. |
| Settings | Profil dan konfigurasi aplikasi. |

#### 9.4 Dashboard dan Ticket Officer
* Dashboard Admin: total acara, tiket terjual, transaksi, pendapatan, grafik penjualan, transaksi terbaru, acara populer, dan rekap check-in.
* Dashboard Organizer: acara yang dikelola, kuota, tiket terjual, tiket tersedia, pendapatan, peserta, dan statistik kehadiran.
* Halaman Officer: pilihan acara, kamera pemindai QR, hasil validasi, informasi peserta, status tiket, dan riwayat check-in.

---

### 10. API & Routing Requirements

#### 10.1 Daftar Endpoint

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| GET | / | Homepage |
| GET | /events | Daftar acara |
| GET | /events/{slug} | Detail acara |
| GET | /login | Halaman login |
| GET | /register | Halaman registrasi |
| POST | /auth/login | Proses login |
| POST | /auth/register | Proses registrasi |
| GET | /customer/dashboard | Dashboard customer |
| POST | /customer/bookings | Membuat booking |
| GET | /customer/bookings | Riwayat booking |
| GET | /customer/bookings/{code} | Detail booking |
| POST | /customer/payments | Membuat pembayaran |
| GET | /customer/tickets | Daftar tiket |
| GET | /customer/tickets/{code}/pdf | Download tiket |
| GET | /admin/dashboard | Dashboard admin |
| GET | /admin/users | Data pengguna |
| GET | /admin/events | Data acara |
| POST | /admin/events | Tambah acara |
| PUT | /admin/events/{id} | Update acara |
| DELETE | /admin/events/{id} | Hapus acara |
| GET | /admin/bookings | Data booking |
| GET | /admin/payments | Data pembayaran |
| GET | /admin/reports | Laporan |
| POST | /webhooks/payment | Callback pembayaran |

#### 10.2 Contoh Routing CodeIgniter 4
```php
<?php
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
// Public
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');
// Authentication
$routes->get('login', 'AuthController::login');
$routes->post('auth/login', 'AuthController::processLogin');
$routes->get('register', 'AuthController::register');
$routes->post('auth/register', 'AuthController::processRegister');
$routes->post('logout', 'AuthController::logout');
// Customer
$routes->group('customer', ['filter' => 'auth'], static function($routes) {
    $routes->get('dashboard', 'CustomerController::index');
    $routes->get('bookings', 'BookingController::index');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('tickets', 'ETicketController::index');
});
// Admin
$routes->group('admin', ['filter' => 'role:admin'], static function($routes) {
    $routes->get('dashboard', 'DashboardController::admin');
    $routes->resource('events');
    $routes->resource('users');
    $routes->get('bookings', 'BookingController::adminIndex');
    $routes->get('payments', 'PaymentController::index');
    $routes->get('reports', 'ReportController::index');
});
// Webhook - verify signature in controller/service
$routes->post('webhooks/payment', 'PaymentController::webhook');
```

Contoh route harus disesuaikan dengan alias filter yang didaftarkan di CI4. Terapkan authorization pada setiap aksi dan kepemilikan data. Webhook tidak bergantung pada sesi login pengguna, tetapi wajib memverifikasi signature dan data transaksi.

---

### 11. Business Rules & System Logic

#### 11.1 Perhitungan Harga

| Komponen | Contoh |
| --- | --- |
| Harga tiket VIP | Rp250.000 |
| Jumlah | 2 |
| Subtotal | Rp500.000 |
| Biaya admin | Rp5.000 |
| Diskon | Rp0 |
| Total pembayaran | Rp505.000 |

$$\text{Total} = (\text{Harga} \times \text{Quantity}) + \text{Admin Fee} - \text{Discount}$$

#### 11.2 Booking Status

| Status | Makna / Perpindahan |
| --- | --- |
| Pending | Booking dibuat, menunggu pembayaran. |
| Paid | Pembayaran telah diverifikasi. |
| Expired | Batas waktu pembayaran terlewati. |
| Cancelled | Booking dibatalkan sesuai aturan. |
| Refunded | Dana telah dikembalikan. |

#### 11.3 Ticket Status

| Status | Makna |
| --- | --- |
| Valid | Tiket telah diterbitkan dan belum digunakan. |
| Used | Tiket telah berhasil digunakan untuk check-in. |
| Cancelled | Tiket dibatalkan, misalnya karena refund yang disetujui. |

#### 11.4 Aturan Keamanan QR Code
* QR Code menyimpan token acak yang sulit ditebak, bukan sekadar nomor urut tiket.
* Token diverifikasi di server dan terikat pada satu tiket.
* Tiket harus sudah dibayar dan belum pernah digunakan.
* Check-in harus atomik untuk mencegah dua petugas memvalidasi tiket bersamaan.
* Sistem mencatat petugas, acara, dan waktu check-in.
* Token tidak boleh dapat digunakan untuk tiket lain.

#### 11.5 Payment Callback
* Verifikasi signature dari payment gateway.
* Cocokkan referensi transaksi dan nominal dengan data booking.
* Pastikan status transisi pembayaran sah.
* Gunakan idempotency agar callback berulang tidak menerbitkan tiket ganda.
* Simpan log callback untuk audit dan investigasi.

---

### 12. Testing Requirements

#### 12.1 Unit Testing

| Modul | Skenario |
| --- | --- |
| Authentication | Login dengan kredensial valid dan tidak valid. |
| Event | Tambah, edit, arsipkan acara. |
| Ticket | Penghitungan stok dan harga. |
| Booking | Pembuatan booking dan reservasi stok. |
| Payment | Validasi status dan callback pembayaran. |
| E-Ticket | Generate tiket dan QR Code. |
| Check-in | Validasi tiket dan pencegahan penggunaan ulang. |
| Reporting | Perhitungan rekap penjualan dan kehadiran. |

#### 12.2 Integration Testing
* Booking dengan database dan ticket categories.
* Payment dengan payment gateway sandbox.
* Payment callback dengan booking dan payment logs.
* Payment sukses dengan penerbitan e-ticket.
* QR Code dengan proses check-in.
* Database dengan laporan PDF dan Excel.

#### 12.3 User Acceptance Testing

| No. | Skenario | Hasil yang Diharapkan |
| --- | --- | --- |
| 1 | Customer registrasi | Akun berhasil dibuat. |
| 2 | Customer login | Berhasil masuk dashboard. |
| 3 | Admin menambah acara | Acara tersimpan. |
| 4 | Customer memesan tiket | Booking terbentuk. |
| 5 | Customer membayar | Status menjadi Paid setelah verifikasi. |
| 6 | Pembayaran kedaluwarsa | Booking menjadi Expired dan stok dilepas. |
| 7 | Sistem membuat e-ticket | QR Code tersedia. |
| 8 | Petugas scan tiket valid | Check-in berhasil. |
| 9 | Petugas scan tiket yang sudah digunakan | Sistem menolak. |
| 10 | Admin mencetak laporan | PDF berhasil diunduh. |

#### 12.4 Security Testing
* SQL Injection dan XSS.
* CSRF dan session management.
* Authentication dan authorization.
* Validasi upload file.
* Payment callback signature dan replay.
* Concurrent booking dan concurrent check-in.

---

### 13. Development Roadmap

| Sprint | Fokus | Output |
| --- | --- | --- |
| 1 | Setup CI4 dan database | Project foundation |
| 2 | Authentication & Role | Login dan manajemen pengguna |
| 3 | Event Management | CRUD acara |
| 4 | Ticket Management | Kategori tiket dan kuota |
| 5 | Booking & Payment | Transaksi pemesanan dan pembayaran |
| 6 | E-Ticket & QR | Tiket elektronik |
| 7 | QR Validation & Reporting | Check-in dan laporan |
| 8 | Testing & Deployment | Aplikasi siap diluncurkan |

Estimasi awal 8–12 minggu untuk tim kecil yang terdiri dari backend developer, frontend developer, dan tester. Estimasi perlu disesuaikan dengan kompleksitas payment gateway, desain UI, dan kebutuhan integrasi.

---

### 14. Deployment Requirements

#### 14.1 Environment

| Environment | Fungsi |
| --- | --- |
| Development | Pengembangan lokal. |
| Testing | Pengujian fitur dan integrasi. |
| Staging | Simulasi lingkungan produksi dan UAT. |
| Production | Aplikasi digunakan pelanggan. |

#### 14.2 Rekomendasi Server

| Komponen | Spesifikasi |
| --- | --- |
| Operating System | Ubuntu Server LTS |
| Web Server | Apache atau Nginx |
| PHP | Versi yang kompatibel dengan CI4 terpilih |
| Database | MySQL / MariaDB |
| SSL | HTTPS wajib untuk produksi |
| Storage | SSD dan ruang untuk file tiket/poster |
| Backup | Otomatis dan diuji pemulihannya |
| Monitoring | Application logs dan server metrics |

#### 14.3 Deployment Process
```
Development Local
|
Git Push
|
Automated / Manual Testing
|
Staging Deployment
|
UAT
|
Approval / Release
|
Production Deployment
|
Monitoring, Backup, Maintenance
```

---

### 15. MVP Scope & Future Development

#### 15.1 MVP – Minimum Viable Product

| Modul | Fitur MVP |
| --- | --- |
| Authentication | Login, register, logout |
| User Management | CRUD pengguna dan role |
| Event Management | CRUD acara |
| Ticket Management | Kategori, harga, kuota |
| Booking | Pemesanan tiket dan reservasi stok |
| Payment | Pembayaran dan verifikasi |
| E-Ticket | Generate PDF dan QR Code |
| Validation | Scan dan validasi tiket |
| Reporting | Laporan penjualan dan kehadiran |

#### 15.2 Future Development
* Multi-organizer marketplace.
* Promo dan voucher.
* Sistem referral.
* Refund otomatis.
* Notifikasi WhatsApp.
* Aplikasi Android/iOS.
* Dynamic pricing.
* Seating plan dan pemilihan kursi.
* Loyalty point.
* Analisis penjualan berbasis AI.
* Integrasi akuntansi dan dashboard analitik lanjutan.

---

### 16. Acceptance Criteria
* Seluruh role dapat login sesuai hak akses.
* Admin dapat mengelola pengguna dan acara.
* Organizer dapat mengelola acara yang menjadi tanggung jawabnya.
* Customer dapat melihat informasi acara dan melakukan pemesanan.
* Sistem mengelola stok secara konsisten dan mencegah overselling.
* Sistem dapat memproses pembayaran dan memverifikasi callback.
* Pembayaran terverifikasi menghasilkan e-ticket.
* Setiap e-ticket memiliki QR token unik.
* Petugas dapat memvalidasi QR Code.
* Tiket yang sudah digunakan tidak dapat digunakan kembali.
* Laporan transaksi dan kehadiran dapat diunduh.
* Sistem lolos pengujian keamanan dan UAT.
* Aplikasi dapat diakses melalui desktop dan perangkat mobile.

---

### 17. Assumptions & Constraints
* Versi pertama aplikasi berbasis web.
* CodeIgniter 4 digunakan sebagai backend framework.
* MySQL digunakan sebagai database utama.
* Bootstrap 5 digunakan untuk frontend.
* Payment gateway dipilih dari penyedia yang memiliki API dan webhook resmi.
* Satu tiket berlaku untuk satu peserta dan satu kali check-in.
* Booking memiliki batas pembayaran awal 15 menit dan dapat dikonfigurasi.
* Satu akun Organizer dapat mengelola beberapa acara.
* Satu event dapat memiliki beberapa kategori tiket.
* Pemesanan dan validasi QR online membutuhkan koneksi internet.

---

### 18. Rekomendasi Implementasi
PRD ini mendefinisikan TIKETIN sebagai aplikasi pemesanan tiket online dengan dua area utama:

| Customer Portal | Management Portal |
| --- | --- |
| Pencarian acara | Pengelolaan acara |
| Pemesanan dan pembayaran | Pengelolaan kategori dan kuota tiket |
| Riwayat transaksi | Pengelolaan transaksi dan peserta |
| E-ticket dan QR Code | Validasi QR Code dan check-in |
| Profil pelanggan | Dashboard dan laporan |

Urutan implementasi yang direkomendasikan:
* Bangun database, migration, dan struktur MVC CodeIgniter 4.
* Selesaikan authentication, authorization, dan role management.
* Kembangkan Event dan Ticket Management.
* Kembangkan Booking System dengan pengamanan stok.
* Integrasikan Payment Gateway.
* Bangun E-Ticket dan QR Code.
* Kembangkan QR Validation dan Reporting.
* Selesaikan UAT, security testing, dan deployment.

Prioritas teknis: gunakan Service Layer untuk logika transaksi, pembayaran, dan penerbitan tiket. Terapkan database transaction, locking stok, idempotency callback, audit log, serta otorisasi berbasis kepemilikan data. Hindari menempatkan seluruh business logic di Controller.

---

### 19. Artefak Pengembangan Berikutnya

| Tahap | Artefak | Tujuan |
| --- | --- | --- |
| 1 | ERD final dan SQL DDL | Memastikan relasi, constraint, index, dan skema database. |
| 2 | UI/UX Design | Mendesain halaman customer, admin, organizer, dan officer. |
| 3 | System Design CI4 | Menetapkan Model, Controller, Service, Filter, dan Routes. |
| 4 | Implementation | Membangun source code aplikasi. |
| 5 | Testing & Deployment | Menyiapkan test case, UAT, server, dan rilis. |

Rekomendasi langkah berikutnya adalah menyelesaikan ERD final, SQL Database MySQL, dan CodeIgniter 4 Migrations agar seluruh modul mempunyai fondasi data yang konsisten.
