CREATE DATABASE IF NOT EXISTS frida_store CHARACTER SET utf8mb4;
USE frida_store;
CREATE TABLE packages(id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(60) NOT NULL, robux INT NOT NULL, harga INT NOT NULL, stok INT NOT NULL DEFAULT 0, aktif TINYINT NOT NULL DEFAULT 1);
CREATE TABLE orders(id INT AUTO_INCREMENT PRIMARY KEY, kode VARCHAR(20) NOT NULL UNIQUE, package_id INT NOT NULL, username VARCHAR(20) NOT NULL, whatsapp VARCHAR(20), total INT NOT NULL,
 status ENUM('menunggu','dicek','dibayar','diproses','terkirim','batal') NOT NULL DEFAULT 'menunggu', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, expired_at DATETIME NOT NULL,
 FOREIGN KEY(package_id) REFERENCES packages(id));
CREATE TABLE settings(nama VARCHAR(30) PRIMARY KEY, nilai VARCHAR(600) NOT NULL);
INSERT INTO packages(nama,robux,harga,stok) VALUES ('Paket Pemula',80,15000,50),('Paket Ceria',400,72000,35),('Paket Seru',800,140000,28),('Paket Juara',1700,285000,15),('Paket Sultan',4500,735000,10),('Paket Ultimate',10000,1590000,5);
ALTER TABLE packages ADD game VARCHAR(40) NOT NULL DEFAULT '', ADD gambar VARCHAR(100) NOT NULL DEFAULT '';
INSERT INTO packages(nama,robux,harga,stok,aktif,game) VALUES ('Set Mystic Mirror',0,0,0,0,'Fisch'),('Set Rod Mossripper',0,0,0,0,'Fisch');
