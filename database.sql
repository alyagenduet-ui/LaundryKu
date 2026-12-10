CREATE DATABASE IF NOT EXISTS laundryku
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE laundryku;

CREATE TABLE IF NOT EXISTS pesanan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    hp VARCHAR(25) NOT NULL,
    layanan VARCHAR(50) NOT NULL,
    antar VARCHAR(30) NOT NULL,
    alamat TEXT NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pembayaran (
    pesanan_id INT UNSIGNED NOT NULL,
    berat DECIMAL(6, 2) NOT NULL,
    total DECIMAL(10, 2) NOT NULL,
    metode VARCHAR(30) NOT NULL DEFAULT 'transfer',
    status VARCHAR(30) NOT NULL DEFAULT 'menunggu pembayaran',
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (pesanan_id),
    CONSTRAINT fk_pembayaran_pesanan
        FOREIGN KEY (pesanan_id) REFERENCES pesanan (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lokasi_laundry (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    alamat VARCHAR(255) NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB;
