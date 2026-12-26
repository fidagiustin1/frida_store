# Frida Store

Toko online sederhana untuk Robux dan item game, dengan pembayaran QRIS dan panel admin. Dibuat dengan PHP native, MySQL, CSS, dan JavaScript.

## Fitur

**Pembeli**
- Cari, filter per game, urutkan harga, dan pindah halaman
- Pesan cukup dengan username dan nomor WhatsApp
- QRIS dinamis (nominal terisi otomatis) dan tombol Simpan QR
- Cek status pesanan dan chat admin

**Admin**
- Ringkasan dan rekap penjualan harian serta bulanan
- Kelola pesanan, produk, stok, dan gambar
- Chat WA pembeli dengan pesan otomatis
- Notifikasi Telegram dan bunyi di browser

## Cara menjalankan (XAMPP)

1. Salin folder proyek ke `C:\xampp\htdocs\frida_store`.
2. Start **Apache** dan **MySQL**.
3. Import `database.sql` lewat `http://localhost/phpmyadmin`.
4. Buka `http://localhost/frida_store/admin/`, lalu buat password admin.
5. Di **Pengaturan**, isi QRIS, info toko, link private server, dan Telegram.
6. Buka toko di `http://localhost/frida_store/`.

## Struktur

```
admin/     panel admin
assets/    CSS, JavaScript, pustaka QR (qrcodejs, jsQR)
config/    koneksi database dan fungsi utama
uploads/   gambar produk dan QRIS
```

Tes logika stok: `php tes.php`

## Catatan

- Pembayaran dicek manual lewat mutasi e-wallet.
- Proyek ini dibuat untuk belajar dan portofolio, dengan bantuan AI.
- Tidak berafiliasi dengan Roblox Corporation. Penjualan Robux atau item dengan uang asli di luar jalur resmi melanggar aturan Roblox.
