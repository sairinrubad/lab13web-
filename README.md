# Praktikum 13: Testing, Debugging, Performa, dan Usability (Lab10Web)

| Identitas | Isian |
|---|---|
| Nama | Sairin bin Rubad |
| NIM / Kelas | 312510134 / I252A |
| Mata kuliah | Pemrograman Web |
| Tanggal uji otomatis | 22 Desember 2026 |

Screenshot diambil dengan Playwright (Chromium headless).

## 1. Deskripsi aplikasi
Aplikasi artikel dengan login, dua role (admin dan user), CRUD, API JSON, serta pagination dan pencarian AJAX.

## 2. Lingkungan pengujian
localhost, Linux (Ubuntu 24.04.5 LTS), PHP 8.3.6 (server bawaan), mariadb  Ver 15.1 Distrib 10.11.14-MariaDB, Chromium headless, Lighthouse 12.8.2. Data awal: 35 artikel.

## 3. Cara menjalankan
1. Impor database: `mysql -u root -p < database/lab10web.sql` (tabel `users` dan `artikel` di database `lab10web` akan dibuat ulang).
2. Jika perlu, atur variabel `DB_HOST`, `DB_USER`, `DB_PASS` (default: localhost, root, tanpa password, sesuai XAMPP).
3. Jalankan `php -S localhost:8000` di folder proyek, atau salin folder ke `htdocs`.
4. Akun uji ada di `database/AKUN_UJI.txt`.

Uji otomatis (opsional, perlu Playwright, database segar, server di port 8000): `python docs/uji_otomatis.py sesudah`.

## 4. Test case dan hasil
"Awal" adalah versi sebelum perbaikan, "Akhir" sesudah perbaikan. "log uji" berarti buktinya ada di `docs/hasil-*.json`.

| ID | Skenario (langkah/data uji) | Hasil yang diharapkan | Hasil aktual (sesudah perbaikan) | Awal | Akhir | Bukti |
|---|---|---|---|---|---|---|
| TC-01 | Login dengan akun uji benar | Masuk ke daftar | Masuk, 10 artikel tampil | PASS | PASS | tc01-aj01 |
| TC-02 | Password salah | Ditolak, pesan umum | Username atau password salah. | PASS | PASS | tc02 |
| TC-03 | Buka daftar tanpa login | Dialihkan ke login | Diarahkan ke index.php?p=login | PASS | PASS | tc03 |
| TC-04 | Logout lalu Back | Halaman tidak dapat dipakai | Setelah Back: index.php?p=login | PASS | PASS | tc04 |
| TC-05 | Simpan form kosong | Validasi tampil | Judul dan isi wajib diisi. | PASS | PASS | tc05 |
| TC-06 | Tambah data valid | Tersimpan | Data tersimpan di urutan teratas; tag HTML tampil sebagai teks | FAIL | PASS | tc06 |
| TC-07 | Ubah judul | Perubahan tampil | Judul menjadi "Data uji diubah" | FAIL | PASS | tc07 |
| TC-08 | Hapus data uji | Data hilang | 35 data ditemukan. | FAIL | PASS | tc08 |
| TC-09 | API q=PHP&page=1 | 200, JSON | HTTP 200, JSON, total 7 | PASS | PASS | tc09-json |
| TC-10 | API q[]=x | 400, JSON error | HTTP 400: Parameter tidak valid. | FAIL | PASS | log uji |

### Pagination dan pencarian AJAX
| ID | Skenario (langkah/data uji) | Hasil yang diharapkan | Hasil aktual (sesudah perbaikan) | Awal | Akhir | Bukti |
|---|---|---|---|---|---|---|
| AJ-01 | Buka daftar | Maks. 10 data | 10 data, Halaman 1 dari 4 | PASS | PASS | tc01-aj01 |
| AJ-02 | Klik Berikutnya | Halaman 2 tanpa reload | Halaman 2 dari 4, tanpa reload | PASS | PASS | aj02 |
| AJ-03 | Klik Sebelumnya | Halaman 1 | Halaman 1 dari 4 | PASS | PASS | log uji |
| AJ-04 | Cari "MySQL" | Hanya yang cocok | 7 data ditemukan. | PASS | PASS | aj04 |
| AJ-05 | Cari "zzqx" | Data tidak ditemukan | Data tidak ditemukan. | PASS | PASS | aj05 |
| AJ-06 | Di halaman 4, cari "Belajar P" | Mulai halaman 1 | 7 data ditemukan. - | PASS | PASS | log uji |
| AJ-07 | Kosongkan pencarian | Semua data | 35 data ditemukan. | PASS | PASS | log uji |
| AJ-08 | Request diputus (simulasi Playwright) | Pesan gagal | Terjadi kesalahan saat mengambil data. | PASS | PASS | aj08 |

### Uji tambahan
| ID | Skenario (langkah/data uji) | Hasil yang diharapkan | Hasil aktual (sesudah perbaikan) | Awal | Akhir | Bukti |
|---|---|---|---|---|---|---|
| X-01 karakter % | Cari "%" | 0 data (tidak ada judul memuat %) | total 0 | FAIL | PASS | log uji |
| X-02 halaman 999 | API page=999 | Halaman terakhir | current_page 4, 5 data | FAIL | PASS | log uji |
| X-03 akses role | Akun user buka form tambah | 403 | HTTP 403 | PASS | PASS | x03-403 |

## 5. Temuan debugging dan perbaikan

| # | Gejala | Penyebab | Perbaikan | Uji ulang |
|---|---|---|---|---|
| 1 | Simpan artikel menghasilkan HTTP 500 (TC-06) | Log PHP: `Call to undefined function mb_strlen()`; ekstensi mbstring tidak terpasang | Cek panjang judul memakai `preg_match` dengan flag `u` | TC-06, 07, 08 PASS |
| 2 | `q[]=x` menghasilkan 500 (TC-10) | `trim()` menerima array | Tolak dengan 400 jika `q` bukan string | TC-10 PASS |
| 3 | Cari `%` menampilkan semua data | `%` dan `_` adalah wildcard `LIKE` | `addcslashes($keyword, '%_\\')` | X-01 PASS |
| 4 | `page=999` mengembalikan data kosong | Nomor halaman tidak dibatasi | `min($page, max(1, $totalPages))` | X-02 PASS |

Temuan 2 sampai 4 berasal dari pola kode contoh di modul. Kode API awal ada di `docs/sebelum-perbaikan/`. Seluruh skenario dijalankan ulang sebagai regression test.

**Sebelum: simpan artikel gagal (HTTP 500, halaman kosong)**

![Sebelum: simpan artikel gagal (HTTP 500, halaman kosong)](screenshot/sebelum/tc06.png)

**Sesudah: artikel tersimpan**

![Sesudah: artikel tersimpan](screenshot/tc06.png)


## 6. Audit performa
Kondisi: localhost, cache kosong, Lighthouse mode mobile dengan throttling simulasi bawaan, satu kali jalan per halaman.

| Indikator | Login sebelum | Login sesudah | Daftar sebelum | Daftar sesudah |
|---|---|---|---|---|
| Jumlah request | 2 | 2 | 4 | 4 |
| Transferred (byte) | 2080 | 2080 | 20180 | 7380 |
| Resource terbesar | assets/css/style.css (1140 B) | assets/css/style.css (1140 B) | api/artikel-list.php (15318 B) | api/artikel-list.php (2518 B) |
| Request terlambat | index.php?p=login (49 ms) | index.php?p=login (31 ms) | index.php (41 ms) | index.php (36 ms) |
| Skor Lighthouse | 100 | 100 | 100 | 100 |
| FCP | 0.8 s | 0.8 s | 1.1 s | 1.0 s |
| LCP | 0.8 s | 0.8 s | 1.4 s | 1.2 s |
| TBT | 0 ms | 10 ms | 0 ms | 0 ms |

**Optimasi:** API hanya mengirim cuplikan `LEFT(isi, 160)`, bukan seluruh isi. Transfer halaman daftar turun dari 20180 menjadi 7380 byte (63% lebih kecil). Skor Lighthouse sama, dan selisih FCP/LCP kecil dari sekali jalan belum tentu berarti.

Rekomendasi lain: aktifkan kompresi dan cache aset statis di Apache; tambahkan index FULLTEXT jika data membesar.

## 7. Evaluasi usability (belum dilaksanakan)
Skenario: U-01 login, U-02 temukan daftar data, U-03 tambah data, U-04 ubah data tersebut, U-05 logout. Gunakan akun admin uji dan jangan memberi petunjuk langkah.

| Responden | Tugas | Berhasil? | Waktu (detik) | Kesalahan/komentar |
|---|---|---|---|---|
| R1 | U-01 |  |  |  |
| R1 | U-02 |  |  |  |
| R1 | U-03 |  |  |  |
| R1 | U-04 |  |  |  |
| R1 | U-05 |  |  |  |
| R2 | U-01 |  |  |  |
| R2 | U-02 |  |  |  |
| R2 | U-03 |  |  |  |
| R2 | U-04 |  |  |  |
| R2 | U-05 |  |  |  |
| R3 | U-01 |  |  |  |
| R3 | U-02 |  |  |  |
| R3 | U-03 |  |  |  |
| R3 | U-04 |  |  |  |
| R3 | U-05 |  |  |  |

| Pernyataan (skala 1–5, 1 = sangat tidak setuju) | R1 | R2 | R3 | Rata-rata |
|---|---|---|---|---|
| Struktur navigasi mudah dipahami |  |  |  |  |
| Label menu dan tombol jelas |  |  |  |  |
| Formulir mudah diisi, umpan balik jelas |  |  |  |  |
| Tugas selesai tanpa banyak bantuan |  |  |  |  |
| Tampilan konsisten |  |  |  |  |
| Nyaman digunakan |  |  |  |  |

Hasil tiga responden tidak mewakili seluruh pengguna.

## 8. Prioritas dan rekomendasi

| No | Temuan | Dampak | Prioritas | Status/rekomendasi |
|---|---|---|---|---|
| 1 | Gagal simpan (mbstring) | Tugas utama terhenti | Tinggi | Diperbaiki |
| 2 | Login tanpa batas percobaan (dari tinjauan kode) | Risiko tebak password | Tinggi | Tambahkan rate limit |
| 3 | Wildcard, halaman di luar rentang, input array | Hasil salah atau error | Sedang | Diperbaiki |
| 4 | Tidak ada pesan sukses setelah simpan/hapus (dari tinjauan kode) | Pengguna ragu aksinya berhasil | Rendah | Tambahkan notifikasi |

## 9. Cara kerja pagination, Fetch, dan debounce
`LIMIT 10 OFFSET (halaman-1)×10` mengambil 10 baris per halaman. Fetch API meminta JSON tanpa memuat ulang halaman. Debounce menunggu 350 ms setelah ketikan terakhir, dan `AbortController` membatalkan request lama agar hasil basi tidak menimpa hasil baru.

## 10. Jawaban refleksi
1. Fungsional memeriksa hasil fitur (login, CRUD). Nonfungsional memeriksa kualitas (performa, usability).
2. Hasil yang diharapkan menjadi acuan; hasil aktual menunjukkan kenyataan. Selisihnya menentukan PASS/FAIL.
3. Frontend: Console dan DOM. API: status dan response di Network. Backend: log PHP. Database: pesan exception dan query yang diuji langsung.
4. Detail error dapat membocorkan path, struktur database, atau konfigurasi.
5. Transferred size dan LCP, karena halaman daftar memuat teks dari API dan LCP menunjukkan kapan konten utama terlihat.
6. Belum dapat dijawab karena evaluasi usability belum dilaksanakan.
7. Untuk memastikan perbaikan berhasil dan tidak merusak fungsi lain.

## 11. Kesimpulan
Setelah perbaikan, seluruh 21 skenario otomatis berstatus PASS dan transfer halaman daftar berkurang. Kesimpulan ini hanya berlaku untuk skenario yang diuji di localhost. Usability belum dapat disimpulkan sebelum diuji pada responden.

## 12. Lampiran screenshot
**Login berhasil dan halaman 1**

![Login berhasil dan halaman 1](screenshot/tc01-aj01.png)

**Password salah**

![Password salah](screenshot/tc02.png)

**Akses tanpa login**

![Akses tanpa login](screenshot/tc03.png)

**Back setelah logout**

![Back setelah logout](screenshot/tc04.png)

**Validasi form**

![Validasi form](screenshot/tc05.png)

**Update**

![Update](screenshot/tc07.png)

**Delete**

![Delete](screenshot/tc08.png)

**Respons JSON API**

![Respons JSON API](screenshot/tc09-json.png)

**Halaman 2**

![Halaman 2](screenshot/aj02.png)

**Pencarian cocok**

![Pencarian cocok](screenshot/aj04.png)

**Pencarian tidak cocok**

![Pencarian tidak cocok](screenshot/aj05.png)

**Request gagal**

![Request gagal](screenshot/aj08.png)

**Akses role ditolak**

![Akses role ditolak](screenshot/x03-403.png)

