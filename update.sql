-- Untuk database lama. Import SATU kali saja.
USE frida_store;
ALTER TABLE packages ADD game VARCHAR(40) NOT NULL DEFAULT '', ADD gambar VARCHAR(100) NOT NULL DEFAULT '';
INSERT INTO packages(nama,robux,harga,stok,aktif,game) VALUES ('Set Mystic Mirror',0,0,0,0,'Fisch'),('Set Rod Mossripper',0,0,0,0,'Fisch');
