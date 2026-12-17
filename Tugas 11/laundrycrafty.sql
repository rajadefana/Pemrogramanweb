CREATE DATABASE IF NOT EXISTS laundrycrafty
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE laundrycrafty;

CREATE TABLE user (
    id_user INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'kasir') NOT NULL DEFAULT 'kasir',
    PRIMARY KEY (id_user)
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
    id_pelanggan INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    alamat TEXT NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    PRIMARY KEY (id_pelanggan)
) ENGINE=InnoDB;

CREATE TABLE layanan (
    id_layanan INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_layanan VARCHAR(100) NOT NULL,
    harga_per_kg DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (id_layanan)
) ENGINE=InnoDB;

CREATE TABLE transaksi (
    id_transaksi INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pelanggan INT UNSIGNED NOT NULL,
    id_layanan INT UNSIGNED NOT NULL,
    tanggal_masuk DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    berat DECIMAL(10,2) NOT NULL,
    total_harga DECIMAL(12,2) NOT NULL,
    status ENUM('Proses', 'Selesai', 'Sudah Diambil') NOT NULL DEFAULT 'Proses',
    PRIMARY KEY (id_transaksi),
    CONSTRAINT fk_transaksi_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan),
    CONSTRAINT fk_transaksi_layanan FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan)
) ENGINE=InnoDB;

-- Login awal: admin / password
INSERT INTO user (username, password, role)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

INSERT INTO layanan (nama_layanan, harga_per_kg) VALUES
('Cuci Kering', 7000),
('Cuci Setrika', 10000),
('Express', 15000);

