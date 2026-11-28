# Admin-Event-Runner

Aplikasi backend event runner untuk mengelola event, member, pendaftaran, dan pembelian merchandise. Aplikasi ini dirancang untuk memudahkan panitia dalam mengelola seluruh aspek acara baik secara online maupun offline.

---

## 📋 Daftar Isi

- [Tentang Aplikasi](#tentang-aplikasi)
- [Fitur Utama](#fitur-utama)
- [Tech Stack](#tech-stack)
- [Dependensi](#dependensi)
- [Struktur Database](#struktur-database)
- [Struktur Direktori](#struktur-direktori)
- [Persyaratan Sistem](#persyaratan-sistem)
- [Cara Instalasi](#cara-instalasi)
- [Konfigurasi Awal](#konfigurasi-awal)
- [Penggunaan](#penggunaan)
- [Lisensi](#lisensi)

---

## 📖 Tentang Aplikasi

**Admin-Event-Runner** adalah sistem informasi berbasis web yang digunakan untuk mengelola acara (event), mulai dari pendaftaran peserta, penjualan merchandise, hingga check-in pada hari acara. Aplikasi ini cocok digunakan oleh tim panitia event, marathon, seminar, pameran, dan aktivitas serupa.

Aplikasi ini dikembangkan menggunakan PHP native dengan database MySQL/MariaDB dan memiliki antarmuka yang responsif menggunakan Bootstrap 5.

**Author:** Parasilva Technology  
**Link:** https://parasilva.tech

## ✨ Fitur Utama

### 1. Dashboard
- Tampilan ringkasan dan statistik aplikasi (total member, event, merchandise, transaksi)
- Grafik pendaftaran member baru per bulan (ApexCharts) dengan indikator loading
- Daftar 6 pendaftar member terbaru serta ringkasan status member, status event, dan kategori transaksi
- Navigasi cepat ke berbagai modul

### 2. Manajemen Akses (Akses)
- **Fitur Aplikasi**: Pengelolaan daftar fitur yang tersedia dalam sistem
- **Entitas/Level**: Pengelolaan level atau entitas akses pengguna
- **Akun Akses**: Pengelolaan akun pengguna dan hak akses mereka

### 3. Manajemen Member
- Pengelolaan data member/peserta
- Validasi email dan status keanggotaan

### 4. Manajemen Event
- Pengelolaan data acara (nama, tanggal, keterangan, poster)
- Pengaturan kategori event dan biaya pendaftaran
- Manajemen peserta event
- Pembuatan dan manajemen sertifikat
- Bib number untuk peserta
- Check-in peserta melalui QR Code

### 5. Manajemen Merchandise
- Pengelolaan katalog merchandise/barang
- Stok, harga, dimensi, dan varian produk
- Deskripsi dan foto produk

### 6. Transaksi
- **Registrasi Event**: Pendaftaran peserta ke event
- **Penjualan Merch**: Transaksi pembelian merchandise
- Detail transaksi dan riwayat pembayaran

### 7. Konten Web
- **Konten Utama**: Pengelolaan konten halaman utama website
- **Galeri/Album**: Pengelolaan foto dan album galeri
- **Konten Video**: Pengelolaan video konten
- **Testimoni**: Pengelolaan testimoni dari pengguna

### 8. Laporan
- Laporan transaksi
- Log sistem (aktivitas pengguna)
- Web viewer (statistik pengunjung website)

### 9. Pengaturan (Setting)
- **Pengaturan Umum**: Informasi bisnis, logo, favicon, base URL
- **Payment Gateway**: Konfigurasi gateway pembayaran
- **Email Gateway**: Konfigurasi gateway email
- **Raja Ongkir**: Integrasi layanan pengiriman Raja Ongkir
- **API Key**: Pengelolaan kunci API untuk integrasi eksternal
- **Wilayah**: Data provinsi, kabupaten, kecamatan, desa
- **Pengaturan Transaksi**: PPN/PPH, biaya layanan, pengiriman

### 10. Check In
- Fitur check-in peserta event menggunakan QR Code

### 11. Bantuan (Help)
- Pusat bantuan dan dokumentasi penggunaan

## 🛠 Tech Stack

### Backend
| Teknologi | Versi | Keterangan |
|-----------|-------|------------|
| PHP | 8.5 | Bahasa pemrograman server-side |
| MySQL  | 8.4.7 | Basis data relasional |
| Apache Web Server | - | Web server (WAMP/XAMPP) |

### Frontend
| Teknologi | Versi | Keterangan |
|-----------|-------|------------|
| HTML5 | - | Markup language |
| CSS3 | - | Styling |
| JavaScript (ES6+) | - | Logika client-side |
| Bootstrap | 5.3.8 | CSS Framework |
| jQuery | 4.1.0 | JavaScript Library |
| Chart.js | 4.6.2 | Visualisasi grafik |
| ApexCharts | 8.9.2 | Visualisasi grafik |
| ECharts | 6.1.0 | Visualisasi grafik |
| Quill | 2.0.3 | Rich Text Editor |
| TinyMCE | 8.11.0 | Rich Text Editor |
| SweetAlert2 | 11.26.26 | Notifikasi popup |
| HTML5 QRCode | 2.3.8 | Pemindai QR Code |
| Signature Pad | 5.1.8 | Tanda tangan digital |
| Boxicons | 2.1.4 | Icon library |
| Bootstrap Icons | 1.13.2 | Icon library |
| Remixicon | 4.9.1 | Icon library |
| MDB UI Kit | 9.3.0 | UI Components |
| jQuery Mask Plugin | 1.14.16 | Input masking |

## 📦 Dependensi

### Composer (PHP)

| Paket | Versi | Keterangan |
|-------|-------|------------|
| `phpoffice/phpspreadsheet` | ^5.0 | Membaca dan menulis file spreadsheet (Excel) |
| `chillerlan/php-qrcode` | ^6.0 | Generator dan pembaca QR Code |

**Dependensi transitif Composer:**
- `chillerlan/php-settings-container` ^3.2.1
- `composer/pcre` ^3.4.0
- `maennchen/zipstream-php` ^3.2.2
- `markbaker/complex` ^3.0.2
- `markbaker/matrix` ^3.0.1
- `phpoffice/wmf` ^0.2.1
- `psr/simple-cache` ^3.0.0

### NPM / Node.js (Frontend)

| Paket | Versi | Keterangan |
|-------|-------|------------|
| `@boxicons/js` | ^1.0.1 | Boxicons JavaScript |
| `apexcharts` | ^8.9.2 | ApexCharts library |
| `bootstrap` | ^5.3.8 | Bootstrap CSS/JS |
| `bootstrap-icons` | ^1.13.2 | Bootstrap Icons |
| `boxicons` | ^2.1.4 | Boxicons CSS |
| `chart.js` | ^4.6.2 | Chart.js library |
| `echarts` | ^6.1.0 | ECharts library |
| `html5-qrcode` | ^2.3.8 | HTML5 QR Code scanner |
| `jquery` | ^4.1.0 | jQuery library |
| `jquery-mask-plugin` | ^1.14.16 | jQuery input masking |
| `mdb-ui-kit` | ^9.3.0 | Material Design for Bootstrap |
| `quill` | ^2.0.3 | Quill rich text editor |
| `remixicon` | ^4.9.1 | Remix Icon |
| `signature_pad` | ^5.1.8 | Signature Pad library |
| `sweetalert2` | ^11.26.26 | SweetAlert2 popup |
| `tinymce` | ^8.11.0 | TinyMCE rich text editor |

## 🗄️ Struktur Database

Database yang digunakan adalah **`kuningan_runners`**. File schema SQL terdapat di:

```
_db/scema.sql
```

Beberapa tabel utama dalam database:

| Tabel | Keterangan |
|-------|------------|
| `akses` | Data akun akses pengguna |
| `akses_fitur` | Daftar fitur aplikasi |
| `akses_ijin` | Izin akses fitur per pengguna |
| `akses_login` | Session dan token login |
| `member` | Data member/peserta |
| `event` | Data acara/event |
| `event_kategori` | Kategori event |
| `event_peserta` | Peserta terdaftar di event |
| `barang` | Data merchandise/barang |
| `transaksi` | Data transaksi pendaftaran dan penjualan |
| `transaksi_rincian` | Detail item dalam transaksi |
| `transaksi_payment` | Data pembayaran |
| `setting_general` | Pengaturan umum aplikasi |
| `setting_payment` | Pengaturan payment gateway |
| `setting_email_gateway` | Pengaturan email gateway |
| `api_raja_ongkir` | Pengaturan Raja Ongkir |
| `wilayah` | Data wilayah Indonesia |
| `log` | Log aktivitas sistem |
| `web_galeri` | Data galeri foto |
| `web_testimoni` | Data testimoni |
| `web_vidio` | Data konten video |


## 📁 Struktur Direktori

## 🖥️ Persyaratan Sistem

### Server
- **Web Server**: Apache (disarankan XAMPP, WAMP, atau Laragon)
- **PHP**: Versi 8.2 atau lebih baru
- **Database**: MySQL 5.7+ atau MariaDB 10.3+
- **Ekstensi PHP yang diperlukan**:
  - `mysqli`
  - `mbstring`
  - `gd`
  - `zip`
  - `xml`
  - `curl`
  - `json`
  - `fileinfo`

### Client
- Browser modern (Chrome, Firefox, Edge, Safari)
- JavaScript diaktifkan
- Koneksi internet untuk memuat CDN (Google Fonts, dll.)

## 🚀 Cara Instalasi

### Langkah 1: Clone atau Unduh Repository

Clone repository ini dari GitHub:

```bash
git clone https://github.com/solihulhadi141213/Admin-Event-Runner.git
```

Atau unduh berkas ZIP dari repository dan ekstrak ke folder web server Anda.

### Langkah 2: Letakkan File di Web Server

Salin semua file ke direktori root web server Anda. Contoh untuk WAMP:

```
C:\wamp64\www\Admin-Event-Runner\
```

Atau untuk XAMPP:

```
C:\xampp\htdocs\Admin-Event-Runner\
```

### Langkah 3: Instal Dependensi Composer

Buka terminal/command prompt di direktori project, lalu jalankan:

```bash
composer install
```

Perintah ini akan menginstal semua dependensi PHP yang terdaftar di `composer.json` ke folder `vendor/`.

### Langkah 4: Instal Dependensi NPM (Frontend)

Jika Anda memiliki Node.js terinstal, jalankan:

```bash
npm install
```

Perintah ini akan menginstal semua dependensi frontend yang terdaftar di `package.json` ke folder `node_modules/`.

> **Catatan**: Jika tidak dapat menjalankan `npm install`, pastikan file-file di `node_modules/` sudah tersedia atau salin dari sumber yang valid.

### Langkah 5: Buat Database

1. Buka phpMyAdmin (biasanya di `http://localhost/phpmyadmin`)
2. Buat database baru dengan nama: **`kuningan_runners`**
3. Impor file skema database yang terdapat di:
   ```
   _db/scema.sql
   ```

## ⚙️ Konfigurasi Awal

Setelah instalasi, lakukan pengaturan awal melalui halaman **Pengaturan Umum** (`index.php?Page=SettingGeneral`):

1. **Title Page**: Judul halaman aplikasi
2. **Alamat Bisnis**: Alamat organisasi/panitia
3. **Email Bisnis**: Email kontak bisnis
4. **Telepon Bisnis**: Nomor telepon kontak
5. **Logo**: Unggah logo aplikasi
6. **Favicon**: Unggah favicon
7. **Base URL**: URL dasar aplikasi

Konfigurasikan juga modul-modul berikut sesuai kebutuhan:

- **Payment Gateway** (`index.php?Page=SettingPayment`)

## 💻 Penggunaan

### Login
Akses halaman login di:
```
http://localhost/Admin-Event-Runner/Login.php
```

Masukkan email dan password yang terdaftar untuk masuk ke dashboard.

### Manajemen Event
1. Masuk ke menu **Event**
2. Tambahkan event baru dengan mengisi formulir
3. Atur tanggal mulai, selesai, dan pendaftaran
4. Unggah poster event
5. Kelola kategori dan biaya pendaftaran

### Pendaftaran Peserta
1. Masuk ke menu **Transaksi > Registrasi Event**
2. Pilih event dan kategori
3. Isi data peserta
4. Lakukan pembayaran

### Penjualan Merchandise
1. Masuk ke menu **Merchandise** untuk menambahkan produk
2. Masuk ke menu **Transaksi > Penjualan Merch** untuk transaksi jual

### Check-in Acara
1. Masuk ke menu **Check In**
2. Scan QR Code peserta untuk melakukan check-in

- **Email Gateway** (`index.php?Page=SettingEmail`)
- **Raja Ongkir** (`index.php?Page=RajaOngkir`)
- **API Key** (`index.php?Page=ApiKey`)
- **Wilayah** (`index.php?Page=RegionalData`)
- **Pengaturan Transaksi** (`index.php?Page=SettingTransaksi`)

4. Klik **Go** atau **Import** untuk menjalankan skema

### Langkah 6: Konfigurasi Koneksi Database

Buka file `c:\wamp64\www\Admin-Event-Runner\_Config\Connection.php` dan sesuaikan dengan konfigurasi database Anda:

```php
<?php
    $servername = "localhost";
    $username = "root";       // Sesuaikan dengan username database Anda
    $password = "";           // Sesuaikan dengan password database Anda
    $db = "kuningan_runners"; // Nama database
    $Conn = new mysqli($servername, $username, $password, $db);
    if ($Conn->connect_error) {
        die("Connection failed: " . $Conn->connect_error);
    }
?>
```

### Langkah 7: Jalankan Aplikasi

Pastikan web server (Apache) dan database (MySQL) sedang berjalan, lalu buka browser dan akses:

```
http://localhost/Admin-Event-Runner/
```

Anda akan diarahkan ke halaman login jika belum terautentikasi.


### Alat Pengembangan
- Composer (untuk manajemen dependensi PHP)
- Node.js dan npm (untuk manajemen dependensi frontend)


```
Admin-Event-Runner/
├── index.php                      # Entry point utama aplikasi
├── Login.php                      # Halaman login
├── LupaPassword.php               # Halaman lupa password
├── ResetPassword.php              # Halaman reset password
├── CetakNota.php                  # Cetak nota transaksi
├── CetakResi.php                  # Cetak resi pengiriman
├── MapRute.php                    # Halaman peta rute
├── qr_code.php                    # Generator QR code
├── Sertifikat.php                 # Halaman sertifikat
├── ImageDirection.php             # Helper arah gambar
├── ImageProxy.php                 # Proxy gambar
├── ImageReader.php                # Pembaca gambar
├── PdfReader.php                  # Pembaca PDF
├── phpinfo.php                    # Info PHP
├── default.php                    # Halaman default
├── composer.json                  # Konfigurasi dependensi PHP
├── composer.lock                  # Lock file dependensi PHP
├── package.json                   # Konfigurasi dependensi NPM
├── package-lock.json              # Lock file dependensi NPM
├── LICENSE                        # File lisensi
├── .gitignore                     # File yang diabaikan git
├── README.md                      # Dokumentasi aplikasi (file ini)
├── assets/                        # Aset statis (CSS, fonts, img, js)
│   ├── css/
│   ├── fonts/
│   └── img/
├── node_modules/                  # Dependensi NPM (di-generate)
├── vendor/                        # Dependensi Composer (di-generate)
├── _Api/                          # Endpoint API internal
├── _Config/                       # Konfigurasi aplikasi
├── _Page/                         # Halaman-halaman aplikasi
├── _Partial/                      # Komponen halaman yang digunakan berulang
└── _db/                           # File basis data
    └── scema.sql                  # Skema database SQL
```

