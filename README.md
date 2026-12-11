# SIPAT - Sistem Antrian Online Terpadu Klinik Menganti

Aplikasi antrian klinik berbasis Laravel: pendaftaran online pasien umum dengan akun pasien, antrian terpadu BPJS + umum dalam satu nomor urut, check-in + cetak kartu, dan dashboard monitoring.

Dokumen perencanaan dan rencana sprint ada di `docs/` (mulai dari `docs/PLAN.md`). Usulan pasca-MVP (belum diimplementasikan): `docs/RENCANA_BRIDGING_PCARE.md`.
Panduan produksi dua instance (pasien/staf), HTTPS, IP whitelist, dan backup ada di `docs/PANDUAN_DEPLOYMENT_KEAMANAN.md`.

## Kebutuhan
- PHP >= 8.3 (diuji pada 8.4) dengan ekstensi `zip` aktif (dibutuhkan Filament)
- Composer
- MySQL 8
- Node.js + npm

## Menjalankan
1. `composer install`
2. `npm install`
3. Salin `.env.example` menjadi `.env`, sesuaikan kredensial DB, lalu `php artisan key:generate`
4. Buat database `sipat_klinik_menganti`, lalu `php artisan migrate --seed`
5. `npm run build` (atau `npm run dev` saat pengembangan)
6. `php artisan serve`

- **Halaman pasien** (Bootstrap): `/`, `/pasien/register`, `/pasien/login`, `/pasien/daftar`, `/pasien/dashboard`, `/status/{noAntrean}`
- **Panel staf** (Filament): `/panel` - akun seeder `admin`, `petugas`, `manajemen`, `dokter` (password awal `password`)

> **Penting:** ganti seluruh password awal sebelum serah terima melalui **Panel -> Akun -> Ubah Password**
> atau `php artisan sipat:ganti-password <username>`. Jangan menjalankan `php artisan migrate --seed`
> di produksi setelah password diubah.

### Akun pasien
- Pendaftaran mandiri di `/pasien/register` otomatis menerbitkan **No RM** (`RM-{TAHUN}-{URUTAN}`) dan
  meminta persetujuan **Kebijakan Privasi** (`/kebijakan-privasi`).
- Login tanpa password di `/pasien/login`: cukup benar **2 dari 3** data (No RM / No telepon / Tanggal lahir).
- Booking online (`/pasien/daftar`) hanya untuk pasien **UMUM** dan wajib punya akun; pasien BPJS tetap lewat loket (petugas input dari Mobile JKN).
- Pasien hanya boleh memiliki **satu antrean aktif per hari**. Halaman status publik menyamarkan nama dan
  No RM; detail lengkap dan aksi batal/jadwal-ulang hanya untuk pemilik yang sudah login.

Profil klinik (alamat, telepon, jam layanan, peta) diatur di `config/klinik.php`. Nilainya masih **contoh** -
ganti dengan data resmi klinik lalu ubah `'contoh' => false` agar penanda di footer hilang.

Jika tampilan panel tidak ter-style, jalankan `php artisan filament:assets`.

## Keamanan Produksi

- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `LOG_LEVEL=warning`.
- Aktifkan HTTPS dan `SESSION_SECURE_COOKIE=true`; set `TRUSTED_PROXIES` hanya jika di belakang proxy.
- Document root **wajib** ke folder `public/`; jangan mengekspos `.env`, `storage`, atau `vendor`.
- Instance staf sebaiknya dibatasi IP klinik/VPN. Panduan lengkap: `docs/PANDUAN_DEPLOYMENT_KEAMANAN.md`.
- Status publik menyamarkan nama/No RM; data lengkap hanya untuk pemilik antrean.
- Audit Trail dapat dibuka Admin/Manajemen di **Panel -> Sistem -> Audit Trail**.
- Rate limit login/registrasi/status/booking dapat diatur di `.env` (`THROTTLE_*`).

## Pengujian
```bash
php artisan test
vendor/bin/pint
```

## Status
- **Semua sprint (1-5) selesai**: pendaftaran online pasien umum, antrian tunggal (A-001), estimasi waktu, auth + RBAC + audit trail, input BPJS/walk-in, check-in + kartu antrian, panel Filament (master data + dashboard + panduan pengguna), batal/jadwal ulang, notifikasi status, backup harian.
- **Pasca-MVP**: akun pasien - No RM otomatis, login 2 dari 3, dashboard/riwayat/profil pasien, booking online wajib akun, serta pengerasan keamanan hasil audit (privasi status, rate limit berlapis, ubah password staf, audit login, security headers, backup terenkripsi opsional).
- Checklist pengujian & UAT: `docs/UAT.md`. Rencana per sprint: `docs/PLAN.md`.
- Laporan Black Box Testing: `docs/Laporan_Black_Box_Testing_SIPAT.pdf` (55 skenario; 5 bug ditemukan & diperbaiki).
- **126 test** lulus (549 assertion), termasuk test keamanan di `tests/Feature/KeamananTest.php`.

## Backup & pemulihan
- Backup manual: `php artisan sipat:backup` (otomatis tiap hari 21:00 WIB lewat scheduler, simpan 7 file terakhir).
- Enkripsi opsional: set `SIPAT_BACKUP_ENCRYPT=true` dan `SIPAT_BACKUP_PASSPHRASE`; hasil menjadi `.sql.enc`.
- Pemulihan: dekripsi file `.enc` terlebih dahulu (lihat panduan deployment), lalu `php artisan sipat:restore <file.sql> --force`.
