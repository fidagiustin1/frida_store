<?php require 'config/db.php';
$kode = strtoupper(trim($_GET['kode'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ubah = q("UPDATE orders SET status='dicek', expired_at=NOW()+INTERVAL 12 HOUR WHERE kode=? AND status='menunggu' AND expired_at>NOW()", [$kode]);
    if ($ubah->rowCount()) { $n = q('SELECT total,username FROM orders WHERE kode=?', [$kode])->fetch();
        notif("CEK PEMBAYARAN $kode\n" . rp($n['total']) . " dari {$n['username']}\nCocokkan dengan mutasi GoPay."); }
    header('Location: status.php?kode=' . urlencode($kode)); exit;
}
$o = $kode ? q('SELECT o.*,p.robux,p.nama,p.game,TIMESTAMPDIFF(SECOND,NOW(),o.expired_at) sisa FROM orders o JOIN packages p ON p.id=o.package_id WHERE kode=?', [$kode])->fetch() : null;
$qris = q("SELECT nilai FROM settings WHERE nama='qris'")->fetchColumn();
$teks = q("SELECT nilai FROM settings WHERE nama='qris_teks'")->fetchColumn();
atas('Pesanan'); ?>
<form class="card sempit cari"><label>Kode pesanan<input name="kode" value="<?= e($kode) ?>" placeholder="FRD-XXXXXXXX" required></label><button class="btn">Cek</button></form>
<?php if ($kode && !$o) echo '<p class="error sempit">Pesanan tidak ditemukan. Periksa lagi kodenya.</p>';
if ($o): ?>
<section class="card sempit">
<h2 data-kode="<?= e($o['kode']) ?>"><?= e($o['kode']) ?></h2>
<?php if ($wa = link_admin("Halo admin, saya mau tanya pesanan {$o['kode']}.")): ?><p><a class="aksi wa" target="_blank" rel="noopener" href="<?= e($wa) ?>">Chat admin soal pesanan ini</a></p><?php endif ?><button class="link" data-salin="<?= e($o['kode']) ?>">Salin kode (simpan baik-baik)</button>
<p><?= e(judul($o)) ?> untuk <b><?= e($o['username']) ?></b></p>
<?php if ($o['status'] === 'menunggu' && $o['sisa'] > 0): ?>
  <?php if ($teks): ?><div id="qr" data-qr="<?= e(qris_nominal($teks, $o['total'])) ?>"></div>
  <button type="button" class="aksi" id="simpan-qr">Simpan QR</button>
  <p>Nominal terisi otomatis. Di HP ini: simpan QR, buka e-wallet, lalu scan dari galeri.</p><p class="total"><?= rp($o['total']) ?></p>
  <p>Sisa waktu <b data-timer="<?= (int)$o['sisa'] ?>"></b></p>
  <form method="post"><?= csrf() ?><button class="btn kuning">Saya sudah bayar</button></form>
  <script src="assets/qrcode.min.js"></script>
  <?php elseif ($qris): ?><img class="qris" src="<?= e($qris) ?>?v=<?= @filemtime($qris) ?>" alt="QRIS Frida Store">
  <p>Bayar tepat sebesar</p><p class="total"><?= rp($o['total']) ?></p><button class="link" data-salin="<?= $o['total'] ?>">Salin nominal</button>
  <p>Sisa waktu <b data-timer="<?= (int)$o['sisa'] ?>"></b></p>
  <form method="post"><?= csrf() ?><button class="btn kuning">Saya sudah bayar</button></form>
  <?php else: ?><p class="error">QRIS belum dipasang. Hubungi admin.</p><?php endif ?>
<?php elseif ($o['status'] === 'menunggu'): ?><p class="error">Waktu bayar habis. Buat pesanan baru. Kalau sudah terlanjur bayar, hubungi admin.</p>
<?php elseif ($o['status'] === 'batal'): ?><p class="error">Pesanan dibatalkan atau waktunya habis. Kalau sudah membayar, hubungi admin.</p>
<?php else: $langkah = ['dicek'=>'Pembayaran sedang dicek','dibayar'=>'Pembayaran diterima','diproses'=>$o['game'] ? 'Admin menghubungimu lewat WhatsApp' : 'Robux sedang diproses','terkirim'=>$o['game'] ? 'Item sudah diserahkan' : 'Robux terkirim'];
  $posisi = array_search($o['status'], array_keys($langkah)); ?>
  <ol class="langkah" data-refresh><?php $i = 0; foreach ($langkah as $l): ?><li class="<?= $i++ <= $posisi ? 'sudah' : '' ?>"><?= $l ?></li><?php endforeach ?></ol>
<?php endif ?>
</section>
<?php endif; bawah();
