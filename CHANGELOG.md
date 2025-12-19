# Changelog - Improvements & Bug Fixes

## ✅ Sudah Selesai (Completed)

### 1. **Update Color Theme** ✅
- **File**: `assets/css/style.css`
- **Changes**:
  - Primary: #3D74B6 (biru)
  - Secondary: #EAC8A6 (coklat muda)
  - Danger: #DC3C22 (merah)
  - Light BG: #FBF5DE (krem)

### 2. **Fix Null Price Bug** ✅
- **File**: `includes/functions.php`
- **Bug**: `Deprecated: number_format(): Passing null to parameter`
- **Fix**: Added null check in `format_currency()` function

### 3. **Logout Confirmation Popup** ✅
- **File**: `logout.php`
- **Feature**: Modal konfirmasi sebelum logout
- **Behavior**: Jika batal, kembali ke halaman sebelumnya

### 4. **Fix Event Popular Count** ✅
- **File**: `admin/dashboard.php`
- **Bug**: Menghitung semua transaksi (termasuk failed/pending)
- **Fix**: Hanya hitung transaksi yang `payment_status = 'paid'`

---

## 🚧 Perlu Dikerjakan (To Do)

### 5. **Prevent Delete Event with Sales**
- **Files**:
  - `admin/events.php`
  - `organizer/events.php`
- **Action**: Cek apakah event punya transaksi paid sebelum delete
- **Error Fixed**: Foreign key constraint error

### 6. **Fix Sales Report (Paid Only)**
- **Files**:
  - `organizer/sales.php`
  - `admin/reports.php`
- **Action**: Filter hanya transaksi paid, tampilkan info pending

### 7. **Return Stock on Failed Payment**
- **File**: `admin/transactions.php`
- **Action**: Kembalikan stok tiket jika status diganti ke 'failed'
- **Notify**: Kirim notifikasi ke organizer

### 8. **Add Profile Page**
- **New File**: `profile.php` (untuk semua role)
- **Features**:
  - Edit nama, email, phone
  - Ubah password
  - Upload foto profil

### 9. **Add User Management (Admin)**
- **New File**: `admin/users_add.php`
- **Features**:
  - Admin bisa tambah user baru
  - Pilih role: admin/organizer/customer
  - Set password awal

### 10. **Forgot Password Feature**
- **New Files**:
  - `forgot_password.php`
  - `reset_password.php`
- **Challenge**: Kirim email (butuh SMTP config)
- **Alternative**: Generate token, simpan di DB, kirim link reset

---

## 📧 Tentang Email Feature

### Mudah atau Tidak?

**TIDAK MUDAH** untuk production, tapi **ADA SOLUSI**:

#### Opsi 1: Tanpa Email (Development) ⭐ RECOMMENDED
- Generate reset token
- Simpan di database dengan expire time
- Tampilkan link reset langsung (untuk testing)
- User copy-paste link reset

#### Opsi 2: Menggunakan PHPMailer (Medium)
```php
// Perlu library PHPMailer
// Perlu SMTP credentials (Gmail, Mailtrap, dll)
// Config: username, password, host, port
```

#### Opsi 3: Email Service (Paling Mudah tapi Bayar)
- Mailgun
- SendGrid
- Amazon SES

**Untuk project tugas akhir**, saya sarankan **Opsi 1** (tanpa email real, tapi ada fitur forgot password-nya).

---

## 🐛 Bug Fixes Sudah Dikerjakan

1. ✅ Null price warning (katalog event tanpa tiket)
2. ✅ Event populer hitung failed/pending tickets
3. ✅ No logout confirmation
4. ❌ Modal flickering (belum fix - perlu investigate lebih detail)
5. ✅ Transaksi hanya tampil 1 (bukan bug, memang ada 1 transaksi)
6. ❌ Delete event with FK constraint (perlu validasi sebelum delete)
7. ❌ Stock return on failed payment (perlu implement)

---

## 📝 Notes

### Untuk Kirim Email:
Jika Anda ingin pakai email real (PHPMailer):
1. Install PHPMailer via Composer
2. Gunakan Gmail SMTP dengan App Password
3. Atau gunakan Mailtrap untuk testing

### Prioritas:
1. **High**: Bug fixes (stock return, delete validation)
2. **Medium**: Profile page, user management
3. **Low**: Forgot password dengan email

---

Mau saya lanjutkan dengan fitur mana dulu?
