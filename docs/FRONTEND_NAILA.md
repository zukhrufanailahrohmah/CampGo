# Frontend 1 (Naila): Homepage dan Tampilan Customer

Dokumen ini menjelaskan halaman, file, dan aturan tampilan yang dibuat untuk sisi Customer.
Sesuai Master Document 5.3: Frontend memiliki tampilan, Backend memiliki query, validasi, dan perubahan data.
Semua halaman di sini hanya **membaca** data atau menata ulang tampilan. Kontrak handler Backend 2 (`docs/BACKEND_IRUL.md`)
tidak diubah: `name` input, `action` form, `csrf_field()`, dan `flash_render()` tetap sama.

## Cara menjalankan
Sama seperti `docs/BACKEND_IRUL.md`: XAMPP aktif, import `database/campgo_db.sql`, lalu buka `database/seed_demo.php`.
Data contoh tambahan (opsional, tidak menimpa data yang sudah ada):
1. `database/seed_artikel_contoh.sql` : 3 artikel (syarat minimal tiga artikel, Master Doc 2.1 N).
2. `database/seed_deskripsi_barang.sql` : deskripsi dan spesifikasi barang/paket contoh.

Import keduanya lewat phpMyAdmin (database `campgo_db` > Import). Database tiap anggota terpisah, jadi file SQL harus diimpor masing-masing.

## Halaman yang dibuat
| Halaman | Alamat | Sumber data | Login |
|---|---|---|---|
| Homepage | `index.php` | `categories`, `equipment`, `packages`, `articles`, `contacts` (hanya baca) | tidak |
| Katalog | `customer/katalog.php` (`?kategori=ID`, `?q=kata`) | `categories`, `equipment`, `packages` | tidak |
| Detail barang / paket | `customer/detail.php?jenis=barang\|paket&id=ID` | `equipment`, `packages`, `package_items` | tidak |
| Daftar artikel | `customer/artikel.php` | `articles` (status `published`) | tidak |
| Baca artikel | `customer/artikel_detail.php?slug=...` | `articles` | tidak |
| Login / Register | `customer/login.php`, `customer/register.php` | handler Backend 2 | tidak |
| Akun saya | `customer/index.php` | session | customer |
| Profil | `customer/profile.php` | `users` | customer |
| Riwayat sewa | `customer/history/index.php` | `riwayatBooking()` | customer |
| Detail booking | `customer/history/detail.php?code=...` | `detailBooking()` | customer |
| Digital Rental Pass | `customer/pass.php` | `ambilPass()` | tamu (kode + kontak) atau customer |
| Pembayaran tambahan | `customer/booking/bayar_tambahan.php?code=...` | `payments` (denda, perpanjangan) | customer |
| Aduan customer | `customer/aduan/index.php` | `daftarAduan()`, kirim ke `proses_aduan.php` | customer |
| Aduan (staf/admin) | `staff/complaints/index.php` | `daftarAduan()`, kirim ke `proses_tanggapan.php` | staff, admin |
| Profil staff/admin | `staff/profile.php` | `users`, `activity_logs`, ringkasan tugas | staff, admin |

## File
| File | Isi |
|---|---|
| `assets/css/style.css` | variabel palette `--cg-*`, reset dasar, `.container`, homepage, navbar, footer |
| `assets/css/katalog.css` | header halaman (`kt-head`), kartu, grid, tombol, chip kategori, halaman detail |
| `assets/css/artikel.css` | halaman baca artikel (`at-*`) |
| `assets/css/beranda.css` | bagian tambahan homepage (`hm-*`): tentang, kategori, ajakan kontak |
| `assets/css/auth.css` | login dan register (`au-*`) |
| `assets/css/akun.css` | dashboard akun dan profil (`ak-*`) |
| `assets/css/riwayat.css` | riwayat, detail booking, pembayaran, pengajuan, Rental Pass (`rw-*`) |
| `assets/css/aduan.css` | aduan customer dan staf (`ad-*`) |
| `assets/css/profil.css` | profil staff/admin (`pf-*`) |
| `includes/katalog_functions.php` | `ktFotoUrl()`, `ktSisaStok()`, `ktKondisi()`, `ktRingkas()`, `ktFotoHtml()`, kartu barang/paket |
| `includes/artikel_functions.php` | `atTanggal()`, `atRenderIsi()`, kartu artikel |
| `includes/kontak_functions.php` | `kontakAktif()`, `kontakLink()`, `kontakWhatsApp()` (membaca tabel `contacts`) |
| `includes/tampilan_functions.php` | `tglIndo()`, `jamIndo()`, `tglJamIndo()`: satu format tanggal dan jam untuk halaman customer |
| `includes/profil_functions.php` | data tugas hari ini dan label aktivitas untuk `staff/profile.php` |
| `includes/riwayat_functions.php` | `rwPengajuan()` (label status pembatalan/perpanjangan), `rwKartuBantuan()` (tautan WhatsApp toko untuk booking antar), `rwInstruksiKanal()` (rekening dan QRIS dari `config/payment.php`), `rwBadgePengajuan()`, `rwSkripSalin()` |
| `includes/auth_side.php` | panel kiri login/register |
| `includes/footer.php` | footer; kolom "Hubungi Kami" membaca tabel `contacts` |
| `includes/navbar.php` | navbar; setelah login tampil menu akun (Akun Saya, Riwayat Sewa, Profil, Rental Pass, Keluar; Staff/Admin: Dashboard) |

Class CSS tiap file memakai awalan sendiri (`kt-`, `at-`, `hm-`, `au-`, `ak-`, `rw-`) supaya tidak bentrok dengan `app-pages.css` (Backend 2) dan `panel.css` (Frontend 2).

## Palette dan gaya (jangan diubah sepihak)
| Peran | Warna | Variabel |
|---|---|---|
| Hijau tua (navbar, footer, sidebar) | `#173d2b` | `--cg-hijau-tua` |
| Hijau judul | `#244b35` | `--cg-hijau` |
| Hijau judul kartu | `#28563b` | `--cg-hijau-sedang` |
| Emas (tombol utama) | `#d69b45` | `--cg-emas` |
| Emas terang (aksen, "Go.") | `#e5ae59` | `--cg-emas-terang` |
| Emas gelap (hover) | `#bd8130` | `--cg-emas-gelap` |
| Krem (latar kartu) | `#f7f7f1` | `--cg-krem` |
| Garis / border | `#e9e9df` | `--cg-garis` |

Font memakai bawaan sistem lewat `--cg-font` (belum diputuskan kelompok; cukup ganti satu variabel bila font dipilih).
Tombol memakai radius 6px, kartu 12px. Logo ditulis `Camp<span>Go.</span>` dengan "Go." berwarna emas terang.
Halaman baru sebaiknya memuat `style.css` (lewat `header.php`) dan memakai variabel `--cg-*`.

## Format isi artikel
Isi artikel disimpan sebagai **teks biasa** (tidak ada HTML) dan di-escape saat ditampilkan:
- paragraf dipisah satu baris kosong,
- `## ` di awal baris menjadi subjudul,
- `- ` di awal baris menjadi daftar poin.

## Format spesifikasi barang
Satu baris per poin dengan pola `Label: nilai` (contoh `Bahan: foam`). Baris tanpa tanda `:` tampil sebagai teks biasa.

## Aturan tampilan yang dipakai
1. **Stok di katalog** = `stock_total - stock_unavailable` (belum menghitung tanggal). Pengecekan per tanggal tetap oleh `cekKetersediaan()` saat reservasi.
2. **Foto**: dibaca dari `image_path` (`uploads/...`). Bila kosong, tampil kotak hijau "Foto belum tersedia".
3. **Kontak**: footer dan tombol WhatsApp di homepage membaca tabel `contacts` (aktif saja). Bila kosong, footer memakai teks cadangan dan tombol WhatsApp disembunyikan.
4. **Penulis artikel** ditampilkan sebagai "Tim CampGo", nama akun staf tidak ditampilkan.
5. **Cetak Rental Pass**: tombol "Cetak Pass" memakai `window.print()`; CSS `@media print` menyembunyikan navbar, footer, dan tombol sehingga hanya kartu pass yang tercetak (bisa disimpan sebagai PDF lewat jendela cetak browser).
6. **Bantuan pengantaran**: pada booking `doorstep_delivery` yang sudah terkonfirmasi, halaman detail booking dan Rental Pass menampilkan tombol WhatsApp toko (dari `contacts`) dengan pesan berisi kode booking. Ini pengganti ringan sebelum ada fitur chat.
7. **Instruksi pembayaran**: pembayaran awal dan tambahan memakai komponen yang sama (`rwInstruksiKanal()`), data rekening dan QRIS hanya dari `config/payment.php`. Gambar QRIS demo: `assets/images/qris-demo.png` (tidak dapat dipindai).
8. **Format tanggal dan jam**: halaman customer memakai `tglIndo()` / `tglJamIndo()` (contoh `5 Desember 2026, 14.30 WIB`); daftar memakai bentuk singkat (`5 Des 2026`). Istilah di halaman customer: Pembatalan, Perpanjangan, Ubah jadwal.
9. **Rekomendasi homepage**: barang yang paling sering dipesan; bila belum ada booking, urut abjad.

## Daftar uji manual (Frontend 1)
Isi saat pengujian. Centang yang sudah lolos.
- [ ] Homepage: semua bagian tampil, menu Tentang Kami dan Kontak menggulung ke bagian yang benar
- [ ] Katalog: filter kategori, pencarian, kartu barang dan paket
- [ ] Detail barang dan detail paket (isi paket, tombol Sewa sekarang)
- [ ] Artikel: daftar dan baca artikel, tautan "Artikel lainnya"
- [ ] Register akun baru, login, login gagal (pesan error), logout
- [ ] Profil: ubah data, ganti password (password lama salah, tidak sama)
- [ ] Reservasi, lalu riwayat sewa dan detail booking, unggah bukti transfer
- [ ] Rental Pass: booking terkonfirmasi (login dan tamu), kode salah
- [ ] Tampilan HP (lebar sekitar 375px) di semua halaman di atas
- [ ] Browser: Chrome dan satu browser lain

## Yang belum dikerjakan / perlu keputusan kelompok
- Nomor WhatsApp, akun media sosial, alamat toko, logo dan identitas visual final (Master Doc 9.2). Data kontak diisi lewat CRUD Kontak.
- Foto barang dan artikel belum ada di data contoh; diunggah lewat CRUD inventaris/artikel.
- Formulir pembatalan, perpanjangan, dan ubah jadwal di `customer/history/detail.php` dibuat Backend 1 (Adel); tampilannya sudah diseragamkan di sini. Logika dan nama field tidak diubah.
- Master Doc 6.1 menyebut Bootstrap, sedangkan website memakai CSS buatan sendiri. Perlu disepakati: dokumen dikoreksi atau tetap.
- Gambar latar hero dan panel login memakai URL eksternal (Unsplash). Untuk deployment sebaiknya diunduh ke `assets/images/`.
