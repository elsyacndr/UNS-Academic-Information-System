# PTIK UNS Academic Information System

Sistem Informasi Akademik modern untuk Program Studi S1 Pendidikan Teknik Informatika dan Komputer (PTIK) FKIP Universitas Sebelas Maret (UNS).

---

## 📋 Informasi Project

| Item | Detail |
|------|--------|
| **Nama** | PTIK UNS Academic Information System |
| **Versi** | 1.0.0 |
| **Tech Stack** | PHP Native, MySQL, Bootstrap 5, Bootstrap Icons |
| **Target** | Sertifikasi BNSP Junior Web Programmer |

---

## 🚀 Cara Instalasi

### Prasyarat
- XAMPP (PHP 7.4+ dan MySQL)
- Browser modern

### Langkah Instalasi

1. **Pastikan XAMPP sudah terinstall** dan Apache + MySQL sudah berjalan

2. **Project sudah ada di folder:**
   ```
   E:\XAMPP\htdocs\UNS Academic Information System\
   ```

3. **Import database:**
   - Buka browser, akses `http://localhost/phpmyadmin`
   - Klik **Import**
   - Pilih file: `database/ptik_uns_academic.sql`
   - Klik **Go**

4. **Akses aplikasi:**
   ```
   http://localhost/UNS Academic Information System/
   ```

---

## 🔑 Akun Login

### Admin
| Field | Value |
|-------|-------|
| Email | admin@ptik.uns.ac.id |
| Password | password |

### Mahasiswa (semua password sama)
| NIM | Email | Password |
|-----|-------|----------|
| K3520001 | andi.prasetyo@student.uns.ac.id | password |
| K3520002 | budi.santoso@student.uns.ac.id | password |
| K3520003 | citra.dewi@student.uns.ac.id | password |
| K3521001 | eko.wahyudi@student.uns.ac.id | password |
| ... | ... | password |

---

## 📁 Struktur Folder

```
UNS Academic Information System/
├── index.php                  # Entry point (redirect)
├── README.md                  # Dokumentasi ini
│
├── config/
│   ├── config.php             # Konfigurasi global & helper functions
│   └── database.php           # Koneksi PDO ke MySQL
│
├── auth/
│   ├── login.php              # Halaman login
│   └── logout.php             # Proses logout
│
├── admin/
│   ├── dashboard.php          # Dashboard admin
│   ├── mahasiswa.php          # CRUD Mahasiswa
│   ├── dosen.php              # CRUD Dosen
│   ├── matakuliah.php         # CRUD Mata Kuliah
│   ├── jadwal.php             # CRUD Jadwal Kuliah
│   └── nilai.php              # CRUD Nilai Mahasiswa
│
├── mahasiswa/
│   ├── dashboard.php          # Dashboard mahasiswa
│   ├── profil.php             # Profil & edit profil
│   ├── jadwal.php             # Lihat jadwal kuliah
│   └── nilai.php              # Lihat nilai & IPK
│
├── includes/
│   ├── header.php             # HTML head (meta, CSS links)
│   ├── footer.php             # HTML footer (JS links)
│   ├── navbar.php             # Top navigation bar
│   ├── sidebar_admin.php      # Sidebar admin
│   ├── sidebar_mahasiswa.php  # Sidebar mahasiswa
│   └── alert.php             # Flash message component
│
├── assets/
│   ├── css/
│   │   └── style.css          # Custom CSS
│   ├── js/
│   │   └── main.js            # Custom JavaScript
│   └── images/
│       ├── default.png        # Foto default
│       └── photos/            # Folder upload foto
│
└── database/
    └── ptik_uns_academic.sql  # File SQL (schema + seed data)
```

---

## ✨ Fitur

### Admin
- ✅ Dashboard dengan statistik real-time
- ✅ CRUD Mahasiswa (dengan upload foto)
- ✅ CRUD Dosen
- ✅ CRUD Mata Kuliah
- ✅ CRUD Jadwal Kuliah (filter per hari)
- ✅ CRUD Nilai Mahasiswa (kalkulasi otomatis)
- ✅ Search & Pagination di semua tabel
- ✅ Flash message (success/error)

### Mahasiswa
- ✅ Dashboard dengan info akademik
- ✅ Lihat profil lengkap
- ✅ Edit profil (email, alamat, foto)
- ✅ Ganti password
- ✅ Lihat jadwal kuliah (per hari)
- ✅ Lihat nilai & IPK (per semester)

---

## 🔒 Keamanan

- Password di-hash menggunakan **bcrypt** (`password_hash`)
- Semua input disanitasi dengan `htmlspecialchars` + `strip_tags`
- Query database menggunakan **PDO Prepared Statement** (anti SQL Injection)
- Session-based authentication dengan role checking
- Middleware untuk proteksi halaman admin & mahasiswa

---

## 📊 Database

### Tabel
| Tabel | Deskripsi |
|-------|-----------|
| `users` | Akun login (admin & mahasiswa) |
| `students` | Data lengkap mahasiswa |
| `lecturers` | Data dosen |
| `courses` | Mata kuliah |
| `schedules` | Jadwal kuliah |
| `grades` | Nilai mahasiswa |

### Formula Nilai Akhir
```
Nilai Akhir = (Tugas × 30%) + (UTS × 30%) + (UAS × 40%)
```

### Konversi Grade
| Grade | Rentang Nilai | Nilai Mutu |
|-------|--------------|------------|
| A | ≥ 85 | 4.0 |
| A- | ≥ 80 | 3.7 |
| B+ | ≥ 75 | 3.3 |
| B | ≥ 70 | 3.0 |
| B- | ≥ 65 | 2.7 |
| C+ | ≥ 60 | 2.3 |
| C | ≥ 55 | 2.0 |
| D | ≥ 50 | 1.0 |
| E | < 50 | 0.0 |

---

## 🎨 UI/UX

- **Warna utama:** Biru UNS (#003d82, #0066cc)
- **Font:** Inter (Google Fonts)
- **Framework CSS:** Bootstrap 5.3
- **Icons:** Bootstrap Icons 1.11
- **Layout:** Sidebar + Top Navbar
- **Responsive:** Mobile-friendly

---

## 📝 Catatan untuk Assessor BNSP

Project ini mendemonstrasikan:
1. **PHP Native** — tanpa framework berat
2. **PDO + Prepared Statement** — keamanan database
3. **Session Management** — autentikasi & otorisasi
4. **CRUD Operations** — Create, Read, Update, Delete
5. **File Upload** — upload dan validasi foto
6. **Pagination** — navigasi data besar
7. **Search/Filter** — pencarian data
8. **Reusable Components** — header, footer, sidebar terpisah
9. **Clean Code** — komentar di setiap fungsi penting
10. **Responsive Design** — Bootstrap 5

---

*© 2024 PTIK FKIP UNS — Sistem Akademik v1.0.0*
