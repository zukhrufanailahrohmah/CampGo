-- =====================================================================
-- CAMPGO - DESKRIPSI & SPESIFIKASI BARANG CONTOH (opsional, data demo)
-- Mengisi kolom deskripsi/spesifikasi barang dan paket dari seed_demo.php
-- supaya katalog dan halaman detail tampil lengkap.
-- Aman diulang dan TIDAK menimpa isi yang sudah diisi lewat CRUD:
-- hanya kolom yang masih kosong yang diisi.
-- Format spesifikasi: satu baris "Label: nilai" per baris.
-- Import lewat phpMyAdmin (database campgo_db > Import) atau tab SQL.
-- =====================================================================

UPDATE equipment SET
  description = IF(description IS NULL OR description = '',
    'Tenda dome yang nyaman untuk keluarga atau rombongan kecil, mudah dipasang.', description),
  specifications = IF(specifications IS NULL OR specifications = '',
    'Kapasitas: 4 orang\nBahan: polyester anti air\nKerangka: fiberglass', specifications)
WHERE equipment_name = 'Tenda Dome 4 Orang';

UPDATE equipment SET
  description = IF(description IS NULL OR description = '',
    'Tenda ringan untuk berdua, cocok untuk camping santai di akhir pekan.', description),
  specifications = IF(specifications IS NULL OR specifications = '',
    'Kapasitas: 2 orang\nBahan: polyester anti air\nKerangka: fiberglass', specifications)
WHERE equipment_name = 'Tenda Dome 2 Orang';

UPDATE equipment SET
  description = IF(description IS NULL OR description = '',
    'Sleeping bag hangat berbahan polar yang lembut untuk malam yang dingin.', description),
  specifications = IF(specifications IS NULL OR specifications = '',
    'Bahan: polar\nUkuran: dewasa\nDilengkapi tas penyimpanan', specifications)
WHERE equipment_name = 'Sleeping Bag Polar';

UPDATE equipment SET
  description = IF(description IS NULL OR description = '',
    'Alas tidur gulung yang ringan, melindungi dari dinginnya tanah.', description),
  specifications = IF(specifications IS NULL OR specifications = '',
    'Bahan: foam\nUkuran: 180 x 60 cm\nBisa digulung', specifications)
WHERE equipment_name = 'Matras Gulung';

UPDATE equipment SET
  description = IF(description IS NULL OR description = '',
    'Kompor portable lengkap dengan gas, praktis untuk memasak di tenda.', description),
  specifications = IF(specifications IS NULL OR specifications = '',
    'Sudah termasuk 1 tabung gas\nBisa dilipat\nCocok untuk 2-4 orang', specifications)
WHERE equipment_name = 'Kompor Portable + Gas';

UPDATE equipment SET
  description = IF(description IS NULL OR description = '',
    'Lampu LED yang terang dan hemat daya untuk menerangi tenda.', description),
  specifications = IF(specifications IS NULL OR specifications = '',
    'Sumber cahaya: LED\nBisa digantung\nBaterai terpisah', specifications)
WHERE equipment_name = 'Lampu Tenda LED';

UPDATE packages SET
  description = IF(description IS NULL OR description = '',
    'Paket hemat untuk dua orang: tenda, sleeping bag, matras, dan lampu sudah termasuk.', description)
WHERE package_name = 'Paket Hemat 2 Orang';
