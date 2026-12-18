
CREATE DATABASE IF NOT EXISTS monitoring_pjbl;
USE monitoring_pjbl;

-- 1. Tabel kelas
CREATE TABLE kelas (
    id_kelas INT AUTO_INCREMENT PRIMARY KEY,
    nama_kelas VARCHAR(50) NOT NULL,
    jurusan VARCHAR(100),
    tahun_ajaran VARCHAR(20)
) ENGINE=InnoDB;

-- 2. Tabel pengguna: hanya Guru dan Siswa
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    id_kelas INT NULL,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('guru', 'siswa') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3. Tabel proyek
CREATE TABLE proyek (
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
    FOREIGN KEY (id_guru) REFERENCES users(id_user)
) ENGINE=InnoDB;

-- 4. Tabel kelompok
CREATE TABLE kelompok (
    id_kelompok INT AUTO_INCREMENT PRIMARY KEY,
    id_proyek INT NOT NULL,
    nama_kelompok VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_proyek) REFERENCES proyek(id_proyek)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Tabel anggota kelompok
CREATE TABLE anggota_kelompok (
    id_anggota INT AUTO_INCREMENT PRIMARY KEY,
    id_kelompok INT NOT NULL,
    id_siswa INT NOT NULL,
    UNIQUE KEY unik_anggota (id_kelompok, id_siswa),
    FOREIGN KEY (id_kelompok) REFERENCES kelompok(id_kelompok)
        ON DELETE CASCADE,
    FOREIGN KEY (id_siswa) REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Tabel tugas
CREATE TABLE tugas (
    id_tugas INT AUTO_INCREMENT PRIMARY KEY,
    id_proyek INT NOT NULL,
    id_kelompok INT NULL,
    judul_tugas VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    deadline DATE,
    status ENUM('belum', 'dikerjakan', 'selesai')
        DEFAULT 'belum',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_proyek) REFERENCES proyek(id_proyek)
        ON DELETE CASCADE,
    FOREIGN KEY (id_kelompok) REFERENCES kelompok(id_kelompok)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- 7. Tabel progres proyek
CREATE TABLE progres (
    id_progres INT AUTO_INCREMENT PRIMARY KEY,
    id_tugas INT NOT NULL,
    id_siswa INT NOT NULL,
    persentase INT DEFAULT 0,
    catatan TEXT,
    tanggal_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_tugas) REFERENCES tugas(id_tugas)
        ON DELETE CASCADE,
    FOREIGN KEY (id_siswa) REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Tabel pengumpulan
CREATE TABLE pengumpulan (
    id_pengumpulan INT AUTO_INCREMENT PRIMARY KEY,
    id_tugas INT NOT NULL,
    id_siswa INT NOT NULL,
    nama_file VARCHAR(255) NOT NULL,
    tanggal_kumpul TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    keterangan TEXT,
    FOREIGN KEY (id_tugas) REFERENCES tugas(id_tugas)
        ON DELETE CASCADE,
    FOREIGN KEY (id_siswa) REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Tabel penilaian
CREATE TABLE penilaian (
    id_penilaian INT AUTO_INCREMENT PRIMARY KEY,
    id_pengumpulan INT NOT NULL UNIQUE,
    id_guru INT NOT NULL,
    nilai DECIMAL(5,2) NOT NULL,
    catatan TEXT,
    tanggal_penilaian TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengumpulan)
        REFERENCES pengumpulan(id_pengumpulan)
        ON DELETE CASCADE,
    FOREIGN KEY (id_guru) REFERENCES users(id_user)
) ENGINE=InnoDB;

-- 10. Tabel komentar
CREATE TABLE komentar (
    id_komentar INT AUTO_INCREMENT PRIMARY KEY,
    id_proyek INT NOT NULL,
    id_pengirim INT NOT NULL,
    isi_komentar TEXT NOT NULL,
    tanggal_komentar TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_proyek) REFERENCES proyek(id_proyek)
        ON DELETE CASCADE,
    FOREIGN KEY (id_pengirim) REFERENCES users(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB;
