<?php
session_start();
// Di hosting dengan database kosong: isi kode rahasia ini untuk membuat password admin, lalu kosongkan lagi.
const KODE_SETUP = '';
try {
    $db = new PDO('mysql:host=localhost;dbname=frida_store;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
} catch (PDOException $e) {
    exit('Database belum tersambung. Nyalakan MySQL di XAMPP, lalu import database.sql.');
}
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES); }
function rp($n) { return 'Rp ' . number_format($n, 0, ',', '.'); }
function q($sql, $p = []) { global $db; $s = $db->prepare($sql); $s->execute($p); return $s; }
function judul($p) { return $p['game'] === '' ? number_format($p['robux'],0,',','.') . ' Robux' : $p['nama']; }
// Stok dipesan saat order dibuat, dikembalikan saat batal atau kedaluwarsa.
function bersihkan() { global $db;
    $db->beginTransaction();
    foreach (q("SELECT id,package_id FROM orders WHERE status IN('menunggu','dicek') AND expired_at<=NOW() FOR UPDATE")->fetchAll() as $o) {
        q("UPDATE orders SET status='batal' WHERE id=?", [$o['id']]);
        q('UPDATE packages SET stok=stok+1 WHERE id=?', [$o['package_id']]);
    }
    $db->commit();
}
const ATURAN = ['menunggu'=>['dibayar','batal'],'dicek'=>['dibayar','batal'],'dibayar'=>['diproses','batal'],'diproses'=>['terkirim','batal'],'batal'=>['dibayar']];
function ubah_status($id, $baru) { global $db;
    $db->beginTransaction();
    $o = q('SELECT * FROM orders WHERE id=? FOR UPDATE', [$id])->fetch();
    $ok = $o && in_array($baru, ATURAN[$o['status']] ?? [], true);
    if ($ok && $o['status'] === 'batal') $ok = q('UPDATE packages SET stok=stok-1 WHERE id=? AND stok>0', [$o['package_id']])->rowCount() === 1;
    if ($ok && $baru === 'batal') q('UPDATE packages SET stok=stok+1 WHERE id=?', [$o['package_id']]);
    if ($ok) q('UPDATE orders SET status=? WHERE id=?', [$baru, $o['id']]);
    $db->commit();
    return $ok;
}
function buat_pesanan($p, $user, $wa) { global $db;
    $_SESSION['riwayat'] = array_filter($_SESSION['riwayat'] ?? [], fn($t) => $t > time() - 3600);
    if (count($_SESSION['riwayat']) >= 5) return [null, 'Terlalu banyak pesanan. Coba lagi satu jam lagi.'];
    if (q("SELECT COUNT(*) FROM orders WHERE whatsapp=? AND status IN('menunggu','dicek')", [$wa])->fetchColumn() >= 3) return [null, 'Selesaikan dulu pesananmu yang belum dibayar.'];
    $db->beginTransaction();
    if (q('UPDATE packages SET stok=stok-1 WHERE id=? AND aktif=1 AND stok>0', [$p['id']])->rowCount() !== 1) { $db->rollBack(); return [null, 'Maaf, stoknya baru saja habis.']; }
    for ($i = 0; $i < 30; $i++) {
        $total = $p['harga'] + random_int(1, 999);
        if (q("SELECT 1 FROM orders WHERE total=? AND status IN('menunggu','dicek')", [$total])->fetch()) continue;
        $kode = 'FRD-' . strtoupper(bin2hex(random_bytes(4)));
        q('INSERT INTO orders(kode,package_id,username,whatsapp,total,expired_at) VALUES(?,?,?,?,?,NOW()+INTERVAL 15 MINUTE)', [$kode, $p['id'], $user, $wa, $total]);
        $db->commit(); $_SESSION['riwayat'][] = time(); return [$kode, ''];
    }
    $db->rollBack(); return [null, 'Antrean sedang penuh. Coba lagi beberapa menit.'];
}
// notifikasi ke Telegram; gagal kirim tidak boleh mengganggu pesanan
function notif($teks) {
    $s = q("SELECT nama,nilai FROM settings WHERE nama IN('tg_token','tg_chat')")->fetchAll(PDO::FETCH_KEY_PAIR);
    if (empty($s['tg_token']) || empty($s['tg_chat'])) return false;
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 4, 'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => http_build_query(['chat_id' => $s['tg_chat'], 'text' => $teks])]]);
    return @file_get_contents("https://api.telegram.org/bot{$s['tg_token']}/sendMessage", false, $ctx) !== false;
}
// QRIS statis -> dinamis (format EMVCo: tag 2 digit, panjang 2 digit, isi)
function crc16($s) { $c = 0xFFFF;
    foreach (str_split($s) as $h) { $c ^= ord($h) << 8;
        for ($i = 0; $i < 8; $i++) $c = ($c & 0x8000 ? ($c << 1) ^ 0x1021 : $c << 1) & 0xFFFF; }
    return sprintf('%04X', $c);
}
function qris_valid($q) { return str_starts_with($q, '000201') && substr($q, -8, 4) === '6304' && crc16(substr($q, 0, -4)) === strtoupper(substr($q, -4)); }
function qris_nominal($q, $total) {
    $out = ''; $sisip = '54' . sprintf('%02d', strlen((string)$total)) . $total;
    for ($i = 0; $i < strlen($q) - 8; $i += 4 + $len) {
        $tag = substr($q, $i, 2); $len = (int)substr($q, $i + 2, 2); $isi = substr($q, $i + 4, $len);
        if ($tag === '54') continue;
        if ($tag === '01') $isi = '12';
        if ($tag === '58') { $out .= $sisip; $sisip = ''; }
        $out .= $tag . sprintf('%02d', strlen($isi)) . $isi;
    }
    $out .= $sisip . '6304';
    return $out . crc16($out);
}
function atur($k) { return (string)q('SELECT nilai FROM settings WHERE nama=?', [$k])->fetchColumn(); }
function link_admin($teks) { $no = preg_replace('/^0/', '62', preg_replace('/\D/', '', atur('wa_toko'))); return $no ? "https://wa.me/$no?text=" . rawurlencode($teks) : ''; }
function csrf() { $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
    http_response_code(403); exit('Sesi kedaluwarsa. Muat ulang halaman.');
}
bersihkan();
function atas($judul, $root = '') { global $akar; $akar = $root; ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600&family=Nunito:wght@400;600;700&display=swap"><title><?= e($judul) ?> | Frida Store</title><link rel="stylesheet" href="<?= $root ?>assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>"><script defer src="<?= $root ?>assets/app.js?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>"></script></head><body>
<div id="splash"><b>Frida<br>Store</b><img src="<?= e($root) ?>Karakter.png" alt="Karakter"></div>
<header><a class="brand" href="<?= $root ?>index.php">Frida Store</a><nav><a href="<?= $root ?>index.php">Beranda</a><a href="<?= $root ?>status.php">Cek pesanan</a></nav></header><main>
<?php }
function bawah() { global $akar; $wa = $akar ? '' : link_admin('Halo admin Frida Store, saya mau tanya.'); echo '</main><footer>' . ($wa ? '<p><a class="aksi wa" target="_blank" rel="noopener" href="' . e($wa) . '">Chat admin</a></p>' : '') . 'Frida Store tidak berafiliasi dengan Roblox Corporation.</footer><nav class="bawah'.($akar ? ' sembunyi' : '').'"><a href="'.$akar.'index.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11l9-8 9 8M5 10v10h14V10"/></svg>Beranda</a><a href="'.$akar.'index.php#paket"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12l4 6-10 12L2 9zM2 9h20"/></svg>Paket</a><a href="'.$akar.'status.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10"/></svg>Pesanan</a></nav></body></html>'; }