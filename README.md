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
3. Member membayar tunai, transfer, QRIS, atau kartu di kasir. Admin
   menandai invoice lunas di panel. Pembayaran online lewat payment
   gateway belum terhubung, lihat bagian menghubungkan ke sistem lain.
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
- API JSON di `/api/v1` memakai token Sanctum. Paket dan jadwal
  kelas bisa dibaca publik, data member dan check-in wajib token.
- Perintah `gym:cek-membership` berjalan terjadwal tiap hari pukul
  01.00 untuk menandai membership yang sudah berakhir.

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
- Pembayaran online belum terhubung. Untuk menyambung payment
  gateway, buat endpoint webhook yang memverifikasi tanda tangan
  gateway, lalu tandai invoice lunas lewat MembershipService
  `markPaid`. Jangan menandai lunas dari parameter redirect browser.
- Notifikasi WhatsApp belum terhubung. Enquiry dan pengingat
  membership yang akan berakhir adalah titik sambung yang disiapkan:
  baca tabel enquiries dan memberships, kirim lewat gateway pilihan
  pemilik, catat hasilnya supaya tidak terkirim dua kali.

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
