<?php require 'config/db.php'; atas('Beranda'); $paket = q('SELECT * FROM packages WHERE aktif=1 ORDER BY robux')->fetchAll(); ?>
<section class="hero"><div><h1>Roblox item needed satset</h1><p>Pilih paket, isi username, bayar pakai QRIS.</p><a class="btn kuning" href="#paket">Lihat paket</a></div>
<img class="karakter" src="Karakter.png" alt="Karakter"></section>
<p id="terakhir" hidden><a class="aksi wa">Lihat pesananmu</a></p>
<h2 id="paket">Pilih produk</h2>
<div class="chip"><button data-game="">Semua</button><button data-game="robux">Robux</button>
<?php foreach (array_unique(array_filter(array_column($paket,'game'))) as $g): ?><button data-game="<?= e(strtolower($g)) ?>"><?= e($g) ?></button><?php endforeach ?></div>
<input id="cari" type="search" placeholder="Cari item atau jumlah Robux">
<select id="urut"><option value="">Urutan biasa</option><option value="murah">Harga termurah</option><option value="mahal">Harga termahal</option></select>
<div class="grid">
<?php foreach ($paket as $p): ?>
  <article class="card paket" data-harga="<?= (int)$p['harga'] ?>" data-cari="<?= e(strtolower(judul($p).' '.$p['robux'].' '.$p['nama'].' '.($p['game'] ?: 'robux'))) ?>">
    <?php if ($p['gambar']): ?><img class="foto" src="<?= e($p['gambar']) ?>" alt="<?= e(judul($p)) ?>"><?php else: ?><div class="koin"><?= $p['game'] ? e(substr($p['nama'],0,1)) : 'R$' ?></div><?php endif ?>
    <h3><?= e(judul($p)) ?></h3><p><?= e($p['game'] ?: $p['nama']) ?></p><b><?= rp($p['harga']) ?></b>
    <?php if ($p['stok'] > 0): ?><a class="btn" href="order.php?id=<?= $p['id'] ?>">Beli</a><?php else: ?><span class="btn mati">Stok habis</span><?php endif ?>
  </article>
<?php endforeach ?>
</div>
<div class="pager" id="pager"></div>
<?php bawah();
