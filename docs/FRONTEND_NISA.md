# Frontend 2 — CampGo

**Kontributor:** Anisa (Nisa) — `AnisaRamadhanyy`  
**Branch:** `feature/reservasi`  
**Stack:** PHP Native, MySQLi, HTML, CSS, JavaScript, PHP Session, GET/POST, AJAX.

## 1. Lingkup pekerjaan

Frontend 2 berfokus pada form reservasi, keranjang sewa, integrasi pilihan pembayaran, dashboard Staff/Admin, dan antarmuka operasional. Tampilan mengikuti palet dan komponen CampGo yang dikembangkan Frontend 1 (Naila). Pengolahan transaksi, validasi stok, autentikasi, dan perubahan data menggunakan kontrak backend yang telah disediakan tim.

Berdasarkan pembaruan pembagian tugas melalui grup, Smart Camping Planner dan custom package mandiri tidak menjadi bagian implementasi yang dikerjakan pada tahap ini. Keranjang sewa menjadi fitur tambahan. Perubahan lingkup tersebut perlu dicocokkan dengan Master Document akhir kelompok.

## 2. Implementasi

| Modul | File utama | Keterangan |
| --- | --- | --- |
| Dashboard Admin dan Staff | `admin/index.php`, `staff/index.php`, `includes/dashboard_view.php`, `assets/css/dashboard.css` | Ringkasan statistik, grafik reservasi tujuh hari, distribusi status, penerimaan pembayaran dummy, alokasi stok, dan reservasi terbaru. |
| Form reservasi | `customer/booking/form.php`, `assets/css/reservasi.css`, `assets/js/reservasi.js` | Periode sewa, pilihan barang/paket, data kontak, metode pengambilan, pilihan kanal pembayaran, dan estimasi biaya. |
| Keranjang sewa | `customer/cart/index.php`, `customer/cart/action.php`, `includes/cart_functions.php` | Penambahan dan pengelolaan jumlah pilihan melalui session, integrasi ke form reservasi. |
| Integrasi katalog dan checkout | `customer/katalog.php`, `customer/detail.php`, `includes/navbar.php`, `customer/booking/proses_booking.php` | Akses keranjang dari katalog/detail/navbar, pengisian pilihan ke reservasi dan pengurangan isi keranjang setelah booking berhasil. |
| Layout panel | `includes/panel_header.php`, `includes/panel_footer.php`, `assets/css/panel.css`, `assets/js/panel.js` | Sidebar dengan ikon, penanda menu aktif, topbar, serta dukungan layout perangkat kecil. |
| Manajemen transaksi | `staff/transactions/index.php`, `staff/transactions/detail.php` | Daftar dan detail booking, status, rincian perlengkapan, dan antarmuka verifikasi pembayaran. |
| Operasional persewaan | `staff/requests.php`, `staff/deliveries/index.php`, `staff/returns/index.php` | Antarmuka pengajuan, serah terima, pengembalian dan pemeriksaan kondisi barang, menggunakan proses backend yang tersedia. Deskripsi halaman pengajuan disesuaikan untuk setiap jenis pengajuan. |
| Inventaris dan artikel | `includes/inventory_navigation.php`, `staff/manage.php`, `staff/package_items.php`, `staff/stock.php` | Tampilan pengelolaan kategori, barang, paket, stok, kontak, dan artikel. |
| Responsivitas navbar Customer | `assets/css/style.css` | Penyesuaian ukuran dan susunan tombol keranjang, akun, dan logout pada layar maksimal 768 px; desain desktop dipertahankan. |
| Administrasi | `admin/reports/index.php`, `admin/users/index.php`, `admin/logs/index.php` | Tampilan laporan, daftar akun, status akses akun, dan log aktivitas. |

## 3. Alur integrasi

1. Customer memilih barang atau paket melalui katalog dan menambahkannya ke keranjang.
2. Customer melanjutkan ke form reservasi, mengisi tanggal, kontak, pengambilan, dan kanal pembayaran.
3. Ketersediaan serta biaya diperiksa melalui backend; harga akhir dan stok tidak ditentukan oleh frontend.
4. Booking yang berhasil dibuat muncul di riwayat Customer dan panel transaksi Staff/Admin.
5. Staff memverifikasi pembayaran menggunakan proses backend yang tersedia; status booking dan pembayaran diperbarui pada riwayat Customer dan dashboard.
6. Staff mengelola operasional melalui halaman panel sesuai handler yang telah tersedia.

## 4. Hasil pengujian lokal yang terdokumentasi

Pengujian dilakukan pada XAMPP, database `campgo_db` (port MySQL lokal 3307). Data transaksi berikut merupakan simulasi tugas, bukan transaksi riil.

| Skenario | Hasil |
| --- | --- |
| Login Customer, Staff, Admin | Berhasil masuk pada ketiga role. |
| Katalog dan keranjang | Berhasil dibuka; penambahan pilihan dan alur checkout telah dicoba. |
| Reservasi | Tiga booking uji dibuat dan tampil pada riwayat. |
| Verifikasi tunai | Booking `CG-261205-TJQ3D` senilai Rp80.000 berubah menjadi terkonfirmasi dan lunas; status terlihat pada Staff dan Customer. |
| Dashboard | Grafik menampilkan tiga booking; alokasi stok pada saat pengujian 11 dari 54 unit efektif (20,4%). |
| Log aktivitas | Tindakan `payment_verified` untuk booking uji tercatat. |
| Tampilan panel | Dashboard, detail transaksi, inventaris, pembatalan, perpanjangan, reschedule, manajemen akun dan log aktivitas berhasil dibuka berdasarkan screenshot pengujian. Halaman lainnya dilaporkan dapat dibuka oleh penguji; keberhasilan membuka halaman tidak membuktikan seluruh aksi CRUD atau proses POST berhasil. |
| Deskripsi halaman pengajuan | Deskripsi Reschedule tampil sesuai fungsi; lint PHP `staff/requests.php` dilaporkan berhasil. Pemeriksaan Intelephense menandai `$conn` sebagai variabel yang tidak dikenali; tidak ada kesalahan sintaks PHP yang terdeteksi. |
| Navbar Customer mobile | Pengujian melalui emulasi Samsung Galaxy 360 × 800 px menunjukkan tombol keranjang, akun, dan logout sudah sejajar dalam satu baris pada dashboard Customer setelah perbaikan CSS. |

### Pengujian yang masih perlu diselesaikan

- Pengajuan pembatalan, perpanjangan, dan reschedule dari Customer hingga keputusan Staff.
- Alur serah terima dan pengembalian, termasuk pencatatan kerusakan/kehilangan dan tagihan penggantian.
- Pembayaran non-tunai dan tampilan informasi rekening/QRIS sesuai pembagian tugas terbaru.
- Operasi CRUD, perubahan status akun, laporan, pengujian stok tidak cukup, dan proteksi akses antar-role secara menyeluruh.
- Pengujian responsivitas seluruh halaman pada berbagai ukuran layar dan perangkat fisik, serta pengujian ulang setelah penggabungan branch. Pengujian awal melalui emulasi tidak menggantikan pengujian menyeluruh.

## 5. Catatan integrasi tim

- Pada versi lokal yang diperiksa, handler persetujuan/penolakan pengajuan dari Staff tersedia; handler pembuatan pengajuan dari Customer belum ditemukan melalui pencarian nama file dan pola INSERT INTO pada direktori customer dan includes. Hasil pencarian tidak membuktikan handler pasti tidak ada dengan implementasi lain. Integrasi form dan status pengajuan perlu disesuaikan ketika kontrak backend tersedia.
- Tagihan ganti rugi otomatis dari pengembalian rusak/hilang belum terkonfirmasi. Koordinasikan dengan Adel (operasional/inventaris) dan Irul (pembayaran tambahan).
- Tampilan rekening/QRIS di detail booking mengikuti pekerjaan Naila sesuai pembagian terbaru. Hindari menimpa perubahan rekan pada halaman Customer.
- Manajemen akun sudah menampilkan daftar akun dan aksi blokir/aktifkan. Pembuatan dan pengubahan akun oleh Admin serta pengujian proteksi akses perlu dikonfirmasi dengan tim backend.
- Foto produk pada data contoh belum tersedia; koordinasikan pengisian data inventaris dengan Adel dan tampilan katalog dengan Naila.
- Pembatalan dan ganti rugi merupakan bagian dari persyaratan proyek; penundaan integrasi tidak berarti fitur dihapus dari target akhir.
- Pembaruan ini tidak memerlukan migrasi database tambahan khusus Frontend 2. Instalasi proyek tetap harus mengikuti petunjuk SQL terbaru tim.
- Hasil pengujian di atas tidak berarti seluruh fitur sudah lolos pengujian akhir atau sudah ter-deploy.

## 6. Riwayat commit Frontend 2 (pembaruan 5 Desember 2026)

| Hash | Pesan commit |
| --- | --- |
| `b8a8ccf` | `feat: implement admin and staff dashboards with dynamic statistics` |
| `f06af1a` | `feat: implement rental cart and reservation checkout with payment channels` |
| `073614e` | `style: improve responsive admin and staff panel layout` |
| `e37c760` | `feat: improve transaction management and payment verification interface` |
| `9a1bc8f` | `style: improve rental operations and request interfaces` |
| `790889e` | `style: improve inventory and article management interface` |
| `b20511f` | `style: improve admin reports accounts and activity logs` |
| `a26361a` | `fix: improve customer navbar responsiveness on mobile` |
| `95d7466` | `fix: clarify descriptions for rental request pages` |

Dokumen ini merangkum kontribusi Frontend 2 melalui sembilan commit pekerjaan yang telah tercatat secara lokal pada 5 Desember 2026. Perbaikan anotasi PHPDoc untuk pemeriksaan editor (jika dilakukan) dan commit dokumentasi dapat ditambahkan kemudian. Status push, integrasi, dan hasil testing perlu diperbarui setelah penggabungan branch serta pengujian akhir. Fitur yang menunggu backend tidak dinyatakan selesai.

## Revisi Lanjutan Frontend 2 – 8 Desember 2026

### Implementasi
- Sinkronisasi pembaruan backend Adel dan frontend Naila dari branch `develop`.
- Penerapan migrasi 02 untuk rincian nominal ganti rugi.
- Penambahan menu Aduan Customer dan Profil Saya pada sidebar Staff/Admin.
- Perbaikan posisi footer agar tetap berada di bawah pada halaman dengan sedikit konten.
- Penyempurnaan tampilan inventaris, informasi stok, penyesuaian stok, dan riwayat stok.
- Perapian jadwal antar-jemput dan checklist serah terima.
- Penyempurnaan form pemeriksaan pengembalian dan input nominal ganti rugi.
- Penyempurnaan halaman peninjauan dan koreksi ganti rugi Admin.
- Penyesuaian label log aktivitas ke bahasa Indonesia.
- Penyesuaian responsivitas panel Staff/Admin.

### Hasil Pengujian
- Menu Aduan Customer dan Profil Saya berhasil diakses.
- Footer dan navigasi panel tampil dengan baik.
- Halaman inventaris dan riwayat stok berhasil ditampilkan.
- Proses serah terima dan pengembalian berhasil dijalankan.
- Pengujian pengembalian dua unit matras dengan kondisi satu baik dan satu rusak menghasilkan tagihan ganti rugi Rp25.000.
- Admin berhasil mengoreksi nominal ganti rugi menjadi Rp20.000.
- Log aktivitas dan tampilan mobile telah diperiksa.

### Catatan Koordinasi
- Staff dan Admin belum memiliki fitur edit data profil sendiri selain mengganti password. Perlu konfirmasi dengan Frontend 1 dan Backend 2.
- Manajemen akun, hak akses, dan ketersediaan stok barang yang terlambat dikembalikan perlu dikonfirmasi bersama tim.
- Revisi dilakukan dengan mempertahankan handler dan validasi backend yang tersedia.

Pengujian dilakukan secara lokal menggunakan XAMPP dan database `campgo_db`. Hasil tersebut merupakan pengujian fitur yang diperiksa, bukan pengujian keamanan dan seluruh skenario sistem.