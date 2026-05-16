-- ============================================================
-- Database: ptik_uns_academic
-- PTIK UNS Academic Information System
-- ============================================================

CREATE DATABASE IF NOT EXISTS `ptik_uns_academic`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ptik_uns_academic`;

-- ============================================================
-- Tabel: users (untuk login admin & mahasiswa)
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id`       INT AUTO_INCREMENT PRIMARY KEY,
  `role`     ENUM('admin','mahasiswa') NOT NULL DEFAULT 'mahasiswa',
  `nim`      VARCHAR(20)  DEFAULT NULL,
  `name`     VARCHAR(100) NOT NULL,
  `email`    VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `photo`    VARCHAR(255) DEFAULT 'default.png',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Tabel: students (data lengkap mahasiswa)
-- ============================================================
CREATE TABLE IF NOT EXISTS `students` (
  `id`       INT AUTO_INCREMENT PRIMARY KEY,
  `nim`      VARCHAR(20)  NOT NULL UNIQUE,
  `name`     VARCHAR(100) NOT NULL,
  `email`    VARCHAR(100) DEFAULT NULL,
  `angkatan` YEAR         NOT NULL,
  `kelas`    VARCHAR(10)  NOT NULL,
  `alamat`   TEXT         DEFAULT NULL,
  `photo`    VARCHAR(255) DEFAULT 'default.png',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Tabel: lecturers (data dosen)
-- ============================================================
CREATE TABLE IF NOT EXISTS `lecturers` (
  `id`        INT AUTO_INCREMENT PRIMARY KEY,
  `nidn`      VARCHAR(20)  NOT NULL UNIQUE,
  `name`      VARCHAR(100) NOT NULL,
  `email`     VARCHAR(100) DEFAULT NULL,
  `phone`     VARCHAR(20)  DEFAULT NULL,
  `expertise` VARCHAR(200) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Tabel: courses (mata kuliah)
-- ============================================================
CREATE TABLE IF NOT EXISTS `courses` (
  `id`       INT AUTO_INCREMENT PRIMARY KEY,
  `code`     VARCHAR(20)  NOT NULL UNIQUE,
  `name`     VARCHAR(150) NOT NULL,
  `sks`      TINYINT      NOT NULL DEFAULT 2,
  `semester` TINYINT      NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Tabel: schedules (jadwal kuliah)
-- ============================================================
CREATE TABLE IF NOT EXISTS `schedules` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `course_id`   INT NOT NULL,
  `lecturer_id` INT NOT NULL,
  `day`         ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  `time`        VARCHAR(20) NOT NULL,
  `room`        VARCHAR(50) NOT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`course_id`)   REFERENCES `courses`(`id`)   ON DELETE CASCADE,
  FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- Tabel: grades (nilai mahasiswa)
-- ============================================================
CREATE TABLE IF NOT EXISTS `grades` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `student_id`  INT NOT NULL,
  `course_id`   INT NOT NULL,
  `tugas`       DECIMAL(5,2) DEFAULT 0,
  `uts`         DECIMAL(5,2) DEFAULT 0,
  `uas`         DECIMAL(5,2) DEFAULT 0,
  `final_score` DECIMAL(5,2) DEFAULT 0,
  `grade`       VARCHAR(5)   DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_grade` (`student_id`, `course_id`),
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`course_id`)  REFERENCES `courses`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA: Admin
-- ============================================================
INSERT INTO `users` (`role`, `nim`, `name`, `email`, `password`, `photo`) VALUES
('admin', NULL, 'Administrator PTIK', 'admin@ptik.uns.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'default.png');
-- password: password (bcrypt)

-- ============================================================
-- SEED DATA: Dosen (5 data)
-- ============================================================
INSERT INTO `lecturers` (`nidn`, `name`, `email`, `phone`, `expertise`) VALUES
('0001018001', 'Dr. Agus Efendi, M.Pd',        'agus.efendi@staff.uns.ac.id',    '081234567890', 'Pendidikan Teknologi Informasi'),
('0002028002', 'Dr. Cucuk Wawan Budiyanto, S.T., M.T.', 'cucuk.wawan@staff.uns.ac.id', '081234567891', 'Jaringan Komputer & Keamanan Sistem'),
('0003038003', 'Endar Suprih Wihidayat, S.T., M.Eng', 'endar.suprih@staff.uns.ac.id', '081234567892', 'Rekayasa Perangkat Lunak'),
('0004048004', 'Dwi Maryono, S.Si., M.Kom',    'dwi.maryono@staff.uns.ac.id',    '081234567893', 'Basis Data & Sistem Informasi'),
('0005058005', 'Rosihan Ari Yuana, S.Si., M.Kom','rosihan.ari@staff.uns.ac.id',  '081234567894', 'Pemrograman Web & Mobile');

-- ============================================================
-- SEED DATA: Mata Kuliah (10 data)
-- ============================================================
INSERT INTO `courses` (`code`, `name`, `sks`, `semester`) VALUES
('PTI101', 'Pengantar Teknologi Informasi',    2, 1),
('PTI102', 'Algoritma dan Pemrograman',        3, 1),
('PTI201', 'Struktur Data',                    3, 2),
('PTI202', 'Basis Data',                       3, 2),
('PTI301', 'Pemrograman Web',                  3, 3),
('PTI302', 'Jaringan Komputer',                3, 3),
('PTI401', 'Rekayasa Perangkat Lunak',         3, 4),
('PTI402', 'Keamanan Sistem Informasi',        3, 4),
('PTI501', 'Pemrograman Mobile',               3, 5),
('PTI502', 'Kecerdasan Buatan',                3, 5);

-- ============================================================
-- SEED DATA: Mahasiswa (10 data)
-- ============================================================
INSERT INTO `students` (`nim`, `name`, `email`, `angkatan`, `kelas`, `alamat`, `photo`) VALUES
('K3520001', 'Andi Prasetyo',       'andi.prasetyo@student.uns.ac.id',    2020, 'A', 'Jl. Ir. Sutami No. 36A, Surakarta', 'default.png'),
('K3520002', 'Budi Santoso',        'budi.santoso@student.uns.ac.id',     2020, 'A', 'Jl. Kolonel Sutarto No. 150, Surakarta', 'default.png'),
('K3520003', 'Citra Dewi',          'citra.dewi@student.uns.ac.id',       2020, 'B', 'Jl. Slamet Riyadi No. 275, Surakarta', 'default.png'),
('K3520004', 'Dian Permata',        'dian.permata@student.uns.ac.id',     2020, 'B', 'Jl. Ahmad Yani No. 88, Surakarta', 'default.png'),
('K3521001', 'Eko Wahyudi',         'eko.wahyudi@student.uns.ac.id',      2021, 'A', 'Jl. Veteran No. 57, Surakarta', 'default.png'),
('K3521002', 'Fitri Rahayu',        'fitri.rahayu@student.uns.ac.id',     2021, 'A', 'Jl. Monginsidi No. 12, Surakarta', 'default.png'),
('K3521003', 'Galih Nugroho',       'galih.nugroho@student.uns.ac.id',    2021, 'B', 'Jl. Urip Sumoharjo No. 44, Surakarta', 'default.png'),
('K3522001', 'Hana Safitri',        'hana.safitri@student.uns.ac.id',     2022, 'A', 'Jl. Brigjen Slamet Riyadi No. 10, Surakarta', 'default.png'),
('K3522002', 'Irfan Maulana',       'irfan.maulana@student.uns.ac.id',    2022, 'A', 'Jl. Diponegoro No. 65, Surakarta', 'default.png'),
('K3522003', 'Juwita Anggraini',    'juwita.anggraini@student.uns.ac.id', 2022, 'B', 'Jl. Gatot Subroto No. 33, Surakarta', 'default.png');

-- ============================================================
-- SEED DATA: Users untuk mahasiswa (agar bisa login)
-- ============================================================
INSERT INTO `users` (`role`, `nim`, `name`, `email`, `password`, `photo`) VALUES
('mahasiswa', 'K3520001', 'Andi Prasetyo',    'andi.prasetyo@student.uns.ac.id',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'default.png'),
('mahasiswa', 'K3520002', 'Budi Santoso',     'budi.santoso@student.uns.ac.id',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'default.png'),
('mahasiswa', 'K3520003', 'Citra Dewi',       'citra.dewi@student.uns.ac.id',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'default.png'),
('mahasiswa', 'K3520004', 'Dian Permata',     'dian.permata@student.uns.ac.id',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'default.png'),
('mahasiswa', 'K3521001', 'Eko Wahyudi',      'eko.wahyudi@student.uns.ac.id',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'default.png'),
('mahasiswa', 'K3521002', 'Fitri Rahayu',     'fitri.rahayu@student.uns.ac.id',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'default.png'),
('mahasiswa', 'K3521003', 'Galih Nugroho',    'galih.nugroho@student.uns.ac.id',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'default.png'),
('mahasiswa', 'K3522001', 'Hana Safitri',     'hana.safitri@student.uns.ac.id',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'default.png'),
('mahasiswa', 'K3522002', 'Irfan Maulana',    'irfan.maulana@student.uns.ac.id',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'default.png'),
('mahasiswa', 'K3522003', 'Juwita Anggraini', 'juwita.anggraini@student.uns.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'default.png');
-- semua password: password

-- ============================================================
-- SEED DATA: Jadwal Kuliah
-- ============================================================
INSERT INTO `schedules` (`course_id`, `lecturer_id`, `day`, `time`, `room`) VALUES
(1, 1, 'Senin',  '07:00 - 08:40', 'Lab Komputer 1'),
(2, 5, 'Senin',  '09:00 - 11:30', 'Lab Komputer 2'),
(3, 3, 'Selasa', '07:00 - 09:30', 'Lab Komputer 1'),
(4, 4, 'Selasa', '10:00 - 12:30', 'Lab Komputer 3'),
(5, 5, 'Rabu',   '07:00 - 09:30', 'Lab Komputer 2'),
(6, 2, 'Rabu',   '10:00 - 12:30', 'Lab Jaringan'),
(7, 3, 'Kamis',  '07:00 - 09:30', 'Lab Komputer 1'),
(8, 2, 'Kamis',  '10:00 - 12:30', 'Lab Jaringan'),
(9, 5, 'Jumat',  '07:00 - 09:30', 'Lab Mobile'),
(10, 1, 'Jumat', '10:00 - 12:30', 'Lab Komputer 3');

-- ============================================================
-- SEED DATA: Nilai Mahasiswa (beberapa contoh)
-- ============================================================
INSERT INTO `grades` (`student_id`, `course_id`, `tugas`, `uts`, `uas`, `final_score`, `grade`) VALUES
(1, 1, 85, 80, 88, 84.50, 'A'),
(1, 2, 78, 75, 80, 77.75, 'B+'),
(2, 1, 90, 85, 92, 89.25, 'A'),
(2, 2, 70, 68, 72, 70.25, 'B'),
(3, 1, 88, 82, 85, 85.00, 'A'),
(3, 3, 75, 70, 78, 74.50, 'B+'),
(4, 1, 65, 60, 70, 65.00, 'C+'),
(5, 5, 92, 88, 90, 90.25, 'A'),
(6, 5, 80, 78, 82, 80.25, 'A-'),
(7, 5, 72, 68, 75, 71.75, 'B');
