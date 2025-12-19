# Sistem Informasi Pemesanan Tiket Online

Aplikasi berbasis web untuk sistem pemesanan tiket event online dengan 3 role: Admin, Organizer, dan Customer.

## Fitur Utama

### Admin
- Dashboard dengan statistik lengkap
- Kelola semua event
- Kelola user (Customer & Organizer)
- Verifikasi transaksi dan pembayaran
- Kelola kategori event dan tiket
- Laporan penjualan

### Organizer
- Dashboard organizer
- Buat dan kelola event sendiri
- Kelola tiket untuk setiap event
- Lihat statistik penjualan event
- Monitor transaksi tiket

### Customer
- Browse dan cari event
- Filter event berdasarkan kategori
- Detail event dan pilih tiket
- Keranjang belanja
- Checkout dan pembayaran
- Upload bukti pembayaran
- Lihat riwayat pesanan
- Download e-ticket

## Teknologi

- **Backend**: PHP Native
- **Database**: MySQL
- **Frontend**: HTML, CSS, JavaScript, Bootstrap 5
- **Icons**: Bootstrap Icons

## Cara Instalasi

### Pilihan 1: Menggunakan PHP Built-in Server (RECOMMENDED - Lebih Mudah)

#### 1. Persiapan
Pastikan Anda sudah menginstal:
- PHP (minimal versi 7.4)
- MySQL atau MariaDB
- Browser (Chrome, Firefox, dll)

#### 2. Setup Database
1. Start MySQL server
2. Buka terminal/command prompt
3. Login ke MySQL:
   ```bash
   mysql -u root -p
   ```
4. Buat database dan import:
   ```sql
   CREATE DATABASE ticketing_system;
   exit;
   ```
5. Import file database:
   ```bash
   mysql -u root -p ticketing_system < database.sql
   ```

   **ATAU** gunakan phpMyAdmin:
   - Buka http://localhost/phpmyadmin
   - Buat database `ticketing_system`
   - Import file `database.sql`

#### 3. Konfigurasi Aplikasi
1. Buka file `includes/config.php` dan sesuaikan konfigurasi database:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // isi password MySQL Anda
   define('DB_NAME', 'ticketing_system');
   ```

2. Pastikan folder `uploads` sudah ada:
   - `uploads/events/`
   - `uploads/payments/`

#### 4. Jalankan Aplikasi
1. Buka terminal/command prompt
2. Masuk ke folder project:
   ```bash
   cd /path/to/ticketing-system
   ```
3. Jalankan PHP server:
   ```bash
   php -S localhost:8000
   ```

   **ATAU gunakan port lain:**
   ```bash
   php -S localhost:8080
   php -S localhost:3000
   ```

4. Buka browser dan akses:
   ```
   http://localhost:8000
   ```

---

### Pilihan 2: Menggunakan XAMPP/WAMP

#### 1. Persiapan
Pastikan Anda sudah menginstal:
- XAMPP atau WAMP (Apache + PHP + MySQL)
- Browser (Chrome, Firefox, dll)

#### 2. Setup Database
1. Start Apache dan MySQL di XAMPP Control Panel
2. Buka **phpMyAdmin** (http://localhost/phpmyadmin)
3. Buat database baru dengan nama `ticketing_system`
4. Import file `database.sql`:
   - Klik database `ticketing_system`
   - Pilih tab "Import"
   - Pilih file `database.sql`
   - Klik "Go"

#### 3. Setup Aplikasi
1. Copy folder `ticketing-system` ke folder `htdocs` (XAMPP) atau `www` (WAMP):
   ```
   C:\xampp\htdocs\ticketing-system
   ```

2. Edit file `includes/config.php` ubah SITE_URL:
   ```php
   define('SITE_URL', 'http://localhost/ticketing-system');
   ```

3. Pastikan folder `uploads` memiliki permission write:
   - `uploads/events/`
   - `uploads/payments/`

#### 4. Jalankan Aplikasi
1. Start Apache dan MySQL di XAMPP Control Panel
2. Buka browser dan akses:
   ```
   http://localhost/ticketing-system
   ```

## Default Login

### Admin
- **Email**: admin@ticketing.com
- **Password**: test1234

### Organizer & Customer
- Daftar melalui halaman register
- Pilih role saat registrasi

## Struktur Database

### Tabel Utama
- `users` - Data user (Admin, Organizer, Customer)
- `events` - Data event
- `tickets` - Jenis tiket untuk setiap event
- `orders` - Transaksi pemesanan
- `order_items` - Detail item pesanan
- `e_tickets` - E-ticket yang digenerate
- `event_categories` - Kategori event
- `ticket_categories` - Kategori tiket
- `vouchers` - Kode promo
- `reviews` - Review event

## Struktur Folder

```
ticketing-system/
├── admin/              # Halaman admin
├── organizer/          # Halaman organizer
├── customer/           # Halaman customer
├── includes/           # File konfigurasi dan fungsi
├── assets/             # CSS, JS, Images
├── uploads/            # Upload files
│   ├── events/        # Gambar event
│   └── payments/      # Bukti pembayaran
├── index.php          # Homepage
├── login.php          # Login
├── register.php       # Register
├── logout.php         # Logout
├── database.sql       # SQL database
└── README.md          # Dokumentasi
```

## Alur Penggunaan

### Customer
1. Register sebagai Customer
2. Login
3. Browse event di homepage
4. Klik detail event
5. Pilih tiket dan jumlah
6. Tambah ke keranjang
7. Checkout
8. Pilih metode pembayaran
9. Upload bukti pembayaran
10. Tunggu verifikasi admin
11. Download e-ticket setelah diverifikasi

### Organizer
1. Register sebagai Organizer
2. Login
3. Buat event baru
4. Tambahkan tiket untuk event
5. Set harga dan kuota tiket
6. Aktifkan event
7. Monitor penjualan

### Admin
1. Login sebagai admin
2. Verifikasi pembayaran customer
3. Kelola event dan user
4. Lihat laporan dan statistik

## Troubleshooting

### Error Database Connection
- Pastikan MySQL sudah running
- Cek konfigurasi di `includes/config.php`
- Pastikan database `ticketing_system` sudah dibuat

### Upload File Gagal
- Pastikan folder `uploads/` memiliki permission write
- Cek `php.ini` untuk `upload_max_filesize` dan `post_max_size`

### Session Error
- Pastikan PHP session sudah enabled
- Cek permission folder session PHP

## Pengembangan Lebih Lanjut

Fitur yang bisa ditambahkan:
- Payment gateway integration (Midtrans, Xendit)
- QR Code generator untuk e-ticket
- Email notification
- SMS notification
- Seat selection untuk event
- Rating dan review system
- Sistem refund
- Dashboard analytics lebih lengkap
- Export laporan ke Excel/PDF

## Kontak

Untuk pertanyaan atau bantuan, silakan hubungi developer.

---

© 2024 Sistem Informasi Pemesanan Tiket Online
