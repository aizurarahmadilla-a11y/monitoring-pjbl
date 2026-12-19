CREATE DATABASE IF NOT EXISTS monitoring_pjbl;
USE monitoring_pjbl;

-- =========================================
-- 1. TABEL KELAS
-- =========================================
CREATE TABLE IF NOT EXISTS kelas (
    id_kelas INT AUTO_INCREMENT PRIMARY KEY,
    nama_kelas VARCHAR(50) NOT NULL,
    jurusan VARCHAR(100),
    tahun_ajaran VARCHAR(20)
) ENGINE=InnoDB;

-- =========================================
-- 2. TABEL USERS (GURU DAN SISWA)
-- =========================================
CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    id_kelas INT NULL,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('guru', 'siswa') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_kelas)
        REFERENCES kelas(id_kelas)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================================
-- 3. TABEL PROYEK
-- =========================================
CREATE TABLE IF NOT EXISTS proyek (
    id_proyek INT AUTO_INCREMENT PRIMARY KEY,
    id_guru INT NOT NULL,
    judul_proyek VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    tujuan TEXT,
    tanggal_mulai DATE,
    deadline DATE,
    status ENUM('draft', 'berjalan', 'selesai')
        DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_guru)
        REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- 4. TABEL KELOMPOK
-- =========================================
CREATE TABLE IF NOT EXISTS kelompok (
    id_kelompok INT AUTO_INCREMENT PRIMARY KEY,
    id_proyek INT NOT NULL,
    nama_kelompok VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unik_kelompok_proyek
        (id_proyek, nama_kelompok),

    FOREIGN KEY (id_proyek)
        REFERENCES proyek(id_proyek)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- 5. TABEL ANGGOTA KELOMPOK
-- =========================================
CREATE TABLE IF NOT EXISTS anggota_kelompok (
    id_anggota INT AUTO_INCREMENT PRIMARY KEY,
    id_kelompok INT NOT NULL,
    id_siswa INT NOT NULL,

    UNIQUE KEY unik_anggota
        (id_kelompok, id_siswa),

    FOREIGN KEY (id_kelompok)
        REFERENCES kelompok(id_kelompok)
        ON DELETE CASCADE,

    FOREIGN KEY (id_siswa)
        REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- 6. TABEL TUGAS
-- =========================================
CREATE TABLE IF NOT EXISTS tugas (
    id_tugas INT AUTO_INCREMENT PRIMARY KEY,
    id_proyek INT NOT NULL,
    id_kelompok INT NULL,
    id_siswa INT NULL,

    jenis_pengerjaan
        ENUM('individu', 'kelompok')
        NOT NULL DEFAULT 'kelompok',

    judul_tugas VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    deadline DATE,

    status ENUM('belum', 'dikerjakan', 'selesai')
        DEFAULT 'belum',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_tugas_proyek (id_proyek),
    INDEX idx_tugas_kelompok (id_kelompok),
    INDEX idx_tugas_siswa (id_siswa),
    INDEX idx_tugas_jenis (jenis_pengerjaan),

    FOREIGN KEY (id_proyek)
        REFERENCES proyek(id_proyek)
        ON DELETE CASCADE,

    FOREIGN KEY (id_kelompok)
        REFERENCES kelompok(id_kelompok)
        ON DELETE CASCADE,

    FOREIGN KEY (id_siswa)
        REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- 7. TABEL PROGRES
-- =========================================
CREATE TABLE IF NOT EXISTS progres (
    id_progres INT AUTO_INCREMENT PRIMARY KEY,
    id_tugas INT NOT NULL,
    id_siswa INT NOT NULL,
    persentase INT DEFAULT 0,
    catatan TEXT,
    tanggal_update TIMESTAMP
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY unik_progres_siswa
        (id_tugas, id_siswa),

    FOREIGN KEY (id_tugas)
        REFERENCES tugas(id_tugas)
        ON DELETE CASCADE,

    FOREIGN KEY (id_siswa)
        REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- 8. TABEL PENGUMPULAN
-- =========================================
CREATE TABLE IF NOT EXISTS pengumpulan (
    id_pengumpulan INT AUTO_INCREMENT PRIMARY KEY,
    id_tugas INT NOT NULL,
    id_siswa INT NOT NULL,
    nama_file VARCHAR(255) NOT NULL,
    tanggal_kumpul TIMESTAMP
        DEFAULT CURRENT_TIMESTAMP,
    keterangan TEXT,

    FOREIGN KEY (id_tugas)
        REFERENCES tugas(id_tugas)
        ON DELETE CASCADE,

    FOREIGN KEY (id_siswa)
        REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- 9. TABEL PENILAIAN
-- =========================================
CREATE TABLE IF NOT EXISTS penilaian (
    id_penilaian INT AUTO_INCREMENT PRIMARY KEY,
    id_pengumpulan INT NOT NULL UNIQUE,
    id_guru INT NOT NULL,
    nilai DECIMAL(5,2) NOT NULL,
    catatan TEXT,
    tanggal_penilaian TIMESTAMP
        DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_pengumpulan)
        REFERENCES pengumpulan(id_pengumpulan)
        ON DELETE CASCADE,

    FOREIGN KEY (id_guru)
        REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- 10. TABEL KOMENTAR
-- =========================================
CREATE TABLE IF NOT EXISTS komentar (
    id_komentar INT AUTO_INCREMENT PRIMARY KEY,
    id_proyek INT NOT NULL,
    id_pengirim INT NOT NULL,
    isi_komentar TEXT NOT NULL,
    tanggal_komentar TIMESTAMP
        DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_proyek)
        REFERENCES proyek(id_proyek)
        ON DELETE CASCADE,

    FOREIGN KEY (id_pengirim)
        REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB;