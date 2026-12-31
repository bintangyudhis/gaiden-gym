# Gaiden Gym

Sistem manajemen gym dan website gym dalam satu aplikasi Laravel.
Pemilik gym mengelola paket membership, member, membership aktif,
trainer, jadwal kelas, booking kelas, check-in, invoice dan
pembayaran, serta pertanyaan calon member (enquiry) dari satu panel
admin. Pengunjung melihat paket, jadwal kelas, dan trainer di halaman
depan lalu bisa mengirim pertanyaan tanpa membuat akun.

Referensi pola fitur dan tata letak: lubusIN/gymie
(https://github.com/lubusIN/gymie), lisensi MIT, diverifikasi live
20 Desember 2026. Gaiden Gym dibangun dari nol mengikuti pola modul
referensi itu, bukan fork dan bukan clone. Nama gym, member, harga,
dan jadwal contoh di seeder adalah data fiktif dan wajib diganti.

## Cara kerja bisnisnya

1. Calon member melihat paket dan jadwal di halaman depan, lalu
   mengirim enquiry berisi nama, nomor WhatsApp, dan paket yang
   diminati.
2. Admin menghubungi calon member, mendaftarkannya sebagai member,
   lalu mengaktifkan membership dari paket yang dipilih. Sistem
   membuat invoice otomatis dengan nomor urut per bulan.
3. Member membayar tunai, transfer, QRIS, atau kartu di kasir, boleh
   dicicil. Setiap pembayaran tercatat sebagai transaksi sendiri di
   menu Pembayaran, invoice menampilkan sisa bayar, dan invoice
   otomatis lunas begitu cicilan menutup penuh. Member juga bisa
   membayar online lewat Midtrans Snap dari aplikasi, dan invoice
   lunas sesudah notifikasi resmi Midtrans terverifikasi masuk.
4. Member yang membership-nya aktif bisa check-in saat datang dan
   booking kelas sesuai jadwal mingguan selama kapasitas belum penuh.
5. Membership yang lewat tanggal akhir ditandai berakhir otomatis
   oleh perintah terjadwal harian. Perpanjangan dimulai sesudah masa
   lama berakhir, jadi hari yang sudah dibayar tidak hilang.

## Cara kerja websitenya

- Halaman depan `/` menampilkan paket aktif, jadwal kelas mingguan,
  trainer aktif, dan formulir enquiry. Formulir dibatasi 10 kiriman
  per menit per alamat IP untuk menahan spam.
- Panel admin `/admin` memakai Filament. Hanya akun berperan admin
  atau staff yang bisa masuk. Member biasa tidak bisa membuka panel.
  Staff mengerjakan operasional harian, tetapi menghapus data dan
  menulis invoice, kupon, serta paket hanya bisa admin.
- API JSON di `/api/v1` memakai token Sanctum yang berlaku 30 hari.
  Login ulang di perangkat yang sama mencabut token lamanya. Paket
  dan jadwal kelas bisa dibaca publik, data member dan check-in
  wajib token.
- Perintah `gym:cek-membership` berjalan terjadwal tiap hari pukul
  01.00 untuk menandai membership yang sudah berakhir.
- Tiap member punya kode kartu GG-000001 dan seterusnya. Staff di
  meja depan bisa check-in member memakai kode itu lewat API.
- Membership bisa dibekukan dari panel, misalnya member cedera.
  Saat dicairkan lagi, tanggal akhir digeser sejumlah hari selama
  dibekukan, jadi hari berbayar tidak hilang. Selama dibekukan,
  member tidak bisa check-in dan booking karena membership-nya
  tidak berstatus aktif.
- Enquiry bisa diubah jadi member dari panel dengan tombol Jadikan
  member. Email yang sudah terdaftar tidak dibuat dua kali.
- Booking kelas yang sudah berjalan ditandai Hadir atau Tidak
  hadir dari panel.
- Perintah `gym:pengingat-membership` terjadwal tiap hari pukul
  08.00 menampilkan member yang membership-nya berakhir dalam 7
  hari, lengkap dengan nomor telepon, untuk dihubungi admin.
  Sesudah menghubungi mereka, jalankan lagi dengan `--catat` supaya
  hari itu mereka tidak muncul lagi. Pengiriman WhatsApp otomatis
  belum terhubung, catatan pengingat ini yang mencegah kirim dobel
  saat gateway nanti disambung.
- Kupon promo dibuat di panel menu Kupon Promo: kode, diskon
  persen, masa berlaku, dan kuota. Aktivasi membership dengan
  kupon membuat invoice seharga sesudah diskon dan kuota kupon
  berkurang. Kupon kedaluwarsa atau kuotanya habis ditolak.
  Seeder demo membuat kupon contoh COBA10.
- Kelas yang penuh bisa dimasuki daftar tunggu lewat API dengan
  `waitlist: true`. Begitu ada booking yang dibatalkan, antrean
  paling depan otomatis naik jadi terdaftar. Staff juga bisa
  menaikkan antrean manual dari panel Booking Kelas.
- Laporan pemilik: `php artisan gym:laporan` untuk bulan ini atau
  `php artisan gym:laporan --bulan=2026-12` untuk bulan tertentu.
  Isinya pendapatan lunas per metode pembayaran, tunggakan, member
  baru, check-in, dan tingkat kehadiran kelas.
- Ekspor pembukuan: `php artisan gym:ekspor-invoice --bulan=2026-12`
  menulis CSV ke `storage/app`, atau tentukan `--file=path.csv`.
- Invoice yang belum dibayar dan sudah lewat jatuh tempo ditandai
  Lewat jatuh tempo di panel, lengkap dengan jumlah hari terlambat
  dan filternya. Daftar untuk ditagih: `php artisan gym:tunggakan`,
  atau `php artisan gym:tunggakan --hari=7` untuk yang terlambat
  minimal 7 hari. Laporan bulanan dan statistik panel ikut
  menampilkan totalnya.
- Catat pembayaran manual atau cicilan dari terminal:
  `php artisan gym:catat-pembayaran INV-202612-0001 100000 --metode=tunai`.
  Pembayaran melebihi sisa invoice ditolak, referensi yang sama
  tidak tercatat dua kali, dan pengembalian pembayaran membuka
  invoice lunas jadi belum dibayar lagi.
- Setiap pembayaran terkonfirmasi mengantrekan bukti bayar ke antrean
  notifikasi, yang dikirim otomatis tiap lima menit ke WhatsApp atau
  email. Lihat antreannya di panel Antrean Notifikasi atau dengan
  `php artisan gym:antrean-notifikasi`.
- Pengukuran badan member dicatat di panel menu Pengukuran Badan
  atau lewat API member: berat, tinggi, lemak tubuh, massa otot,
  dan lingkar pinggang. Satu catatan per hari, mencatat lagi di
  hari yang sama berarti mengoreksi. BMI dan labelnya dihitung
  otomatis dari berat dan tinggi. Progres satu member dari
  terminal: `php artisan gym:progres-member GG-000001`.
- Sesi personal training dibooking member lewat API atau dibuat
  admin di panel menu Sesi Personal Training. Jadwal trainer dan
  jadwal member tidak boleh bentrok dengan sesi lain yang masih
  terjadwal. Sesudah sesi berjalan, admin menandainya Selesai
  atau Tidak hadir dari panel. Jadwal satu hari:
  `php artisan gym:jadwal-pt`, pengingat sesi besok berjalan
  terjadwal tiap hari pukul 08.05 dan bisa dicek manual dengan
  `php artisan gym:pengingat-pt`.
- Alat gym dicatat di panel menu Alat Gym: kode, kategori, jumlah,
  lokasi, status siap pakai, sedang dirawat, rusak, atau tidak
  dipakai lagi, plus interval perawatan dalam hari. Panel menandai
  merah alat yang perawatannya jatuh tempo. Daftar yang perlu
  dirawat: `php artisan gym:perawatan-alat` atau
  `php artisan gym:perawatan-alat --hari=30`, dan pengecekan ini
  terjadwal tiap Senin pukul 07.30. Tombol Mulai rawat, Selesai
  rawat, dan Tandai rusak ada di tabel panel. Selesai rawat
  mencatat tanggal perawatan hari itu dan alat siap dipakai lagi.
- Hari libur gym ditetapkan di panel menu Hari Libur atau dari
  terminal: `php artisan gym:hari-libur --tambah=2027-01-01
  --nama="Tahun baru"`. Booking kelas dan sesi personal training
  pada tanggal itu otomatis dibatalkan, dan check-in, booking
  kelas, serta booking sesi baru pada tanggal libur ditolak dengan
  alasan liburnya. Lihat libur mendatang dengan
  `php artisan gym:hari-libur`. Membatalkan hari libur tidak
  menghidupkan lagi booking yang sudah dibatalkan, member perlu
  booking ulang.

## Instalasi

Syarat: PHP 8.3 atau lebih baru dengan ekstensi intl, mbstring, gd,
zip, xml, sqlite3, Composer, Node.js untuk build aset panel.

```bash
git clone https://github.com/bintangyudhis/gaiden-gym.git
cd gaiden-gym
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install --ignore-scripts
npm run build
php artisan serve
```

Buka http://localhost:8000 untuk halaman depan dan
http://localhost:8000/admin untuk panel.

Akun demo dari seeder, wajib diganti sebelum dipakai sungguhan:

- Admin: admin@gaidengym.test, kata sandi `password`
- Staff: staff@gaidengym.test, kata sandi `password`
- Member: member@gaidengym.test, kata sandi `password`

Untuk database MySQL atau PostgreSQL, ubah `DB_CONNECTION` dan
kredensialnya di `.env`, lalu jalankan `php artisan migrate --seed`
lagi. File `.env` tidak boleh di-commit.

## Menjalankan tes

```bash
php artisan test
```

Tes memakai database SQLite sementara dan tidak menyentuh data demo.

## API

Login untuk mendapat token:

```bash
curl -X POST http://localhost:8000/api/v1/auth/token \
  -H "Content-Type: application/json" \
  -d '{"email":"member@gaidengym.test","password":"password"}'
```

Endpoint:

- `GET /api/v1/packages` daftar paket aktif, publik.
- `GET /api/v1/classes` jadwal kelas aktif, publik.
- `GET /api/v1/me` profil dan membership aktif, wajib token.
- `POST /api/v1/check-in` check-in member, wajib token.
- `POST /api/v1/check-out` check-out member, wajib token.
- `DELETE /api/v1/auth/token` cabut token yang sedang dipakai.
- `GET /api/v1/me/invoices` riwayat invoice member, wajib token.
  Tiap invoice membawa `status_label`, `is_overdue`, `days_overdue`,
  `paid_amount`, dan `balance` sisa bayar.
- `GET /api/v1/me/payments` riwayat pembayaran member, wajib token.
- `GET /api/v1/me/check-ins` riwayat check-in member, wajib token.
- `GET /api/v1/bookings` booking kelas mendatang milik member.
- `POST /api/v1/bookings` booking kelas, isi `gym_class_id` dan
  `booking_date` format YYYY-MM-DD.
- `DELETE /api/v1/bookings/{id}` batalkan booking milik sendiri.
- `POST /api/v1/check-in/kode` check-in meja depan memakai kode
  member seperti GG-000001, hanya token admin atau staff.
- `GET /api/v1/classes` juga menampilkan `next_session_date` dan
  `seats_left` sisa kursi sesi berikutnya.
- `POST /api/v1/coupons/check` cek kode kupon untuk satu paket,
  isi `code` dan `membership_package_id`, wajib token. Balasannya
  harga paket dan harga sesudah diskon, tanpa mencatat pemakaian.
- `POST /api/v1/bookings` menerima `waitlist: true` untuk masuk
  daftar tunggu saat kelas penuh. Balasan dan daftar booking
  menampilkan `waitlist_position` urutan antrean.
- `GET /api/v1/trainers` daftar trainer aktif, publik, untuk
  dipilih saat booking sesi personal training.
- `GET /api/v1/me/measurements` riwayat pengukuran badan member
  plus ringkasan `progress` perubahan berat dan BMI.
- `POST /api/v1/me/measurements` catat pengukuran, wajib
  `weight_kg`, sisanya opsional. Tanggal masa depan dan nilai di
  luar batas wajar ditolak.
- `DELETE /api/v1/me/measurements/{id}` hapus pengukuran sendiri.
- `GET /api/v1/me/pt-sessions` sesi personal training member.
- `POST /api/v1/me/pt-sessions` booking sesi, isi `trainer_id`
  dan `scheduled_at` format `YYYY-MM-DD HH:mm`, opsional
  `duration_minutes` dan `focus`. Jadwal bentrok ditolak.
- `DELETE /api/v1/me/pt-sessions/{id}` batalkan sesi sendiri yang
  belum berjalan.
- `GET /api/v1/equipment` daftar alat gym dan statusnya, publik,
  tanpa catatan internal perawatan. Alat yang tidak dipakai lagi
  tidak ditampilkan.
- `GET /api/v1/closure-days` hari libur yang akan datang, publik.
- `POST /api/v1/me/invoices/{id}/pay` minta tautan bayar online
  Midtrans Snap untuk invoice sendiri, wajib token. Balasannya
  `snap_token`, `redirect_url`, `order_id`, dan sisa yang harus
  dibayar. Meminta tautan tidak menandai invoice lunas.
- `POST /api/v1/payments/midtrans/notification` notifikasi resmi
  Midtrans, dipasang sebagai Notification URL di dashboard Midtrans.
  Signature SHA512 diverifikasi sebelum isi apa pun dipercaya.

Contoh memakai token:

```bash
curl http://localhost:8000/api/v1/me -H "Authorization: Bearer TOKEN"
```

## Menghubungkan ke website atau sistem lain

- Website lain bisa menampilkan paket dan jadwal dengan membaca
  `GET /api/v1/packages` dan `GET /api/v1/classes` dari sisi server.
  Keduanya publik dan hanya berisi data yang memang tampil di
  halaman depan.
- Aplikasi member atau mesin check-in memakai token Sanctum per
  member dari endpoint login, lalu memanggil check-in dan check-out.
  Token disimpan di aplikasi, bukan dibagikan antar member.
- Webhook pembayaran siap di `POST /api/v1/payments/webhook`. Isi
  `PAYMENT_WEBHOOK_SECRET` di `.env` server dengan rahasia acak
  panjang, lalu gateway atau jembatan integrasi mengirim JSON
  `invoice_number`, `reference`, `amount`, dan `gateway` dengan
  header `X-Gaiden-Signature` berisi HMAC SHA256 atas isi mentah
  permintaan memakai rahasia itu. Tanda tangan salah ditolak 401,
  referensi yang sama tidak tercatat dua kali, jadi callback yang
  diulang gateway aman. Jangan pernah menandai lunas dari parameter
  redirect browser.
- Notifikasi keluar mengantre di tabel `notification_outbox` dengan
  kunci anti dobel, lalu dikirim sungguhan oleh perintah
  `php artisan gym:kirim-notifikasi` yang terjadwal tiap lima menit.
  Email dikirim lewat konfigurasi `MAIL_*` Laravel. WhatsApp dikirim
  lewat API HTTP pihak ketiga sejenis Fonnte, isi `WHATSAPP_API_URL`
  dan `WHATSAPP_API_TOKEN` di `.env`; selama belum diisi, antrean
  WhatsApp dibiarkan menunggu dan tidak ditandai gagal. Kegagalan
  kirim dicatat beserta alasannya, dicoba lagi dengan jeda bertambah
  sampai lima kali, lalu berstatus gagal dan bisa dicoba lagi dari
  panel Antrean Notifikasi.
- Pembayaran online memakai Midtrans Snap. Isi `MIDTRANS_SERVER_KEY`
  dan `MIDTRANS_CLIENT_KEY` dari dashboard Midtrans menu Settings,
  Access Keys, lalu set `MIDTRANS_IS_PRODUCTION=false` untuk sandbox
  atau `true` untuk transaksi sungguhan. Pasang Notification URL di
  dashboard Midtrans ke `https://domainmu/api/v1/payments/midtrans/notification`.
  Member meminta tautan bayar lewat API, membayar di halaman Snap
  (VA bank, QRIS, e-wallet, kartu), dan invoice hanya menjadi lunas
  setelah notifikasi Midtrans terverifikasi signature SHA512 masuk.
  Tiap percobaan tercatat di panel Bayar Online. Bila notifikasi
  tidak sampai, perintah `php artisan gym:cek-pembayaran` yang
  terjadwal tiap jam mengecek status resmi ke Midtrans dan
  menerapkannya, jadi tidak ada pembayaran yang menggantung.

## Audit akhir dan batasan yang masih terbuka

Audit keseluruhan 27 Desember 2026 memeriksa keamanan, bug, logika,
fungsi, efisiensi, dan kegunaan. Yang diperbaiki antara lain
membership masa depan yang sempat memberi akses hari ini, booking
dan sesi personal training yang tidak memeriksa membership pada
tanggal jadwalnya, antrean daftar tunggu yang bisa diserobot,
invoice lunas tanpa catatan ledger, status lunas Midtrans yang bisa
turun oleh notifikasi terlambat, refund Midtrans yang belum
tercatat, token API tanpa kedaluwarsa, staff panel yang bisa
menghapus dan menulis keuangan, seeder demo yang bisa mereset kata
sandi admin, formulir enquiry tanpa jebakan bot, ekspor CSV yang
rawan injeksi formula, dan query per baris di riwayat invoice,
daftar kelas, daftar booking, pengingat, dan laporan. Hasil akhir
114 tes lolos dan pemindaian safe-anything mode offline bersih di
295 berkas.

Batasan jujur sebelum dipakai sungguhan:

- Panel Filament belum dibuka dan diuji di browser sungguhan,
  baru diuji lewat tes otomatis dan aturan izinnya.
- Midtrans dan WhatsApp belum terhubung dengan kunci dan nomor
  sungguhan. Jalurnya diuji dengan HTTP palsu di tes, jadi uji
  sandbox Midtrans dan kirim WhatsApp asli masih perlu dilakukan
  pemilik sebelum menerima pembayaran member beneran.
- Build aset panel dengan `npm run build` dan audit dependensi
  Composer belum dijalankan dari mesin pengembangan ini. Jalankan
  keduanya di mesin pemilik sebelum deploy.
- Seeder demo ditolak berjalan di lingkungan produksi dan akun
  demo wajib diganti kata sandinya sebelum dipakai.
- Hosting belum dipasang. Sesuai rencana, hosting semua proyek
  dilakukan di tahap akhir memakai cPanel atau VPS.

## Checklist sebelum go-live

Urutan cek pemilik sebelum menerima member dan pembayaran sungguhan,
berdasarkan batasan terbuka di atas:

1. Ganti kata sandi semua akun demo, lalu pastikan seeder demo tidak
   dijalankan di lingkungan produksi.
2. Jalankan `npm run build` dan audit dependensi Composer di mesin
   pemilik, perbaiki temuan yang muncul sebelum deploy.
3. Buka panel Filament di browser sungguhan dan coba alur utama:
   tambah member, buat invoice, booking kelas, dan check-in.
4. Isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` sandbox,
   pasang Notification URL, lalu uji satu pembayaran sandbox sampai
   invoice menjadi lunas lewat notifikasi terverifikasi. Baru
   sesudah itu ganti ke kunci produksi dan
   `MIDTRANS_IS_PRODUCTION=true`.
5. Isi `WHATSAPP_API_URL` dan `WHATSAPP_API_TOKEN`, lalu kirim satu
   notifikasi asli dan pastikan antrean di panel Antrean Notifikasi
   berubah terkirim, bukan menunggu atau gagal.
6. Pastikan penjadwal Laravel berjalan di server, karena perintah
   `gym:kirim-notifikasi` tiap lima menit dan `gym:cek-pembayaran`
   tiap jam bergantung padanya. Tanpa penjadwal, notifikasi menumpuk
   dan pembayaran yang notifikasinya hilang tidak direkonsiliasi.
7. Pasang cadangan database terjadwal di luar server aplikasi,
   lalu uji pulihkan satu cadangan ke database kosong dan pastikan
   data member, invoice, dan booking terbaca. Cadangan yang belum
   pernah diuji pulih belum bisa diandalkan saat server bermasalah.
8. Di berkas `.env` server, set `APP_ENV=production`,
   `APP_DEBUG=false`, `APP_URL` ke alamat HTTPS domain asli, dan
   `SESSION_SECURE_COOKIE=true`, lalu uji login panel dari domain
   itu. Nilai bawaan `.env.example` masih untuk lokal, jadi sesi
   dan tautan yang dibuat aplikasi bisa salah alamat bila dibiarkan.

## Dependensi utama

- PHP ^8.3
- laravel/framework ^13.17
- filament/filament ^5.0
- laravel/sanctum ^4.4
- spatie/laravel-permission ^8.5
- phpunit/phpunit ^12.5.12 untuk tes

Versi persis yang terkunci ada di `composer.lock` dan
`package-lock.json`.

## Lisensi

MIT, lihat berkas LICENSE.
