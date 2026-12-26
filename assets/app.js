const semua = s => document.querySelectorAll(s);
function toast(teks) {
  const t = document.createElement('p'); t.className = 'toast'; t.textContent = teks;
  document.body.append(t); setTimeout(() => t.remove(), 2500);
}
// pesan sukses hilang sendiri, pesan gagal tetap ada sampai diklik
semua('p.toast').forEach(t => {
  t.onclick = () => t.remove();
  if (/^(Tersimpan\.|QRIS|Password diganti|Kembali)/.test(t.textContent)) setTimeout(() => t.remove(), 2500);
  else t.textContent += '  ✕';
});
// toko: cari + urutkan + halaman (8 produk per halaman)
const cari = document.getElementById('cari'), urut = document.getElementById('urut'), pager = document.getElementById('pager');
if (cari && pager) {
  const grid = document.querySelector('.grid'), asli = [...grid.children];
  let hal = 1;
  const tampil = () => {
    const k = cari.value.toLowerCase().trim();
    const list = [...asli];
    if (urut.value) list.sort((a, b) => (a.dataset.harga - b.dataset.harga) * (urut.value === 'murah' ? 1 : -1));
    grid.append(...list);
    const cocok = list.filter(el => el.dataset.cari.includes(k));
    const maks = Math.max(1, Math.ceil(cocok.length / 8));
    hal = Math.min(hal, maks);
    list.forEach(el => el.hidden = true);
    cocok.slice((hal - 1) * 8, hal * 8).forEach(el => el.hidden = false);
    pager.innerHTML = '';
    const tombol = (teks, n) => {
      const b = document.createElement('button'); b.textContent = teks; b.disabled = n < 1 || n > maks;
      b.onclick = () => { hal = n; tampil(); document.getElementById('paket').scrollIntoView({behavior: 'smooth'}); };
      return b;
    };
    const info = document.createElement('span'); info.textContent = cocok.length ? `${hal} / ${maks}` : 'Tidak ada yang cocok';
    pager.append(tombol('‹ Sebelumnya', hal - 1), info, tombol('Berikutnya ›', hal + 1));
  };
  cari.addEventListener('input', () => { hal = 1; tampil(); });
  urut.addEventListener('change', () => { hal = 1; tampil(); });
  tampil();
}
semua('[data-kirim]').forEach(el => el.addEventListener('change', () => el.form.submit()));
semua('[data-salin]').forEach(b => b.addEventListener('click', async () => {
  try { await navigator.clipboard.writeText(b.dataset.salin); toast('Tersalin'); }
  catch { toast('Salin manual: ' + b.dataset.salin); }
}));
// dialog konfirmasi buatan sendiri, pengganti confirm() bawaan browser
function yakin(form, pesan) {
  form.addEventListener('submit', e => {
    if (form.dataset.ok) return;
    e.preventDefault();
    const tombolAsal = e.submitter, d = document.createElement('dialog');
    d.innerHTML = '<p></p><div><button class="btn kuning">Kembali</button><button class="btn">Ya, lanjut</button></div>';
    d.querySelector('p').textContent = pesan();
    const [batal, ya] = d.querySelectorAll('button');
    batal.onclick = () => d.close();
    ya.onclick = () => { ya.disabled = true; form.dataset.ok = 1; form.requestSubmit(tombolAsal); d.close(); };
    d.onclose = () => d.remove();
    document.body.append(d); d.showModal();
  });
}
semua('[data-confirm-user]').forEach(f => yakin(f, () => `Kirim ke username "${f.username.value}"? Pastikan sudah benar.`));
semua('[data-yakin]').forEach(f => yakin(f, () => f.dataset.yakin));
// pratinjau gambar sebelum disimpan
semua('input[type=file]').forEach(i => i.addEventListener('change', () => {
  if (!i.files[0]) return;
  let img = i.nextElementSibling?.matches('img') ? i.nextElementSibling : null;
  if (!img) { img = document.createElement('img'); img.className = 'foto'; i.after(img); }
  img.src = URL.createObjectURL(i.files[0]);
}));
const timer = document.querySelector('[data-timer]');
if (timer) {
  const akhir = Date.now() + timer.dataset.timer * 1000;
  const jalan = () => {
    const s = Math.max(0, Math.round((akhir - Date.now()) / 1000));
    timer.textContent = `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
    if (!s) location.reload(); else setTimeout(jalan, 1000);
  };
  jalan();
}
if (document.querySelector('[data-refresh]')) setTimeout(() => location.reload(), 20000);

// splash sekali per kunjungan, hanya di beranda
const splash = document.getElementById('splash');
try {
  if (splash && document.querySelector('.hero') && !sessionStorage.splash) {
    sessionStorage.splash = 1; splash.style.display = 'flex';
    setTimeout(() => splash.remove(), 1500);
  }
} catch { splash?.remove(); }

semua('[data-game]').forEach(b => b.addEventListener('click', () => {
  semua('[data-game]').forEach(x => x.classList.toggle('aktif', x === b));
  const c = document.getElementById('cari'); c.value = b.dataset.game; c.dispatchEvent(new Event('input'));
}));

// notifikasi di halaman admin: cek pesanan tiap 15 detik
const bunyi = document.getElementById('bunyi');
if (bunyi) {
  let audio, terakhir = +bunyi.dataset.terakhir, cekLama = null;
  const judulAsli = document.title;
  const bip = () => {
    if (!audio) return;
    const o = audio.createOscillator(); o.frequency.value = 880; o.connect(audio.destination);
    o.start(); o.stop(audio.currentTime + 0.4);
  };
  bunyi.addEventListener('click', () => {
    audio = new AudioContext(); bip(); bunyi.textContent = 'Bunyi aktif';
    window.Notification?.requestPermission();
  });
  setInterval(async () => {
    try {
      const r = await fetch('notif.php'); if (!r.ok) return;
      const d = await r.json(), cek = +d.cek;
      document.title = cek ? `(${cek}) ${judulAsli}` : judulAsli;
      if (+d.terakhir > terakhir || (cekLama !== null && cek > cekLama)) {
        const teks = cek > cekLama ? 'Ada pembayaran yang perlu dicek' : 'Ada pesanan baru';
        bip(); toast(teks);
        if (window.Notification?.permission === 'granted') new Notification('Frida Store', {body: teks});
      }
      terakhir = +d.terakhir; cekLama = cek;
    } catch {}
  }, 15000);
}

// gambar QRIS dinamis di halaman bayar (script pustaka dimuat setelah app.js siap)
const kotak = document.getElementById('qr');
if (kotak && window.QRCode) {
  new QRCode(kotak, {text: kotak.dataset.qr, width: 512, height: 512, correctLevel: QRCode.CorrectLevel.M});
  document.getElementById('simpan-qr').onclick = () => {
    const asal = kotak.querySelector('canvas'), c = document.createElement('canvas');
    c.width = c.height = asal.width + 64;
    const g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.drawImage(asal, 32, 32);
    const a = document.createElement('a'); a.href = c.toDataURL(); a.download = 'qris-frida-store.png'; a.click();
  };
}
// admin: baca teks dari gambar QRIS
document.getElementById('baca-qris')?.addEventListener('change', async e => {
  try {
    const img = await createImageBitmap(e.target.files[0]);
    const c = document.createElement('canvas'); c.width = img.width; c.height = img.height;
    const g = c.getContext('2d'); g.drawImage(img, 0, 0);
    const hasil = jsQR(g.getImageData(0, 0, c.width, c.height).data, c.width, c.height);
    if (hasil) { document.getElementById('teks-qris').value = hasil.data; toast('QRIS terbaca, klik Simpan'); }
    else toast('QR tidak terbaca. Potong gambar di bagian QR saja.');
  } catch { toast('Gambar tidak bisa dibuka'); }
});

// ingat kode pesanan terakhir di browser pembeli
try {
  const k = document.querySelector('[data-kode]');
  if (k) localStorage.kode = k.dataset.kode;
  const p = document.getElementById('terakhir');
  if (p && localStorage.kode) {
    p.firstElementChild.href = 'status.php?kode=' + encodeURIComponent(localStorage.kode);
    p.firstElementChild.textContent = 'Lihat pesananmu: ' + localStorage.kode;
    p.hidden = false;
  }
} catch {}
