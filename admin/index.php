<?php require '../config/db.php';
$hash = q("SELECT nilai FROM settings WHERE nama='admin'")->fetchColumn();
$lokal = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1']);
$err = '';
if (isset($_POST['password'])) {
    if (!$hash && ($lokal || (KODE_SETUP !== '' && hash_equals(KODE_SETUP, (string)($_POST['kode_setup'] ?? '')))) && strlen($_POST['password']) >= 8) {
        q("INSERT INTO settings VALUES('admin',?)", [password_hash($_POST['password'], PASSWORD_DEFAULT)]);
        session_regenerate_id(true); $_SESSION['admin'] = true;
    } elseif ($hash && password_verify($_POST['password'], $hash)) {
        session_regenerate_id(true); $_SESSION['admin'] = true;
    } else { sleep(2); $err = $hash ? 'Password salah.' : 'Minimal 8 karakter, dibuat dari laptop ini.'; }
    if (!$err) { header('Location: index.php'); exit; }
}
if (empty($_SESSION['admin'])) {
    atas('Login admin', '../'); ?>
    <form class="card sempit" method="post"><?= csrf() ?><h1><?= $hash ? 'Login admin' : 'Buat password admin' ?></h1>
    <p class="error"><?= e($err) ?></p><label>Password<input type="password" name="password" required></label><?php if (!$hash && !$lokal): ?><label>Kode setup<input type="password" name="kode_setup" required></label><?php endif ?><button class="btn">Masuk</button></form>
    <?php bawah(); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? ''; $pesan = 'Tersimpan.';
    if ($aksi === 'logout') { session_destroy(); header('Location: index.php'); exit; }
    if ($aksi === 'status') {
        if (!ubah_status((int)($_POST['id'] ?? 0), (string)($_POST['status'] ?? ''))) $pesan = 'Gagal: cek stok atau status pesanan.';
    }
    if ($aksi === 'paket') {
        if (trim($_POST['game']) === '' && (int)$_POST['robux'] < 1) { $_SESSION['pesan'] = 'Isi jumlah Robux atau nama game.'; header('Location: index.php?' . $_SERVER['QUERY_STRING']); exit; }
        $gambar = null; $g = $_FILES['gambar'] ?? null;
        if ($g && $g['error'] !== 4) {
            $ext = $g['error'] === 0 && $g['size'] <= 2097152 ? (['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][mime_content_type($g['tmp_name'])] ?? null) : null;
            $nama = 'item-' . bin2hex(random_bytes(6)) . ".$ext";
            if ($ext && move_uploaded_file($g['tmp_name'], "../uploads/$nama")) $gambar = "uploads/$nama";
            else $pesan = 'Data tersimpan, tapi gambar gagal. Pakai JPG, PNG, atau WEBP maksimal 2 MB.';
        }
        $d = [trim($_POST['nama']), max(0,(int)$_POST['robux']), max(1000,(int)$_POST['harga']), max(0,(int)$_POST['stok']), isset($_POST['aktif']) ? 1 : 0, trim($_POST['game'])];
        if (!empty($_POST['id']) && (int)q('SELECT stok FROM packages WHERE id=?', [$_POST['id']])->fetchColumn() !== (int)($_POST['stok_lama'] ?? -1)) {
            $_SESSION['pesan'] = 'Gagal: stok berubah karena ada pesanan. Cek angka terbaru, lalu simpan lagi.'; header('Location: index.php?tab=produk'); exit; }
        if (!empty($_POST['id'])) q('UPDATE packages SET nama=?,robux=?,harga=?,stok=?,aktif=?,game=? WHERE id=?', [...$d, $_POST['id']]);
        else q('INSERT INTO packages(nama,robux,harga,stok,aktif,game) VALUES(?,?,?,?,?,?)', $d);
        if ($gambar) q('UPDATE packages SET gambar=? WHERE id=?', [$gambar, $_POST['id'] ?: $db->lastInsertId()]);
    }
    if ($aksi === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        if (q('SELECT COUNT(*) FROM orders WHERE package_id=?', [$id])->fetchColumn()) {
            q('UPDATE packages SET aktif=0 WHERE id=?', [$id]);
            $pesan = 'Produk punya riwayat pesanan, jadi disembunyikan saja.';
        } else {
            $gbr = (string)q('SELECT gambar FROM packages WHERE id=?', [$id])->fetchColumn();
            q('DELETE FROM packages WHERE id=?', [$id]);
            if (str_starts_with($gbr, 'uploads/item-') && is_file("../$gbr")) unlink("../$gbr");
            $pesan = 'Produk dihapus.';
        }
    }
    if ($aksi === 'ps') {
        $link = trim($_POST['ps']);
        if (str_starts_with($link, 'https://www.roblox.com/') && strlen($link) <= 255) q("REPLACE INTO settings VALUES('ps',?)", [$link]);
        else $pesan = 'Link harus diawali https://www.roblox.com/';
    }
    if ($aksi === 'tele') {
        $token = trim($_POST['token']); $chat = trim($_POST['chat']); $pesan = '';
        if (!preg_match('/^\d+:[A-Za-z0-9_-]+$/', $token)) $pesan = 'Format token salah.';
        elseif ($chat === '') { // cari Chat ID otomatis
            $r = @file_get_contents("https://api.telegram.org/bot$token/getUpdates", false, stream_context_create(['http'=>['timeout'=>8,'ignore_errors'=>true]]));
            $d = $r ? json_decode($r, true) : null;
            if (!$d) $pesan = 'Tidak bisa menghubungi Telegram. Cek internet, coba jaringan lain.';
            elseif (empty($d['ok'])) $pesan = 'Token ditolak Telegram. Salin ulang dari BotFather.';
            else {
                foreach ($d['result'] as $u) if (isset($u['message']['chat']['id'])) $chat = (string)$u['message']['chat']['id'];
                if ($chat === '') $pesan = 'Belum ada pesan. Kirim "halo" ke bot-mu, lalu klik lagi.';
            }
        }
        if (!$pesan && !preg_match('/^-?\d+$/', $chat)) $pesan = 'Chat ID harus angka.';
        if (!$pesan) {
            q("REPLACE INTO settings VALUES('tg_token',?),('tg_chat',?)", [$token, $chat]);
            $pesan = notif('Tes notifikasi Frida Store berhasil.') ? 'Tersimpan. Cek Telegram-mu.' : 'Tersimpan, tapi pesan tes gagal dikirim.';
        }
    }
    if ($aksi === 'qris_teks') {
        $t = trim($_POST['teks']);
        if ($t === '' ) { q("DELETE FROM settings WHERE nama='qris_teks'"); $pesan = 'Kembali memakai gambar QRIS.'; }
        elseif (strlen($t) <= 600 && qris_valid($t)) { q("REPLACE INTO settings VALUES('qris_teks',?)", [$t]); $pesan = 'QRIS dinamis aktif.'; }
        else $pesan = 'Teks QRIS tidak valid atau terlalu panjang.';
    }
    if ($aksi === 'toko') {
        $wa = preg_replace('/[\s-]/', '', $_POST['wa']); $info = trim($_POST['info']);
        if ($wa !== '' && !preg_match('/^(\+?62|0)8[0-9]{7,11}$/', $wa)) $pesan = 'Nomor WA salah. Awali 08 atau 628.';
        elseif (strlen($info) > 500) $pesan = 'Gagal: info terlalu panjang, maksimal 500 karakter.';
        else q("REPLACE INTO settings VALUES('wa_toko',?),('info',?)", [$wa, $info]);
    }
    if ($aksi === 'sandi') {
        if (!password_verify($_POST['lama'], $hash)) { sleep(2); $pesan = 'Password lama salah.'; }
        elseif (strlen($_POST['baru']) < 8) $pesan = 'Gagal: password baru minimal 8 karakter.';
        else { q("REPLACE INTO settings VALUES('admin',?)", [password_hash($_POST['baru'], PASSWORD_DEFAULT)]); session_regenerate_id(true); $pesan = 'Password diganti.'; }
    }
    if ($aksi === 'qris') {
        $f = $_FILES['qris'] ?? null; $pesan = 'Upload gagal. Pakai JPG atau PNG, maksimal 2 MB.';
        if ($f && $f['error'] === 0 && $f['size'] <= 2097152) {
            $ext = ['image/jpeg'=>'jpg','image/png'=>'png'][mime_content_type($f['tmp_name'])] ?? null;
            if ($ext && move_uploaded_file($f['tmp_name'], "../uploads/qris.$ext")) {
                q("REPLACE INTO settings VALUES('qris',?)", ["uploads/qris.$ext"]); $pesan = 'QRIS diganti.';
            }
        }
    }
    $_SESSION['pesan'] = $pesan; if ($aksi === 'status') { header('Location: index.php?' . $_SERVER['QUERY_STRING']); exit; }
    if ($aksi === 'paket' || $aksi === 'hapus') { header('Location: index.php?' . http_build_query(array_diff_key($_GET, ['edit'=>1]))); exit; }
    header('Location: index.php?tab=' . (['status'=>'pesanan','paket'=>'produk','ps'=>'atur','qris'=>'atur','toko'=>'atur','sandi'=>'atur','qris_teks'=>'atur','tele'=>'atur'][$aksi] ?? 'ringkasan')); exit;
}
$r = q("SELECT COUNT(*) n, COALESCE(SUM(IF(status IN('dibayar','diproses','terkirim'),total,0)),0) uang, COALESCE(SUM(status='dicek'),0) cek FROM orders WHERE DATE(created_at)=CURDATE()")->fetch();
$urutan = ['baru'=>['Terbaru','o.id DESC'],'lama'=>['Terlama','o.id ASC'],'mahal'=>['Total terbesar','o.total DESC, o.id DESC'],'murah'=>['Total terkecil','o.total ASC, o.id DESC']];
$sort = (string)($_GET['sort'] ?? ''); if (!isset($urutan[$sort])) $sort = 'baru';
$filter = (string)($_GET['status'] ?? ''); $cari = trim((string)($_GET['q'] ?? ''));
$where = '1'; $par = [];
if (in_array($filter, ['menunggu','dicek','dibayar','diproses','terkirim','batal'])) { $where .= ' AND o.status=?'; $par[] = $filter; } else $filter = '';
if ($cari !== '') { $where .= ' AND (o.kode LIKE ? OR o.username LIKE ?)'; $par[] = "%$cari%"; $par[] = "%$cari%"; }
$jumlah = q("SELECT COUNT(*) FROM orders o WHERE $where", $par)->fetchColumn();
$maks = max(1, (int)ceil($jumlah / 10)); $hal = min($maks, max(1, (int)($_GET['hal'] ?? 1))); $mulai = ($hal - 1) * 10;
$orders = q("SELECT o.*,p.robux,p.nama,p.game FROM orders o JOIN packages p ON p.id=o.package_id WHERE $where ORDER BY {$urutan[$sort][1]} LIMIT 10 OFFSET $mulai", $par)->fetchAll();
function link_hal($n) { return '?' . e(http_build_query(array_merge($_GET, ['tab'=>'pesanan','hal'=>$n]))); }
$ps = q("SELECT nilai FROM settings WHERE nama='ps'")->fetchColumn() ?: '[tempel link private server]';
atas('Admin', '../'); ?>
<?php if (!empty($_SESSION['pesan'])): ?><p class="toast"><?= e($_SESSION['pesan']) ?></p><?php unset($_SESSION['pesan']); endif ?>
<?php $menu = ['ringkasan'=>'Ringkasan','pesanan'=>'Pesanan','produk'=>'Produk','atur'=>'Pengaturan'];
$tab = isset($menu[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'ringkasan'; ?>
<button type="button" class="aksi" id="bunyi" data-terakhir="<?= (int)q('SELECT MAX(id) FROM orders')->fetchColumn() ?>">Aktifkan bunyi notifikasi</button>
<nav class="tab"><?php foreach ($menu as $k=>$l): ?><a href="?tab=<?= $k ?>" class="<?= $k === $tab ? 'aktif' : '' ?>"><?= $l ?></a><?php endforeach ?></nav>
<?php if ($tab === 'ringkasan'): ?><h1>Ringkasan hari ini</h1>
<div class="grid"><div class="card">Pesanan hari ini<b><?= $r['n'] ?></b></div><div class="card">Pendapatan<b><?= rp($r['uang']) ?></b></div><div class="card">Perlu dicek<b><?= $r['cek'] ?></b></div></div>
<?php foreach (['Per hari (30 terakhir)'=>['%d/%m/%Y',30], 'Per bulan'=>['%m/%Y',12]] as $judulRekap=>[$fmt,$batas]):
  $rekap = q("SELECT DATE_FORMAT(created_at,?) waktu, COUNT(*) n, SUM(total) uang FROM orders WHERE status IN('dibayar','diproses','terkirim') GROUP BY waktu ORDER BY MAX(created_at) DESC LIMIT $batas", [$fmt])->fetchAll(); ?>
<h2><?= $judulRekap ?></h2><div class="card rekap"><?php if (!$rekap) echo 'Belum ada penjualan.'; foreach ($rekap as $x): ?><p><span><?= e($x['waktu']) ?></span><span><?= $x['n'] ?> pesanan</span><b><?= rp($x['uang']) ?></b></p><?php endforeach ?></div>
<?php endforeach ?>
<?php elseif ($tab === 'pesanan'): ?><h1>Pesanan</h1><form class="alat"><input type="hidden" name="tab" value="pesanan"><input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari kode atau username">
<select name="status" data-kirim><option value="">Semua status</option><?php foreach (['menunggu','dicek','dibayar','diproses','terkirim','batal'] as $s): ?><option <?= $s === $filter ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select>
<select name="sort" data-kirim><?php foreach ($urutan as $k=>$u): ?><option value="<?= $k ?>" <?= $k === $sort ? 'selected' : '' ?>><?= $u[0] ?></option><?php endforeach ?></select></form>
<div class="tabel"><table><tr><th>Kode</th><th>Username</th><th>Produk</th><th>Total</th><th>Status</th><th>Ubah</th></tr>
<?php foreach ($orders as $o): ?><tr data-cari="<?= e(strtolower("{$o['kode']} {$o['username']} {$o['status']}")) ?>">
<td data-label="Kode"><?= e($o['kode']) ?></td><td data-label="Username"><?= e($o['username']) ?></td><td data-label="Produk"><?= e(judul($o)) ?></td><td data-label="Total"><?= rp($o['total']) ?></td><td data-label="Status"><span class="tag"><?= $o['status'] ?></span></td><td>
<?php if (in_array($o['status'], ['dibayar','diproses']) && $o['whatsapp']):
  $no = preg_replace('/^0/', '62', preg_replace('/\D/', '', $o['whatsapp']));
  $teks = "Halo {$o['username']}, pembayaran pesanan {$o['kode']} (" . judul($o) . ") sudah kami terima. " . ($o['game'] ? "Silakan join private server ini: $ps . Kabari kami kalau sudah masuk ya." : "Robux akan segera kami proses."); ?>
<a class="aksi wa" target="_blank" rel="noopener" href="https://wa.me/<?= e($no) ?>?text=<?= rawurlencode($teks) ?>">Chat WA</a><?php endif ?>
<?php $label = ['dibayar'=>'Tandai dibayar','diproses'=>'Proses','terkirim'=>'Sudah dikirim','batal'=>'Batalkan'];
foreach (ATURAN[$o['status']] ?? [] as $t): ?><form method="post" data-yakin="<?= e($label[$t]) ?> pesanan <?= e($o['kode']) ?>?"><?= csrf() ?><input type="hidden" name="aksi" value="status"><input type="hidden" name="id" value="<?= $o['id'] ?>"><button class="aksi <?= $t === 'batal' ? 'bahaya' : '' ?>" name="status" value="<?= $t ?>"><?= $label[$t] ?></button></form><?php endforeach ?></td></tr><?php endforeach ?></table></div>
<?php if (!$orders): ?><p>Tidak ada pesanan yang cocok.</p><?php endif ?>
<div class="pager"><?php if ($hal > 1): ?><a href="<?= link_hal($hal-1) ?>">‹ Sebelumnya</a><?php endif ?><span>Halaman <?= $hal ?> dari <?= $maks ?></span><?php if ($hal < $maks): ?><a href="<?= link_hal($hal+1) ?>">Berikutnya ›</a><?php endif ?></div>
<?php elseif ($tab === 'produk'):
$kembali = '?' . http_build_query(array_merge(array_diff_key($_GET, ['edit'=>1]), ['tab'=>'produk']));
$edit = (string)($_GET['edit'] ?? ''); $p = null;
if ($edit === 'baru') $p = ['id'=>'','nama'=>'','robux'=>0,'harga'=>'','stok'=>0,'aktif'=>1,'game'=>'','gambar'=>''];
elseif ($edit !== '') $p = q('SELECT * FROM packages WHERE id=?', [(int)$edit])->fetch();
if ($p): ?><h1><?= $p['id'] ? 'Edit produk' : 'Tambah produk' ?></h1>
<form class="card sempit" method="post" enctype="multipart/form-data"><?= csrf() ?><input type="hidden" name="aksi" value="paket"><input type="hidden" name="stok_lama" value="<?= (int)$p['stok'] ?>"><input type="hidden" name="id" value="<?= $p['id'] ?>">
<label>Nama<input name="nama" required maxlength="60" value="<?= e($p['nama']) ?>"></label>
<label>Nama game (kosongkan untuk Robux)<input name="game" maxlength="40" value="<?= e($p['game']) ?>"></label>
<?php if ($p['gambar']): ?><img class="mini" src="../<?= e($p['gambar']) ?>" alt="Gambar saat ini"><?php endif ?>
<label>Gambar (maksimal 2 MB)<input type="file" name="gambar" accept="image/png,image/jpeg,image/webp"></label>
<?php foreach (['robux'=>['Robux (item: isi 0)',0],'harga'=>['Harga (Rp)',1000],'stok'=>['Stok',0]] as $k=>[$l,$min]): ?><label><?= $l ?><input type="number" name="<?= $k ?>" required min="<?= $min ?>" value="<?= $p[$k] ?>"></label><?php endforeach ?>
<label class="cek"><input type="checkbox" name="aktif" <?= $p['aktif'] ? 'checked' : '' ?>> Tampilkan di toko</label>
<button class="btn">Simpan</button><p><a href="<?= e($kembali) ?>">Batal</a></p></form>
<?php else:
$kata = trim((string)($_GET['q'] ?? '')); $jenis = (string)($_GET['jenis'] ?? '');
$w = '1'; $par = [];
if ($kata !== '') { $w .= ' AND (nama LIKE ? OR game LIKE ? OR robux LIKE ?)'; $par = ["%$kata%", "%$kata%", "%$kata%"]; }
if ($jenis === 'robux') $w .= " AND game=''";
elseif ($jenis === 'item') $w .= " AND game<>''";
elseif ($jenis === 'sembunyi') $w .= ' AND aktif=0';
$n = q("SELECT COUNT(*) FROM packages WHERE $w", $par)->fetchColumn();
$akhir = max(1, (int)ceil($n / 10)); $h = min($akhir, max(1, (int)($_GET['hal'] ?? 1))); $awal = ($h - 1) * 10;
$daftar = q("SELECT * FROM packages WHERE $w ORDER BY game<>'', robux, nama, id LIMIT 10 OFFSET $awal", $par)->fetchAll();
$url = fn($x) => e('?' . http_build_query(array_merge($_GET, ['tab'=>'produk'], $x))); ?>
<h1>Produk</h1><p><a class="aksi wa" href="<?= $url(['edit'=>'baru']) ?>">+ Tambah produk</a></p>
<form class="alat"><input type="hidden" name="tab" value="produk"><input type="search" name="q" value="<?= e($kata) ?>" placeholder="Cari nama, game, atau Robux">
<select name="jenis" data-kirim><?php foreach ([''=>'Semua produk','robux'=>'Robux','item'=>'Item game','sembunyi'=>'Disembunyikan'] as $k=>$l): ?><option value="<?= $k ?>" <?= $k === $jenis ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select><button class="aksi">Cari</button></form>
<div class="tabel"><table><tr><th>Gambar</th><th>Produk</th><th>Jenis</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr>
<?php foreach ($daftar as $p): ?><tr>
<td data-label="Gambar"><?php if ($p['gambar']): ?><img class="mini" src="../<?= e($p['gambar']) ?>" alt=""><?php else: ?>-<?php endif ?></td>
<td data-label="Produk"><?= e(judul($p)) ?></td><td data-label="Jenis"><?= e($p['game'] ?: 'Robux') ?></td><td data-label="Harga"><?= rp($p['harga']) ?></td><td data-label="Stok"><?= (int)$p['stok'] ?></td>
<td data-label="Status"><span class="tag"><?= $p['aktif'] ? 'Tampil' : 'Disembunyikan' ?></span></td>
<td><a class="aksi" href="<?= $url(['edit'=>$p['id']]) ?>">Edit</a>
<form method="post" data-yakin="Hapus <?= e(judul($p)) ?>? Tindakan ini tidak bisa dibatalkan."><?= csrf() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="aksi bahaya">Hapus</button></form></td></tr><?php endforeach ?></table></div>
<?php if (!$daftar): ?><p>Tidak ada produk yang cocok.</p><?php endif ?>
<div class="pager"><?php if ($h > 1): ?><a href="<?= $url(['hal'=>$h-1]) ?>">‹</a><?php endif ?>
<?php for ($i = 1; $i <= $akhir; $i++): ?><a href="<?= $url(['hal'=>$i]) ?>" class="<?= $i === $h ? 'kini' : '' ?>"><?= $i ?></a><?php endfor ?>
<?php if ($h < $akhir): ?><a href="<?= $url(['hal'=>$h+1]) ?>">›</a><?php endif ?></div>
<?php endif ?>

<?php elseif ($tab === 'atur'): ?><div class="atur"><h1>Pengaturan</h1>
<h2>Info toko</h2><form class="card sempit" method="post"><?= csrf() ?><input type="hidden" name="aksi" value="toko">
<label>Nomor WA admin<input type="text" name="wa" inputmode="tel" value="<?= e(atur('wa_toko')) ?>" placeholder="08..."></label>
<label>Cara kirim, syarat, dan jam admin<textarea name="info" rows="5" maxlength="500"><?= e(atur('info')) ?></textarea></label><button class="btn">Simpan info</button></form><h2>Link private server</h2><form class="card sempit" method="post"><?= csrf() ?><input type="hidden" name="aksi" value="ps"><input type="text" name="ps" required value="<?= e(str_starts_with($ps,'http') ? $ps : '') ?>" placeholder="https://www.roblox.com/..."><button class="btn">Simpan link</button></form>
<h2>Notifikasi Telegram</h2><form class="card sempit" method="post"><?= csrf() ?><input type="hidden" name="aksi" value="tele">
<label>Token bot<input type="password" name="token" required autocomplete="off"></label><label>Chat ID (kosongkan, dicari otomatis)<input type="text" name="chat"></label><button class="btn">Simpan dan tes</button></form>
<h2>QRIS dinamis</h2><form class="card sempit" method="post"><?= csrf() ?><input type="hidden" name="aksi" value="qris_teks">
<label>Pilih gambar QRIS untuk dibaca<input type="file" id="baca-qris" accept="image/*"></label>
<label>Teks QRIS<input type="text" name="teks" id="teks-qris" value="<?= e(q("SELECT nilai FROM settings WHERE nama='qris_teks'")->fetchColumn() ?: '') ?>"></label><button class="btn">Simpan</button></form>
<script src="../assets/jsQR.js"></script>
<h2>QRIS gambar (cadangan)</h2><form class="card sempit" method="post" enctype="multipart/form-data"><?= csrf() ?><input type="hidden" name="aksi" value="qris"><input type="file" name="qris" accept="image/png,image/jpeg" required><button class="btn">Upload QRIS</button></form>
<h2>Ganti password</h2><form class="card sempit" method="post"><?= csrf() ?><input type="hidden" name="aksi" value="sandi">
<label>Password lama<input type="password" name="lama" required></label><label>Password baru (minimal 8 karakter)<input type="password" name="baru" required minlength="8"></label><button class="btn">Ganti password</button></form>
<form method="post"><?= csrf() ?><button class="link" name="aksi" value="logout">Keluar</button></form></div>
<?php endif ?>
<?php bawah();
