# Craft — Personal Diary & Finance Tracker

**Dibuat oleh [Sipa Nurul Sa'ban]**  
**Copyright © 2026 Sipa Nurul Sa'ban. All Rights Reserved.**

<div align="center">
  <img src="aset/logo.svg" alt="Logo Craft" width="96">
</div>

Craft adalah aplikasi personal productivity berbasis PHP & MySQL untuk mencatat jurnal harian, keuangan, to-do list, habit tracker, label/tagar, dan pengingat refleksi dalam satu pengalaman responsif.

**Teknologi:** ![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?logo=php&logoColor=white) ![MySQL](https://img.shields.io/badge/MySQL-4479A1?logo=mysql&logoColor=white) ![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-38B2AC?logo=tailwindcss&logoColor=white) ![PWA](https://img.shields.io/badge/PWA-Ready-5A0FC8)

[Live Demo](#) · [Download APK](#)

## Pratinjau

| Desktop Dashboard | Desktop Rekap |
|---|---|
| ![Dashboard Desktop](docs/screenshots/desktop-dashboard.png) | ![Rekap Desktop](docs/screenshots/desktop-rekap.png) |

| Desktop Rekap Aktivitas | Tampilan Mobile |
|---|---|
| ![Rekap Aktivitas](docs/screenshots/desktop-aktivitas.png) | ![Tampilan Mobile](docs/screenshots/mobile-view.png) |

## Fitur Utama

- Autentikasi multi-user, sesi aman, edit profil, username/email, dan ganti password.
- Jurnal harian dengan tagar, pemantik ide bawaan, dan pemantik ide kustom.
- Pencatatan pemasukan/pengeluaran, limit pengeluaran harian, dan rekap mingguan.
- To-do list per tanggal dengan checkbox, progres, edit, dan penghapusan.
- Habit tracker, streak, kalender progres bulanan, dan rekap aktivitas.
- Pengingat browser harian dengan Web Audio dan sinkronisasi Service Worker.
- PWA dengan manifest, ikon Android/iOS, cache dasar, dan dukungan offline.
- Navigasi desktop sidebar dan mobile slide drawer/bottom navigation.

## Pendekatan Desain

Craft memakai **warm editorial palette** dengan latar krem lembut, kartu putih, border hangat, peach/dusty rose sebagai aksen aktif, serta kontras cokelat lembut. Tipografi dipadukan dari **Lora** untuk judul, **DM Sans** untuk teks antarmuka, dan **Quicksand** untuk indikator waktu/progres.

## Persyaratan

- PHP 8.1 atau lebih baru
- MySQL/MariaDB
- XAMPP atau server web lokal
- Ekstensi PHP PDO MySQL

## Instalasi Lokal

```bash
git clone https://github.com/USERNAME/craft-personal-diary-finance-tracker.git
cd craft-personal-diary-finance-tracker
```

1. Letakkan folder di `htdocs` XAMPP.
2. Aktifkan Apache dan MySQL.
3. Impor [`database.sql`](database.sql) melalui phpMyAdmin atau terminal:

```sql
mysql -u root -p < database.sql
```

4. Salin template koneksi:

```bash
copy koneksi.example.php api\koneksi.php
```

5. Sesuaikan kredensial database di `api/koneksi.php`.
6. Jalankan:

```text
http://localhost/stitch_personal_diary_finance_tracker/
```

## Struktur Utama

```text
api/                 Endpoint PHP & koneksi database
aset/                CSS, JavaScript, logo, dan icon PWA
docs/screenshots/    Dokumentasi visual proyek
template/desktop/    Template responsive aplikasi
komponen/            Sidebar, mobile drawer, header, dan autentikasi
database.sql         Skema database lengkap
koneksi.example.php  Template kredensial aman
manifest.json        Konfigurasi PWA
sw.js               Service Worker
```

## Catatan Keamanan

`api/koneksi.php` sengaja dikecualikan melalui `.gitignore`. Jangan pernah commit password database atau kredensial hosting ke repository publik.

## Hak Cipta

Craft v1.0 — Designed & Built by **Sipa Nurul Sa'ban**.

Copyright (c) 2026 Sipa Nurul Sa'ban. All Rights Reserved.
Penyalinan, modifikasi, redistribusi, penjualan, atau penggunaan komersial kode maupun aset desain tanpa izin tertulis pembuat dilarang.
