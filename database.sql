-- ================================================
-- FLORA NUSANTARA — database.sql
-- Import file ini di phpMyAdmin
-- Menu: Import → pilih file ini → klik Go
-- ================================================

-- 1. Buat & gunakan database
CREATE DATABASE IF NOT EXISTS flora_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE flora_db;

-- 2. Hapus tabel lama jika ada (untuk fresh install)
DROP TABLE IF EXISTS tanaman;

-- 3. Buat tabel tanaman
CREATE TABLE tanaman (
  id         INT(11)      NOT NULL AUTO_INCREMENT,
  nama       VARCHAR(100) NOT NULL,
  jenis      VARCHAR(50)  NOT NULL,
  harga      INT(11)      NOT NULL,
  deskripsi  TEXT,
  emoji      VARCHAR(10)  DEFAULT '🌿',
  gambar     VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Isi data awal (16 tanaman)
INSERT INTO tanaman (nama, jenis, harga, deskripsi, emoji) VALUES
('Monstera Deliciosa',  'Daun',    85000,  'Daun berlubang ikonik favorit dekorasi modern. Tumbuh subur di cahaya tidak langsung dan sangat efektif menyaring udara dalam ruangan.',         '🌿'),
('Lidah Mertua',        'Daun',    35000,  'Tanaman paling tahan banting. Bertahan tanpa air berminggu-minggu. Salah satu penyerap racun udara terbaik di dunia.',                           '🪴'),
('Anggrek Bulan',       'Anggrek', 150000, 'Ratu anggrek Indonesia dengan bunga putih bersih yang elegan. Bunganya bisa bertahan hingga 3 bulan penuh.',                                     '🌸'),
('Kaktus Mini Set',     'Sukulen', 15000,  'Paket 3 kaktus mini dalam pot imut. Minim perawatan, cukup disiram seminggu sekali. Cocok untuk meja kerja.',                                    '🌵'),
('Philodendron Pink',   'Daun',    120000, 'Varietas langka dengan daun merah muda menawan. Sangat diburu para kolektor tanaman hias.',                                                      '🍃'),
('Pakis Boston',        'Pakis',   45000,  'Dedaunan rimbun yang menjuntai indah. Sempurna untuk pot gantung di teras atau kamar mandi yang lembap.',                                       '🌿'),
('Lidah Buaya',         'Sukulen', 25000,  'Gel serbaguna untuk merawat kulit dan rambut. Berkhasiat tinggi dan sangat mudah dirawat.',                                                      '🌱'),
('Calathea Orbifolia',  'Daun',    95000,  'Motif garis perak alami di daunnya memukau. Disebut prayer plant karena daun menutup saat malam hari.',                                         '🍀'),
('Mawar Mini',          'Bunga',   60000,  'Mawar mungil tersedia dalam merah, pink, dan putih. Rajin berbunga sepanjang tahun jika mendapat sinar cukup.',                                 '🌹'),
('Anggrek Dendrobium',  'Anggrek', 130000, 'Rangkaian bunga lebat dengan aroma lembut menenangkan. Perawatan lebih mudah dibanding anggrek jenis lain.',                                    '💜'),
('Aglaonema Red',       'Daun',    75000,  'Pembawa keberuntungan dengan warna merah menyala. Tahan cahaya rendah dan populer sebagai tanaman kantor.',                                      '🌺'),
('Echeveria',           'Sukulen', 20000,  'Rosette cantik seperti bunga batu. Tersedia dalam hijau, ungu, merah muda. Koleksi sempurna untuk windowsill.',                                  '🌸'),
('Heliconia',           'Bunga',   80000,  'Bunga tropis eksotis yang disebut lobster claw. Tumbuh subur di luar ruangan dan menarik burung kolibri.',                                       '🌻'),
('Pakis Tanduk Rusa',   'Pakis',   110000, 'Tanaman epifit berbentuk tanduk rusa yang sangat artistik. Dipasang di papan kayu sebagai wall art hidup.',                                      '🦌'),
('Bunga Krisan',        'Bunga',   40000,  'Simbol kebahagiaan dan umur panjang. Tersedia dalam berbagai warna cerah. Aroma ringan yang menyegarkan ruangan.',                               '🌼'),
('ZZ Plant',            'Daun',    65000,  'Daun glossy hijau tua nyaris tanpa perawatan. Tahan gelap total dan lupa disiram. Pilihan terbaik untuk ruang tanpa jendela.',                   '🌿');

-- 5. Cek hasil import
SELECT id, nama, jenis, harga, emoji FROM tanaman ORDER BY id;