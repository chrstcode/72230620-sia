-- Skema Database Sistem Informasi Akademik (SIA2026)
-- Disesuaikan untuk database lokal db_620 (atau sia2026 di hosting)

-- 1. Tabel Induk / Data Master
CREATE TABLE IF NOT EXISTS dosen (
    nik char(7) PRIMARY KEY,
    namaDosen varchar(35) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS mahasiswa (
    nim char(8) PRIMARY KEY,
    nama varchar(35) NOT NULL,
    kota varchar(25) NOT NULL DEFAULT 'Yogyakarta'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS matakuliah (
    kodeMk char(6) PRIMARY KEY,
    namaMk varchar(40) DEFAULT NULL,
    sks int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- 2. Tabel Transaksi Tingkat Pertama
CREATE TABLE IF NOT EXISTS jadwal (
    jadwalId int(11) PRIMARY KEY AUTO_INCREMENT,
    hari varchar(6) DEFAULT NULL,
    waktu char(11) DEFAULT '07:30-10:00',
    kodeMk char(6) DEFAULT NULL,
    grup char(1) DEFAULT 'A',
    nik char(7) DEFAULT NULL,
    ruang varchar(25) DEFAULT NULL,
    CONSTRAINT FK_MatakuliahJadwal FOREIGN KEY (kodeMk)
        REFERENCES matakuliah(kodeMk) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT FK_DosenJadwal FOREIGN KEY (nik)
        REFERENCES dosen(nik) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE IF NOT EXISTS registrasi (
    noReg int(11) PRIMARY KEY AUTO_INCREMENT,
    tanggal date DEFAULT NULL,
    nim char(8) DEFAULT NULL,
    CONSTRAINT FK_MahasiswaRegistrasi FOREIGN KEY (nim)
        REFERENCES mahasiswa(nim) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- 3. Tabel Transaksi Tingkat Kedua / Detail
CREATE TABLE IF NOT EXISTS krskhs (
    idKrs int(11) PRIMARY KEY AUTO_INCREMENT,
    noReg int(11) DEFAULT NULL,
    jadwalId int(11) DEFAULT NULL,
    nilai char(2) DEFAULT 'A',
    CONSTRAINT FK_RegistrasiKrskhs FOREIGN KEY (noReg)
        REFERENCES registrasi(noReg) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT FK_JadwalKrskhs FOREIGN KEY (jadwalId)
        REFERENCES jadwal(jadwalId) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- 4. Database View: view_jadwal
CREATE OR REPLACE VIEW view_jadwal AS
SELECT
    j.jadwalId,
    j.hari,
    j.waktu,
    j.kodeMk,
    m.namaMk,
    m.sks,
    j.grup,
    j.nik,
    d.namaDosen,
    j.ruang
FROM jadwal j
INNER JOIN matakuliah m ON j.kodeMk = m.kodeMk
INNER JOIN dosen d ON j.nik = d.nik;
