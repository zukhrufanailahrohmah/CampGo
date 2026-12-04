-- CAMPGO - MIGRASI 01: kanal pembayaran + aduan
-- Jalankan di phpMyAdmin pada database campgo_db (aman diulang).
USE campgo_db;

ALTER TABLE payments
    ADD COLUMN IF NOT EXISTS payment_channel ENUM('bank_bca','bank_bri','qris','cash') NULL AFTER payment_method;

CREATE TABLE IF NOT EXISTS complaints (
    complaint_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    complaint_status ENUM('open','in_progress','resolved') NOT NULL DEFAULT 'open',
    staff_response TEXT NULL,
    handled_by BIGINT UNSIGNED NULL,
    handled_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_complaints_booking FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_complaints_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_complaints_handler FOREIGN KEY (handled_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_complaints_status (complaint_status)
) ENGINE=InnoDB;
