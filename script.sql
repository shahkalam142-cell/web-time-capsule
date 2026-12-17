SET DEFINE OFF;
ALTER SESSION SET "_ORACLE_SCRIPT"=true;

-- 1. BERSIHKAN USER LAMA JIKA ADA, LALU BUAT USER BARU
DROP USER TIMECAPSULE CASCADE;
CREATE USER TIMECAPSULE IDENTIFIED BY kapsul123;
GRANT CONNECT, RESOURCE, CREATE VIEW TO TIMECAPSULE;
ALTER USER TIMECAPSULE QUOTA UNLIMITED ON USERS;

CONNECT TIMECAPSULE/kapsul123@localhost:1521/XE;

-- 2. PEMBUATAN TABEL
CREATE TABLE PENGGUNA (
    id_pengguna   NUMBER PRIMARY KEY,
    username      VARCHAR2(50) UNIQUE NOT NULL,
    password      VARCHAR2(100) NOT NULL,
    nama_lengkap  VARCHAR2(100) NOT NULL,
    peran         VARCHAR2(20) DEFAULT 'PENGGUNA' NOT NULL,
    CONSTRAINT ck_pengguna_peran CHECK (peran IN ('ADMIN', 'PENGGUNA'))
);

CREATE TABLE KATEGORI (
    id_kategori   NUMBER PRIMARY KEY,
    nama_kategori VARCHAR2(100) NOT NULL,
    deskripsi     VARCHAR2(255)
);

CREATE TABLE KAPSUL (
    id_kapsul       NUMBER PRIMARY KEY,
    id_pengguna     NUMBER NOT NULL,
    id_kategori     NUMBER NOT NULL,
    judul_kapsul    VARCHAR2(150) NOT NULL,
    isi_pesan       VARCHAR2(4000) NOT NULL,
    nama_file_foto  VARCHAR2(255),
    tanggal_dibuat  DATE DEFAULT SYSDATE NOT NULL,
    tanggal_buka    DATE NOT NULL,
    CONSTRAINT fk_kapsul_pengguna FOREIGN KEY (id_pengguna) REFERENCES PENGGUNA(id_pengguna),
    CONSTRAINT fk_kapsul_kategori FOREIGN KEY (id_kategori) REFERENCES KATEGORI(id_kategori)
);

-- 3. SEQUENCE & TRIGGER (AUTO-INCREMENT PRIMARY KEY)
CREATE SEQUENCE seq_pengguna START WITH 1 INCREMENT BY 1;
CREATE OR REPLACE TRIGGER trg_pengguna_bi
BEFORE INSERT ON PENGGUNA FOR EACH ROW
BEGIN
    IF :NEW.id_pengguna IS NULL THEN
        SELECT seq_pengguna.NEXTVAL INTO :NEW.id_pengguna FROM DUAL;
    END IF;
END;
/

CREATE SEQUENCE seq_kategori START WITH 1 INCREMENT BY 1;
CREATE OR REPLACE TRIGGER trg_kategori_bi
BEFORE INSERT ON KATEGORI FOR EACH ROW
BEGIN
    IF :NEW.id_kategori IS NULL THEN
        SELECT seq_kategori.NEXTVAL INTO :NEW.id_kategori FROM DUAL;
    END IF;
END;
/

CREATE SEQUENCE seq_kapsul START WITH 1 INCREMENT BY 1;
CREATE OR REPLACE TRIGGER trg_kapsul_bi
BEFORE INSERT ON KAPSUL FOR EACH ROW
BEGIN
    IF :NEW.id_kapsul IS NULL THEN
        SELECT seq_kapsul.NEXTVAL INTO :NEW.id_kapsul FROM DUAL;
    END IF;
END;
/

-- 4. OBJEK DATABASE TAMBAHAN: FUNCTION & VIEW
CREATE OR REPLACE FUNCTION FN_CEK_STATUS_KAPSUL(p_tgl_buka IN DATE)
RETURN VARCHAR2 IS
BEGIN
    IF TRUNC(p_tgl_buka) <= TRUNC(SYSDATE) THEN
        RETURN 'TERBUKA';
    ELSE
        RETURN 'TERKUNCI';
    END IF;
END;
/

CREATE OR REPLACE VIEW V_LAPORAN_KAPSUL AS
SELECT 
    k.id_kapsul,
    k.id_pengguna,
    p.nama_lengkap AS pembuat,
    kat.nama_kategori AS kategori,
    k.judul_kapsul,
    k.isi_pesan,
    k.nama_file_foto,
    k.tanggal_dibuat,
    k.tanggal_buka,
    FN_CEK_STATUS_KAPSUL(k.tanggal_buka) AS status_kapsul,
    CASE 
        WHEN TRUNC(k.tanggal_buka) > TRUNC(SYSDATE) THEN TRUNC(k.tanggal_buka) - TRUNC(SYSDATE)
        ELSE 0 
    END AS sisa_hari
FROM KAPSUL k
JOIN PENGGUNA p ON k.id_pengguna = p.id_pengguna
JOIN KATEGORI kat ON k.id_kategori = kat.id_kategori;

-- 5. DATA AWAL (5 PENGGUNA, 10 KATEGORI, 6 KAPSUL)
INSERT INTO PENGGUNA (username, password, nama_lengkap) VALUES ('andi', '12345', 'Andi Pratama');
INSERT INTO PENGGUNA (username, password, nama_lengkap) VALUES ('budi', '12345', 'Budi Santoso');
INSERT INTO PENGGUNA (username, password, nama_lengkap) VALUES ('citra', '12345', 'Citra Lestari');
INSERT INTO PENGGUNA (username, password, nama_lengkap) VALUES ('dimas', '12345', 'Dimas Anggara');
INSERT INTO PENGGUNA (username, password, nama_lengkap) VALUES ('eka', '12345', 'Eka Putri');
UPDATE PENGGUNA SET peran = 'ADMIN' WHERE username = 'andi';

INSERT INTO KATEGORI (nama_kategori, deskripsi) VALUES ('Resolusi Tahunan', 'Target pencapaian tahun depan');
INSERT INTO KATEGORI (nama_kategori, deskripsi) VALUES ('Kenangan Kuliah', 'Momen bersama teman kampus');
INSERT INTO KATEGORI (nama_kategori, deskripsi) VALUES ('Surat Diri Sendiri', 'Pesan motivasi untuk masa depan');
INSERT INTO KATEGORI (nama_kategori, deskripsi) VALUES ('Wisuda dan Kelulusan', 'Harapan setelah lulus sarjana');
INSERT INTO KATEGORI (nama_kategori, deskripsi) VALUES ('Perjalanan dan Liburan', 'Dokumentasi trip berkesan');
INSERT INTO KATEGORI (nama_kategori, deskripsi) VALUES ('Keluarga', 'Pesan hangat untuk keluarga');
INSERT INTO KATEGORI (nama_kategori, deskripsi) VALUES ('Karier dan Bisnis', 'Rencana pekerjaan dan usaha');
INSERT INTO KATEGORI (nama_kategori, deskripsi) VALUES ('Rahasia Pribadi', 'Catatan rahasia terkunci');
INSERT INTO KATEGORI (nama_kategori, deskripsi) VALUES ('Sahabat Dekat', 'Pesan untuk sahabat');
INSERT INTO KATEGORI (nama_kategori, deskripsi) VALUES ('Momen Spesial', 'Hari ulang tahun atau perayaan');

INSERT INTO KAPSUL (id_pengguna, id_kategori, judul_kapsul, isi_pesan, nama_file_foto, tanggal_dibuat, tanggal_buka)
VALUES (1, 2, 'Hari Pertama Masuk Kuliah', 'Semoga kita semua lulus tepat waktu dan sukses!', NULL, DATE '2024-09-01', DATE '2025-09-01');

INSERT INTO KAPSUL (id_pengguna, id_kategori, judul_kapsul, isi_pesan, nama_file_foto, tanggal_dibuat, tanggal_buka)
VALUES (1, 1, 'Target Lulus Skripsi 2027', 'Saat kapsul ini terbuka, semoga gelar S.Kom sudah di tangan.', NULL, SYSDATE, DATE '2027-08-17');

INSERT INTO KAPSUL (id_pengguna, id_kategori, judul_kapsul, isi_pesan, nama_file_foto, tanggal_dibuat, tanggal_buka)
VALUES (2, 3, 'Catatan untuk Budi di Masa Depan', 'Jangan lupa istirahat dan tetap rendah hati.', NULL, DATE '2025-01-10', DATE '2026-01-10');

INSERT INTO KAPSUL (id_pengguna, id_kategori, judul_kapsul, isi_pesan, nama_file_foto, tanggal_dibuat, tanggal_buka)
VALUES (3, 5, 'Trip Bandung Kelompok PBD', 'Kenangan seru ngerjain tugas sambil liburan.', NULL, SYSDATE, DATE '2028-01-01');

INSERT INTO KAPSUL (id_pengguna, id_kategori, judul_kapsul, isi_pesan, nama_file_foto, tanggal_dibuat, tanggal_buka)
VALUES (4, 7, 'Rencana Startup Teknologi', 'Ide aplikasi pertama yang kita rancang di semester ini.', NULL, SYSDATE, DATE '2027-12-31');

INSERT INTO KAPSUL (id_pengguna, id_kategori, judul_kapsul, isi_pesan, nama_file_foto, tanggal_dibuat, tanggal_buka)
VALUES (5, 9, 'Pesan untuk Sahabat', 'Terima kasih sudah selalu menemani di masa sulit.', NULL, DATE '2025-05-01', DATE '2026-05-01');

COMMIT;