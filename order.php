<?php require 'config/db.php';
$p = q('SELECT * FROM packages WHERE id=? AND aktif=1 AND stok>0', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$p) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? ''); $wa = trim($_POST['whatsapp'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $user)) $err = 'Username 3-20 karakter: huruf, angka, atau garis bawah.';
    elseif (!preg_match('/^(\+?62|0)8[0-9]{7,11}$/', $wa)) $err = 'Nomor WhatsApp harus diawali 08 atau 628.';
    else {
        [$kode, $err] = buat_pesanan($p, $user, $wa);
        if ($kode) { notif("Pesanan baru $kode\n" . judul($p) . "\nUsername: $user\nBelum dibayar."); header("Location: status.php?kode=$kode"); exit; }
    }
}
atas('Pesan'); ?>
<form class="card sempit" method="post" data-confirm-user><?= csrf() ?>
<?php if ($p['gambar']): ?><img class="foto" src="<?= e($p['gambar']) ?>" alt=""><?php endif ?><h1><?= e(judul($p)) ?></h1><p class="harga"><?= rp($p['harga']) ?> + kode unik</p>
<?php if ($err): ?><p class="error"><?= e($err) ?></p><?php endif ?>
<?php if ($info = atur('info')): ?><p class="info"><?= nl2br(e($info)) ?></p><?php endif ?>
<label>Username Roblox<input name="username" required pattern="[A-Za-z0-9_]{3,20}" value="<?= e($_POST['username'] ?? '') ?>"></label>
<label>Nomor WhatsApp (admin menghubungimu di sini)<input name="whatsapp" type="tel" required pattern="(\+?62|0)8[0-9]{7,11}" value="<?= e($_POST['whatsapp'] ?? '') ?>"></label>
<p>Jangan pernah berikan password akunmu kepada siapa pun.</p>
<button class="btn">Lanjut bayar</button></form>
<?php bawah();
