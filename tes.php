<?php // jalankan di terminal: php tes.php  (membuat data uji lalu menghapusnya)
if (PHP_SAPI !== 'cli') exit;
$_SERVER['REQUEST_METHOD'] = 'GET';
require __DIR__ . '/config/db.php';
function cek($benar, $nama) { echo ($benar ? 'OK    ' : 'GAGAL ') . $nama . "\n"; }
q("INSERT INTO packages(nama,robux,harga,stok,aktif,game) VALUES('TES',0,5000,1,1,'Tes')");
$p = q('SELECT * FROM packages WHERE id=?', [$db->lastInsertId()])->fetch();
$stok = fn() => (int)q('SELECT stok FROM packages WHERE id=?', [$p['id']])->fetchColumn();
[$kode] = buat_pesanan($p, 'tes', '0800000001');
cek($kode && $stok() === 0, 'order mengurangi stok');
cek(buat_pesanan($p, 'tes', '0800000002')[0] === null, 'stok habis ditolak');
q('UPDATE orders SET expired_at=NOW()-INTERVAL 1 MINUTE WHERE kode=?', [$kode]); bersihkan();
cek($stok() === 1, 'kedaluwarsa mengembalikan stok');
$id = q('SELECT id FROM orders WHERE kode=?', [$kode])->fetchColumn();
cek(ubah_status($id, 'dibayar') && $stok() === 0, 'pesanan telat bayar bisa dipulihkan');
cek(ubah_status($id, 'batal') && $stok() === 1, 'batal mengembalikan stok');
cek(!ubah_status($id, 'batal') && $stok() === 1, 'batal dua kali tidak menambah stok');
q('DELETE FROM orders WHERE package_id=?', [$p['id']]); q('DELETE FROM packages WHERE id=?', [$p['id']]);
