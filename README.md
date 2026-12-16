# MES Prototype — PT Warna Polimer Nusantara

Prototipe **Manufacturing Execution System (MES)** untuk demo ke PT Kasakata Kimia. Prototipe ini hanya mendemonstrasikan nilai tambah utama dari blueprint (`.desain/`), bukan sistem penuh:

1. **Dashboard live** — 4 mesin extruder (data dari simulator PLC, bukan mesin sungguhan).
2. **Keputusan Direksi (closed-loop)** — Direksi memilih tindakan + PIN, Supervisor mengonfirmasi, semua tercatat.
3. **Telusur Lot (traceability)** — dari produk jadi ke bahan baku, dan sebaliknya.
4. **Catatan Aktivitas (audit trail)** — tidak bisa diubah atau dihapus.

Batas prototipe dan rencana lengkap: [.desain/PLAN.md](.desain/PLAN.md).

## Kebutuhan

- PHP 8.4, Composer, Node.js 20+ dan npm
- MySQL 8 (mis. Laragon), database `db_kasakata`

## Instalasi (sekali saja)

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Edit `.env`:

- `DB_DATABASE=db_kasakata` (sesuaikan `DB_USERNAME` / `DB_PASSWORD`), lalu buat database kosong dengan nama itu di MySQL.
- Isi tiga kunci Reverb dengan teks acak apa saja, misalnya:
  `REVERB_APP_ID=123456`, `REVERB_APP_KEY=kuncirahasia1`, `REVERB_APP_SECRET=kuncirahasia2`

Lalu:

```bash
php artisan migrate:fresh --seed
npm run build
```

## Menjalankan demo

Buka **3 terminal** di folder proyek:

| Terminal | Perintah | Fungsi |
|---|---|---|
| 1 | `php artisan serve` | Aplikasi web di http://127.0.0.1:8000 |
| 2 | `php artisan reverb:start` | Server real-time (WebSocket, port 8080) |
| 3 | `php artisan mes:simulate-plc` | Simulator PLC: kirim suhu/tekanan tiap 2 detik |

Buka **http://127.0.0.1:8000** (tanpa login). Indikator "● REVERB LIVE STREAMING" di kanan atas menandakan koneksi real-time aktif. Untuk pengembangan tampilan, gunakan `npm run dev` sebagai ganti `npm run build`.

## Cara memakai aplikasi

### Layar utama
- **Kartu mesin** (atas): suhu, tekanan, hasil produksi, dan capaian target shift. Suhu merah berarti melewati batas aman 220°C.
- **Banner merah** di atas menunjukkan masalah yang perlu diputuskan.
- Di HP, menu bawah: **Dashboard / Keputusan / Telusur Lot**.

### Skenario demo (alur utama)
Saat awal ada dua masalah berbeda:

- **Masalah 1 — Warna produk tidak sesuai standar** (lot `FG-20261213-08`, selisih warna 2,4 dari batas 1,5)
- **Masalah 2 — Mesin terlalu panas** (LINE-02 di atas 220°C)

1. Di panel **Keputusan Direksi**, **Langkah 1**: pilih Masalah 1.
2. **Langkah 2**: pilih tindakan (yang bertanda DISARANKAN: "Tahan pengiriman produk"). Teks "Yang akan terjadi" menjelaskan efeknya. Catatan boleh diubah.
3. **Langkah 3**: masukkan **PIN `123456`**, lalu tekan **KIRIM PERINTAH KE SUPERVISOR**. PIN salah akan ditolak.
4. Muncul notifikasi "Alert WhatsApp terkirim ke Supervisor Shift 1". Kartu masalah berstatus **MENUNGGU KONFIRMASI SUPERVISOR**, dan panel otomatis pindah ke Masalah 2.
5. Untuk Masalah 2, pilih **Hentikan mesin sementara**, masukkan PIN, kirim.
6. Di **Layar Supervisor** (kanan), tekan **SAYA TERIMA & AKAN JALANKAN (ACKNOWLEDGE)** untuk tiap instruksi. Kartu masalah menjadi **SELESAI ✓**.
7. Efeknya: lot -08 terkunci (tidak boleh dikirim); LINE-02 berstatus **DOWN**, suhunya turun, lalu sekitar 8 detik kemudian mesin "dinyalakan kembali" oleh simulator dan otomatis **RUN** saat suhu sudah normal (status mengikuti data PLC, bukan tombol dashboard).
8. Semua kejadian muncul di **Catatan Aktivitas** (kanan-bawah; tidak bisa diubah atau dihapus).

Tombol **"Keputusan lain"** membuka keenam jenis tindakan: Tahan lot, Lepas lot, Setujui rework, Ubah prioritas, Hentikan lini, Setujui lembur.

### Telusur Lot
Di panel **Telusur Asal-Usul Lot**, ketik nomor lot lalu **Cari**, atau klik contoh:

- `FG-20261213-08` — lot **produk jadi**: lihat bahan baku apa yang dipakai.
- `PIG-R122-09` — lot **bahan baku**: lihat produk jadi mana yang memakainya dan mana yang masih boleh dikirim. Tombol **Tahan lot ini** langsung membuka formulir tahan lot.

## Reset demo

Hentikan simulator (Ctrl+C), lalu:

```bash
php artisan migrate:fresh --seed
php artisan mes:simulate-plc
```

Refresh browser. Data kembali ke awal (kedua masalah muncul lagi, PIN `123456`). Perintah ini menghapus seluruh isi database `db_kasakata`.

## Opsi simulator

```bash
php artisan mes:simulate-plc --interval=2 --restart-after=8 --speed=15
```

- `--interval` detik antar siaran data
- `--restart-after` detik dari mesin DOWN sampai "dinyalakan kembali"
- `--speed` percepatan penambahan hasil produksi agar progress bar terlihat bergerak
- `--once` satu siaran lalu berhenti

Jika Reverb tidak jalan, aplikasi tetap berfungsi tetapi data tidak bergerak live dan setiap perintah terasa sekitar 2 detik lebih lambat.

## Tes

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
```

## Bagian bawaan (starter)

Proyek ini dibangun di atas starter Laravel yang masih menyimpan panel admin lama (login, peran/izin, activity log, API v1, export) di bawah rute `/login` dan `/dashboard`. Halaman MES tidak memerlukan login karena hanya untuk demo.

## Catatan batas prototipe

Belum ada: login untuk MES, CRUD data master, PWA/tablet offline, koneksi PLC sungguhan (OPC UA), integrasi ERP, WhatsApp (GoWA) sungguhan, impor CSV, laporan OEE, dan modul PPIC. Alert WhatsApp hanya simulasi tampilan.
