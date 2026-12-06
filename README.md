# MyStok Elektronik

Aplikasi web manajemen inventaris barang elektronik dan mutasi stok berbasis PHP Native & MySQL (XAMPP).

## Struktur Folder Utama
- `config/db.php` & `config/database.sql` — koneksi database, helper sesi/redirect, dan skema SQL
- `auth/login.php` & `auth/logout.php` — autentikasi masuk dan keluar sistem
- `index.php` — dashboard ringkasan stok dan 5 mutasi terakhir
- `barang/index.php`, `barang/simpan.php`, `barang/edit.php`, `barang/hapus.php` — kelola data barang elektronik
- `stok/mutasi.php` — pencatatan stok masuk/keluar, rekap, dan filter riwayat mutasi
- `laporan/stok.php` — laporan stok, estimasi nilai stok, filter status, dan cetak laporan

## Cara Menjalankan di XAMPP
1. Tempatkan folder proyek di `D:\xampp\htdocs\mystok-elektronik`.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Import `config/database.sql` ke phpMyAdmin.
4. Buka `http://localhost/mystok-elektronik/auth/login.php` lalu masuk dengan:
   - **Username:** `admin`
   - **Password:** `admin123`