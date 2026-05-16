PANDUAN ASESMEN BNSP JUNIOR WEB PROGRAMMER
Project: PTIK UNS Academic Information System
BAGIAN 1 — PENJELASAN PROJECT
1.1 Gambaran Umum Project
Project ini adalah Sistem Informasi Akademik untuk Program Studi PTIK FKIP UNS. Sistem ini memiliki dua jenis pengguna: Admin dan Mahasiswa. Admin bisa mengelola data mahasiswa, dosen, mata kuliah, jadwal, dan nilai. Mahasiswa bisa melihat jadwal dan nilai mereka.

1.2 Struktur Folder
UNS Academic Information System/
├── index.php              → Pintu masuk utama, redirect ke login
├── config/
│   ├── config.php         → Pengaturan global, fungsi helper, session
│   └── database.php       → Koneksi ke database MySQL
├── auth/
│   ├── login.php          → Halaman login
│   └── logout.php         → Proses keluar/logout
├── admin/
│   ├── dashboard.php      → Halaman utama admin
│   ├── mahasiswa.php      → Kelola data mahasiswa
│   ├── dosen.php          → Kelola data dosen
│   ├── matakuliah.php     → Kelola mata kuliah
│   ├── jadwal.php         → Kelola jadwal kuliah
│   └── nilai.php          → Kelola nilai mahasiswa
├── mahasiswa/
│   ├── dashboard.php      → Halaman utama mahasiswa
│   ├── profil.php         → Lihat dan edit profil
│   ├── jadwal.php         → Lihat jadwal kuliah
│   └── nilai.php          → Lihat nilai dan IPK
├── includes/
│   ├── header.php         → Bagian atas HTML (meta, CSS)
│   ├── footer.php         → Bagian bawah HTML (JS)
│   ├── navbar.php         → Navigasi atas
│   ├── sidebar_admin.php  → Menu samping admin
│   ├── sidebar_mahasiswa.php → Menu samping mahasiswa
│   └── alert.php          → Komponen pesan notifikasi
├── assets/
│   ├── css/style.css      → Tampilan custom
│   ├── js/main.js         → JavaScript custom
│   └── images/photos/     → Folder upload foto
└── database/
    └── ptik_uns_academic.sql → File database
Cara menjelaskan ke assessor:

"Saya memisahkan file berdasarkan fungsinya. Config untuk pengaturan, auth untuk login/logout, admin untuk fitur admin, mahasiswa untuk fitur mahasiswa, dan includes untuk komponen yang dipakai berulang."

1.3 Alur Project dari Awal sampai Akhir
User buka website
       ↓
index.php → cek session
       ↓
Belum login → login.php
       ↓
Input email + password → diverifikasi ke database
       ↓
Login berhasil → simpan data ke SESSION
       ↓
Role admin → admin/dashboard.php
Role mahasiswa → mahasiswa/dashboard.php
       ↓
Gunakan fitur (CRUD, lihat jadwal, lihat nilai)
       ↓
Logout → hapus session → kembali ke login
BAGIAN 2 — PENJELASAN TEKNIS
2.1 Koneksi Database
File: 
database.php

function getDB() {
    $dsn = "mysql:host=localhost;dbname=ptik_uns_academic;charset=utf8mb4";
    $pdo = new PDO($dsn, 'root', '');
    return $pdo;
}
Penjelasan sederhana:

"Saya menggunakan PDO untuk koneksi database. PDO itu singkatan dari PHP Data Objects. Kelebihannya dibanding mysqli biasa adalah lebih aman karena mendukung prepared statement, dan bisa dipakai untuk berbagai jenis database."

Kenapa PDO bukan mysqli?

"PDO lebih modern, mendukung prepared statement secara native, dan kodenya lebih bersih dan konsisten."

2.2 Alur Login dan Session
Alur lengkap:

1. User isi form email + password
2. Form dikirim ke login.php via POST
3. PHP ambil data user dari database berdasarkan email
4. Verifikasi password dengan password_verify()
5. Jika cocok → simpan ke $_SESSION
6. Redirect ke dashboard sesuai role
Kode session saat login:

$_SESSION['user_id'] = $user['id'];
$_SESSION['role']    = $user['role'];   // 'admin' atau 'mahasiswa'
$_SESSION['name']    = $user['name'];
$_SESSION['nim']     = $user['nim'];
Middleware (penjaga halaman):

// Di setiap halaman admin:
requireAdmin();

// Fungsinya:
function requireAdmin() {
    if (!isset($_SESSION['user_id'])) {
        redirect('/auth/login.php'); // belum login → ke login
    }
    if ($_SESSION['role'] !== 'admin') {
        redirect('/mahasiswa/dashboard.php'); // bukan admin → tolak
    }
}
Penjelasan sederhana:

"Session itu seperti kartu tanda pengenal sementara. Saat login berhasil, server menyimpan informasi user di session. Setiap halaman yang dibuka, sistem cek dulu apakah session ada dan rolenya sesuai. Kalau tidak, langsung diarahkan ke halaman yang benar."

2.3 CRUD (Create, Read, Update, Delete)
Contoh CRUD Mahasiswa:

CREATE (Tambah):

$stmt = $db->prepare("INSERT INTO students (nim, name, email, angkatan, kelas) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$nim, $name, $email, $angkatan, $kelas]);
READ (Baca/Tampilkan):

$stmt = $db->prepare("SELECT * FROM students WHERE name LIKE ? LIMIT ? OFFSET ?");
$stmt->execute(["%$search%", $limit, $offset]);
$students = $stmt->fetchAll();
UPDATE (Edit):

$stmt = $db->prepare("UPDATE students SET name=?, email=? WHERE id=?");
$stmt->execute([$name, $email, $id]);
DELETE (Hapus):

$stmt = $db->prepare("DELETE FROM students WHERE id=?");
$stmt->execute([$id]);
Penjelasan sederhana:

"CRUD adalah empat operasi dasar dalam pengelolaan data. Create untuk tambah data baru, Read untuk menampilkan data, Update untuk mengubah data yang sudah ada, dan Delete untuk menghapus data. Semua operasi ini saya lakukan menggunakan prepared statement agar aman dari SQL Injection."

2.4 Relasi Database
Tabel dan relasinya:

users ──────────────── (login admin & mahasiswa)

students ──┐
           ├── grades (student_id → students.id)
courses ───┘
           └── schedules (course_id → courses.id)

lecturers ─── schedules (lecturer_id → lecturers.id)
Penjelasan sederhana:

"Database saya punya 6 tabel. Tabel grades menyimpan nilai mahasiswa, dan dia terhubung ke tabel students dan courses menggunakan foreign key. Tabel schedules menyimpan jadwal kuliah, terhubung ke courses dan lecturers. Relasi ini disebut one-to-many, satu mahasiswa bisa punya banyak nilai, satu mata kuliah bisa punya banyak jadwal."

Contoh query JOIN:

SELECT g.*, s.name AS student_name, c.name AS course_name
FROM grades g
JOIN students s ON g.student_id = s.id
JOIN courses c  ON g.course_id  = c.id
2.5 Keamanan Project
Ancaman	Solusi yang Dipakai
SQL Injection	PDO Prepared Statement
XSS (Cross-Site Scripting)	htmlspecialchars() di semua output
Akses tidak sah	Session middleware (requireAdmin())
Password bocor	password_hash() bcrypt
Upload file berbahaya	Validasi tipe dan ukuran file
Penjelasan sederhana:

"Ada beberapa lapisan keamanan. Pertama, password tidak disimpan langsung tapi di-hash dulu pakai bcrypt. Kedua, semua query database pakai prepared statement supaya tidak bisa diinjeksi SQL. Ketiga, semua input dari user disanitasi pakai htmlspecialchars supaya tidak bisa diinjeksi script berbahaya. Keempat, setiap halaman dilindungi middleware yang cek session."

2.6 Bootstrap dan Library
Yang digunakan:

Bootstrap 5.3 → framework CSS untuk tampilan responsif
Bootstrap Icons 1.11 → ikon-ikon di tampilan
Google Fonts (Inter) → font yang dipakai
Bootstrap JS Bundle → untuk modal, dropdown, tooltip
Cara pakai (via CDN):

<!-- CSS Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<!-- JS Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
Penjelasan sederhana:

"Saya menggunakan Bootstrap 5 sebagai library CSS. Bootstrap itu seperti kumpulan komponen siap pakai, jadi saya tidak perlu membuat tombol, tabel, modal dari nol. Saya pakai via CDN artinya file Bootstrap diambil dari internet, tidak perlu download dan simpan di project."

Komponen Bootstrap yang dipakai:

modal → form tambah/edit data
table → tampilkan data
badge → label grade, hari, semester
alert → pesan sukses/error
pagination → navigasi halaman data
dropdown → menu user di navbar
card → kotak statistik dashboard
2.7 Struktur Data
Array dari database:

// fetchAll() menghasilkan array of arrays
$students = [
    ['id' => 1, 'nim' => 'K3520001', 'name' => 'Andi', ...],
    ['id' => 2, 'nim' => 'K3520002', 'name' => 'Budi', ...],
];

// Akses datanya:
foreach ($students as $s) {
    echo $s['name']; // Andi, Budi, dst
}
Session (array global):

$_SESSION['user_id'] = 1;
$_SESSION['role']    = 'admin';
$_SESSION['name']    = 'Administrator';
POST data dari form:

$_POST['email']    = 'admin@ptik.uns.ac.id';
$_POST['password'] = 'password';
2.8 Debugging
Error yang sering muncul dan solusinya:

Error	Penyebab	Solusi
Connection refused	MySQL belum jalan	Start MySQL di XAMPP
Unknown database	Database belum diimport	Import SQL di phpMyAdmin
Undefined index	Key array tidak ada	Pakai $_POST['key'] ?? ''
Headers already sent	Ada output sebelum header()	Hapus spasi/echo sebelum redirect
Access denied	Password MySQL salah	Cek config/database.php
Upload failed	Folder tidak ada/permission	Buat folder photos, beri izin write
Call to undefined function	Lupa include config	Tambah require_once '../config/config.php'
Cara debug sederhana:

// Tampilkan error detail (hanya untuk development)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Cek isi variabel
var_dump($variable);
print_r($array);
2.9 Best Practice yang Dipakai
Prepared Statement → semua query pakai prepare() + execute()
Reusable Components → header, footer, sidebar dipisah di folder includes
Sanitasi Input → fungsi clean() di semua input user
Flash Message → pesan sukses/error via session, tampil sekali lalu hilang
Pagination → data besar dibagi per halaman (10 data/halaman)
Komentar Kode → setiap fungsi dan blok penting diberi komentar
Validasi Form → cek input kosong sebelum simpan ke database
Redirect setelah POST → setelah simpan data, langsung redirect (PRG pattern)
BAGIAN 3 — SIMULASI TANYA JAWAB ASSESSOR
SESI 1: Pengenalan Project
Q: Coba jelaskan project Anda secara singkat.

"Project saya adalah Sistem Informasi Akademik untuk Program Studi PTIK UNS. Sistem ini dibuat menggunakan PHP Native, MySQL, dan Bootstrap 5. Ada dua role pengguna: admin yang bisa mengelola semua data, dan mahasiswa yang bisa melihat jadwal dan nilai mereka."

Q: Kenapa memilih PHP Native, bukan Laravel atau framework lain?

"Karena PHP Native lebih mudah dipahami dan dipelajari untuk pemula. Saya bisa melihat langsung bagaimana alur kode berjalan tanpa abstraksi framework. Selain itu, untuk project skala ini PHP Native sudah cukup dan lebih ringan."

Q: Berapa tabel yang ada di database Anda?

"Ada 6 tabel: users untuk login, students untuk data mahasiswa, lecturers untuk data dosen, courses untuk mata kuliah, schedules untuk jadwal kuliah, dan grades untuk nilai mahasiswa."

SESI 2: Koneksi Database
Q: Bagaimana cara Anda koneksi ke database?

"Saya menggunakan PDO. Di file config/database.php saya buat fungsi getDB() yang mengembalikan objek PDO. Fungsi ini menggunakan static variable supaya koneksi hanya dibuat satu kali meskipun dipanggil berkali-kali."

Q: Apa bedanya PDO dengan mysqli?

"PDO lebih fleksibel karena bisa dipakai untuk berbagai jenis database, tidak hanya MySQL. PDO juga mendukung prepared statement yang lebih aman. Sintaksnya juga lebih konsisten dan modern."

Q: Apa itu prepared statement dan kenapa penting?

"Prepared statement adalah cara mengirim query ke database di mana nilai variabelnya dipisah dari query-nya. Ini penting untuk mencegah SQL Injection. Contohnya, kalau saya tulis WHERE id = ? lalu execute dengan nilai id-nya, database tidak akan salah mengartikan nilai itu sebagai bagian dari query."

SESI 3: Login dan Session
Q: Jelaskan alur login di project Anda.

"Pertama user isi email dan password di form. Form dikirim ke server via POST. Server ambil data user dari database berdasarkan email. Lalu password yang diinput dicek dengan fungsi password_verify() terhadap hash yang tersimpan di database. Kalau cocok, data user disimpan ke session dan user diarahkan ke dashboard sesuai rolenya."

Q: Apa itu session?

"Session adalah cara menyimpan data user di server sementara selama user masih aktif menggunakan website. Seperti kartu tanda pengenal sementara. Saat login berhasil, saya simpan id, nama, role, dan nim user ke session. Setiap halaman yang dibuka akan cek session ini untuk tahu siapa yang sedang login."

Q: Bagaimana cara Anda melindungi halaman admin agar tidak bisa diakses mahasiswa?

"Saya buat fungsi requireAdmin() di config.php. Fungsi ini dipanggil di baris pertama setiap halaman admin. Fungsi ini cek apakah session ada dan apakah rolenya admin. Kalau tidak, langsung redirect ke halaman yang sesuai."

Q: Bagaimana password disimpan di database?

"Password tidak disimpan dalam bentuk teks biasa. Saya menggunakan fungsi password_hash() dengan algoritma bcrypt. Jadi yang tersimpan di database adalah hash-nya, bukan passwordnya langsung. Saat login, saya pakai password_verify() untuk membandingkan password yang diinput dengan hash yang tersimpan."

SESI 4: CRUD
Q: Jelaskan proses tambah data mahasiswa.

"Pertama admin klik tombol Tambah Mahasiswa, muncul modal form. Admin isi NIM, nama, email, angkatan, kelas, dan foto. Saat form disubmit, data dikirim via POST. PHP validasi dulu apakah field wajib sudah diisi dan NIM belum terdaftar. Kalau valid, data disimpan ke tabel students menggunakan prepared statement. Lalu redirect kembali ke halaman mahasiswa dengan pesan sukses."

Q: Bagaimana cara Anda menampilkan data dengan search dan pagination?

"Untuk search, saya tambahkan kondisi WHERE name LIKE '%keyword%' di query. Untuk pagination, saya hitung total data dulu, lalu bagi dengan jumlah data per halaman untuk dapat total halaman. Query data aslinya saya tambahkan LIMIT dan OFFSET. LIMIT untuk jumlah data per halaman, OFFSET untuk mulai dari data ke berapa."

Q: Bagaimana proses hapus data?

"Tombol hapus ada di setiap baris tabel. Saat diklik, muncul konfirmasi JavaScript dulu. Kalau user konfirmasi, form POST dikirim dengan action delete dan id data yang mau dihapus. PHP terima id itu, jalankan query DELETE WHERE id = ?, lalu redirect dengan pesan sukses."

SESI 5: Relasi Database
Q: Jelaskan relasi antar tabel di database Anda.

"Ada beberapa relasi. Tabel grades punya foreign key student_id yang merujuk ke tabel students, dan course_id yang merujuk ke tabel courses. Artinya satu mahasiswa bisa punya banyak nilai, dan satu mata kuliah bisa punya banyak nilai dari mahasiswa berbeda. Tabel schedules punya foreign key course_id ke courses dan lecturer_id ke lecturers. Relasi ini disebut one-to-many."

Q: Apa itu foreign key?

"Foreign key adalah kolom di satu tabel yang nilainya merujuk ke primary key di tabel lain. Fungsinya untuk menjaga konsistensi data. Misalnya, kalau mahasiswa dihapus, semua nilai mahasiswa itu otomatis ikut terhapus karena ada ON DELETE CASCADE."

Q: Bagaimana cara Anda mengambil data dari dua tabel sekaligus?

"Saya menggunakan JOIN. Misalnya untuk tampilkan nilai beserta nama mahasiswa dan nama mata kuliah, saya JOIN tabel grades dengan students dan courses. Contohnya: SELECT g.*, s.name, c.name FROM grades g JOIN students s ON g.student_id = s.id JOIN courses c ON g.course_id = c.id."

SESI 6: Bootstrap dan UI
Q: Kenapa menggunakan Bootstrap?

"Bootstrap memudahkan pembuatan tampilan yang rapi dan responsif tanpa harus menulis CSS dari nol. Bootstrap sudah menyediakan komponen siap pakai seperti tombol, tabel, modal, form, dan navigasi. Saya pakai via CDN supaya tidak perlu download file Bootstrap ke project."

Q: Apa itu CDN?

"CDN singkatan dari Content Delivery Network. Artinya file Bootstrap diambil dari server pihak ketiga di internet, bukan dari server kita sendiri. Keuntungannya file lebih cepat dimuat karena CDN punya server di banyak lokasi, dan kita tidak perlu menyimpan file Bootstrap di project kita."

Q: Komponen Bootstrap apa saja yang Anda gunakan?

"Saya menggunakan modal untuk form tambah dan edit data, table untuk menampilkan data, badge untuk label seperti grade dan hari, alert untuk pesan notifikasi, pagination untuk navigasi halaman, card untuk kotak statistik di dashboard, dan dropdown untuk menu user di navbar."

SESI 7: Struktur Data
Q: Struktur data apa yang Anda gunakan di PHP?

"Saya menggunakan array. Data dari database dikembalikan sebagai array asosiatif oleh PDO dengan fetchAll(). Saya juga menggunakan array untuk session, POST data dari form, dan GET data dari URL. Untuk pagination saya buat array yang berisi total data, halaman saat ini, total halaman, dan offset."

Q: Apa bedanya array biasa dan array asosiatif?

"Array biasa menggunakan index angka, contoh $data[0], $data[1]. Array asosiatif menggunakan key string, contoh $data['name'], $data['email']. Data dari database dikembalikan sebagai array asosiatif sehingga lebih mudah dibaca karena kita tahu nama kolomnya."

SESI 8: Debugging
Q: Error apa yang pernah Anda temui dan bagaimana mengatasinya?

"Pernah ada error 'Headers already sent'. Itu terjadi karena ada output HTML atau spasi sebelum fungsi redirect yang menggunakan header(). Solusinya saya pastikan tidak ada echo atau spasi sebelum memanggil header(). Pernah juga error 'Undefined index' karena mengakses key array yang tidak ada. Solusinya saya pakai operator null coalescing, contoh $_POST['key'] ?? '' supaya kalau key tidak ada, nilainya jadi string kosong bukan error."

Q: Bagaimana cara Anda debug kalau ada error?

"Pertama saya aktifkan display_errors di PHP supaya error tampil di browser. Lalu saya pakai var_dump() atau print_r() untuk cek isi variabel. Saya juga cek error log di XAMPP. Kalau error di query database, saya coba query-nya langsung di phpMyAdmin dulu."

SESI 9: Best Practice
Q: Best practice apa yang Anda terapkan di project ini?

"Ada beberapa. Pertama, semua query pakai prepared statement untuk keamanan. Kedua, komponen yang dipakai berulang seperti header, footer, sidebar saya pisah ke folder includes supaya tidak duplikasi kode. Ketiga, semua input dari user saya sanitasi dengan htmlspecialchars. Keempat, saya pakai flash message untuk notifikasi yang tampil sekali lalu hilang. Kelima, saya beri komentar di setiap fungsi penting supaya kode mudah dipahami orang lain."

Q: Apa itu DRY principle?

"DRY singkatan dari Don't Repeat Yourself. Artinya jangan tulis kode yang sama di banyak tempat. Di project saya, saya terapkan dengan memisahkan header, footer, sidebar ke file terpisah di folder includes. Jadi kalau mau ubah tampilan navbar, cukup ubah satu file saja, tidak perlu ubah di semua halaman."

BAGIAN 4 — UNIT KOMPETENSI BNSP
4.1 Menggunakan Struktur Data
Bukti di project:

Array asosiatif dari PDO fetchAll()
Array session untuk menyimpan data login
Array pagination untuk kalkulasi halaman
Array POST/GET untuk data form dan URL
Cara jelaskan:

"Saya menggunakan array asosiatif sebagai struktur data utama. Data dari database dikembalikan PDO sebagai array asosiatif. Saya juga menggunakan array untuk mengelola session, data form, dan parameter pagination."

4.2 Mengimplementasikan User Interface
Bukti di project:

Tampilan responsif dengan Bootstrap 5
Sidebar navigasi yang konsisten
Modal untuk form CRUD
Tabel dengan search dan pagination
Dashboard dengan stat cards
Flash message untuk feedback user
Highlight hari ini di jadwal
Cara jelaskan:

"UI saya buat menggunakan Bootstrap 5 dengan tema biru UNS. Saya pisahkan komponen UI yang berulang ke file includes. Setiap halaman punya struktur yang konsisten: sidebar, navbar, konten, dan footer."

4.3 Melakukan Instalasi Software Tools
Yang diinstall:

XAMPP (Apache + MySQL + PHP)
Browser untuk testing
Text editor (VS Code / Notepad++)
Cara jelaskan:

"Untuk menjalankan project ini dibutuhkan XAMPP yang sudah terinstall. XAMPP menyediakan Apache sebagai web server, MySQL sebagai database server, dan PHP sebagai bahasa pemrograman. Setelah XAMPP jalan, database diimport via phpMyAdmin, lalu project bisa diakses di browser."

4.4 Menulis Kode dengan Prinsip Guidelines dan Best Practices
Bukti di project:

Komentar di setiap fungsi dan blok penting
Penamaan variabel yang deskriptif ($totalMahasiswa, bukan $tm)
Fungsi helper yang reusable (clean(), redirect(), setFlash())
Indentasi dan formatting kode yang konsisten
Validasi input sebelum proses
4.5 Mengimplementasikan Pemrograman Terstruktur
Bukti di project:

Fungsi-fungsi helper di config.php
Pemisahan logika (config, auth, admin, mahasiswa)
Alur if-else yang jelas untuk validasi
Loop foreach untuk menampilkan data
Penggunaan include/require untuk modularitas
4.6 Menggunakan Library atau Komponen Pre-existing
Bukti di project:

Bootstrap 5 via CDN
Bootstrap Icons via CDN
Google Fonts via CDN
PDO (built-in PHP library)
Cara jelaskan:

"Saya menggunakan Bootstrap 5 sebagai library CSS dan komponen UI. Bootstrap Icons untuk ikon. Semua library ini saya pakai via CDN. Untuk koneksi database saya pakai PDO yang sudah built-in di PHP."

4.7 Membuat Dokumen Kode Program
Bukti di project:

Komentar di setiap file menjelaskan fungsi file
Komentar di setiap fungsi menjelaskan parameter dan return value
README.md berisi dokumentasi lengkap project
Komentar inline di bagian kode yang kompleks
4.8 Melakukan Debugging
Bukti di project:

Penanganan error koneksi database dengan pesan yang informatif
Validasi input dengan pesan error yang jelas
Try-catch di koneksi PDO
Flash message untuk feedback error ke user
BAGIAN 5 — KEMUNGKINAN REVISI DAN ERROR SAAT DEMO
5.1 Kemungkinan Assessor Minta Revisi
Permintaan	Cara Cepat Lakukan
Tambah validasi email	Tambah filter_var($email, FILTER_VALIDATE_EMAIL)
Tambah field di tabel	ALTER TABLE di phpMyAdmin + update form PHP
Ubah warna tema	Edit variabel --primary di style.css
Tambah fitur cetak	Tambah tombol print + window.print()
Tambah konfirmasi hapus	Sudah ada di main.js dengan class btn-delete
Tambah loading state	Tambah disabled di tombol submit saat form disubmit
5.2 Error yang Sering Muncul Saat Demo
1. Database tidak terkoneksi

Solusi: Pastikan MySQL di XAMPP sudah Start (hijau)
2. Halaman putih / blank

Solusi: Aktifkan display_errors, cek error log XAMPP
3. Foto tidak muncul

Solusi: Pastikan folder assets/images/photos/ ada dan bisa ditulis
4. Redirect loop

Solusi: Cek session_start() tidak dipanggil dua kali
5. Modal tidak muncul

Solusi: Pastikan Bootstrap JS sudah di-load di footer
6. Data tidak tersimpan

Solusi: Cek nama field di form harus sama dengan yang di PHP
5.3 Cara Menjawab Jika Lupa Syntax
Jangan panik. Gunakan kalimat ini:

"Maaf, saya lupa syntax pastinya, tapi konsepnya adalah... [jelaskan konsepnya]. Untuk syntax detailnya saya biasa cek di dokumentasi PHP atau referensi."

Contoh:

Lupa syntax PDO → "Saya pakai PDO prepare dan execute, intinya query dan datanya dipisah untuk keamanan"
Lupa nama fungsi → "Ada fungsi bawaan PHP untuk hash password, kalau tidak salah password_hash dengan parameter bcrypt"
Lupa cara JOIN → "Saya gabungkan dua tabel menggunakan JOIN dengan kondisi ON yang menghubungkan foreign key ke primary key"


BAGIAN 6 — TIPS PRESENTASI
6.1 Urutan Presentasi yang Disarankan
1. Perkenalkan project (30 detik)
   "Project saya adalah sistem akademik untuk PTIK UNS..."

2. Tunjukkan login (1 menit)
   "Ada dua role: admin dan mahasiswa..."

3. Demo fitur admin (3 menit)
   Dashboard → CRUD Mahasiswa → Nilai

4. Demo fi
