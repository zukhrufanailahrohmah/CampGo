-- Jalankan pada database CampGo yang sudah ada. Tidak menghapus data lama.
-- NULL berarti rincian nominal historis tidak tersedia; jangan menebak nominal.
SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='return_details' AND COLUMN_NAME='replacement_unit_value'), 'SELECT 1', 'ALTER TABLE return_details ADD COLUMN replacement_unit_value DECIMAL(12,2) NULL');
PREPARE cg_stmt FROM @sql; EXECUTE cg_stmt; DEALLOCATE PREPARE cg_stmt;
SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='return_details' AND COLUMN_NAME='damage_unit_cost'), 'SELECT 1', 'ALTER TABLE return_details ADD COLUMN damage_unit_cost DECIMAL(12,2) NULL');
PREPARE cg_stmt FROM @sql; EXECUTE cg_stmt; DEALLOCATE PREPARE cg_stmt;
