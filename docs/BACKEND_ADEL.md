# Backend 1 — Adel | CampGo

Status: finalisasi implementasi dan pengujian utama, 6–7 Desember 2026 (WIB).

## Ruang lingkup dan acuan

CampGo menggunakan PHP Native, MySQL/MySQLi, XAMPP dan Git. Tanggung jawab utama Adel mencakup administrasi, inventaris dan konten; pekerjaan integrasi juga mencakup operasional sewa, pengajuan dan pengembalian. Acuan: `docs/MASTER_PROJECT_DOCUMENT.md`, dokumentasi anggota, dan kontrak implementasi dari ZIP revisi. Basis develop yang digunakan pada awal revisi: `41d866a`; branch `feature/admin-inventory`. Dokumen ini mencatat hasil pengujian lokal Adel dan perilaku pada sumber revisi yang tersedia, bukan audit keamanan lengkap atau verifikasi seluruh folder lokal terbaru.

## 1. Database dan cara instalasi

- `database/campgo_db.sql`: SQL utama dengan 21 tabel, termasuk `complaints` dan `payments.payment_channel` (migrasi 01 Irul).
- `database/migrasi_01_pembayaran_dan_aduan.sql`: untuk skema lama yang belum memiliki perubahan migrasi 01; periksa struktur dahulu.
- `database/migrasi_02_rincian_ganti_rugi.sql`: menambahkan `return_details.replacement_unit_value` dan `damage_unit_cost`, masing-masing DECIMAL(12,2) NULL. Migrasi memeriksa keberadaan kolom sebelum ALTER. NULL berarti rincian historis tidak tersedia.
- `docs/ERD_CAMPGO.md` mengikuti perubahan skema.
- Database lama yang sudah menerapkan migrasi 01: backup, pilih `campgo_db` pada phpMyAdmin, import migrasi 02. Jangan import ulang SQL utama atau hapus database lama. Instalasi baru menggunakan SQL utama terbaru; pengujian clean install belum dilakukan.
- `git pull` tidak mengubah database MySQL. Patch final jadwal tidak membutuhkan migrasi baru.

## 2. Kontrak pengajuan Customer (integrasi dengan frontend)

Semua form memakai POST, sesi Customer, `<?= csrf_field() ?>` (field `csrf_token`), URL melalui helper `url()`, dan kode booking milik pengguna. Tanggal menggunakan `YYYY-MM-DD`. Handler mengarahkan kembali ke `customer/history/detail.php?code=...` dengan flash message; bukan endpoint JSON. Jangan kirim nilai harga/refund dari browser sebagai sumber kebenaran.

| Handler | Field POST selain CSRF | Validasi |
|---|---|---|
| `customer/booking/proses_pembatalan.php` | `booking_code`, `reason` | pending_payment / waiting_verification / confirmed; satu pengajuan per booking sesuai UNIQUE |
| `customer/booking/proses_perpanjangan.php` | `booking_code`, `requested_end_date`, `customer_notes` (opsional) | confirmed / ongoing; akhir baru setelah akhir lama; stok periode tambahan; batas MAX_RENTAL_DAYS |
| `customer/booking/proses_reschedule.php` | `booking_code`, `new_start_date`, `new_end_date`, `customer_reason` (opsional di backend) | confirmed; minimal H-1; durasi tetap; stok cukup; maksimal satu approval; pengajuan ditolak dapat diulang |

Contoh form pembatalan (Nisa mengatur layout):

```php
<form action="<?= h(url('customer/booking/proses_pembatalan.php')) ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="booking_code" value="<?= h($bookingCode) ?>">
    <textarea name="reason" required maxlength="1000"></textarea>
    <button type="submit">Ajukan pembatalan</button>
</form>
```

`$bookingCode` harus diisi dari data booking yang sudah diverifikasi kepemilikannya oleh halaman pemanggil. Tampilan status membaca `cancellations.cancellation_status`, `extensions.extension_status`, dan `reschedules.reschedule_status` (pending/approved/rejected) berdasarkan booking milik Customer. Tampilkan alasan/catatan Staff, biaya tambahan dan refund bila relevan; escape teks menggunakan `h()`. Jangan menampilkan data booking pengguna lain.

### Persetujuan Staff/Admin

`staff/requests.php?module=cancellations|extensions|reschedules` menerima POST `id` (ID pengajuan, bukan booking), `action=approve|reject`, `notes`, CSRF. Catatan penolakan wajib. Backend `campgoProcess()` melakukan transaksi, validasi ulang dan log aktivitas.

- Refund: H-3 atau lebih 100%; H-1–H-2 50%; hari H atau lewat 0%. Basis tanggal pengajuan (hari kalender) dan pembayaran sewa/perpanjangan yang sudah paid. Nominal `refund_amount` dari form lama diabaikan. Input nominal manual sudah dihapus dari revisi form Staff; estimasi dihitung sistem. Pembayaran waiting_verification harus diverifikasi atau ditolak sebelum approval; refund tetap mengikuti H saat pengajuan. Refund administratif, bukan transfer sungguhan. Staff/Admin dapat menandai refund pending selesai dengan `action=refund_completed`, `id`, `notes` melalui modul cancellations.
- Perpanjangan: tarif historis per hari x hari tambahan; approval memperbarui tanggal dan rincian booking, membuat payment `extension` unpaid dengan kanal awal. Tidak menghitung ulang harga katalog. Penagihan dan verifikasi menggunakan modul Irul.
- Reschedule: tanggal baru dan lama memiliki durasi inklusif yang sama. Approval mengubah tanggal booking. Approval mereset delivery_schedule menjadi NULL, delivery_status menjadi not_scheduled dan handled_by menjadi NULL jika jadwal sudah dibuat; mencatat schedule_reset. Pengajuan dan approval ditolak jika pengantaran/serah terima sudah berjalan. Jadwal historis sebelum patch tidak dibetulkan otomatis.
- Booking ongoing tidak diterima oleh handler pembatalan; kebijakan 0% untuk sewa berjalan tidak berarti barang boleh langsung dilepas dari alokasi. Perlu kesepakatan alur pengembalian untuk kasus tersebut.

## 3. Penyesuaian stok (Nisa)

`staff/manage.php?module=equipment`: gunakan form edit yang sudah ada (POST, `id=equipment_id`, field metadata barang, CSRF). Tambahkan field berikut ketika pengguna memang meminta perubahan stok. Jangan kirim `movement_type` untuk edit metadata saja, atau gunakan nilai kosong. Penyesuaian melalui Edit Barang; `staff/stock.php` adalah riwayat baca-saja dengan pencarian nama barang dan pagination.

| `movement_type` | Input | Efek |
|---|---|---|
| `stock_added` | quantity | total bertambah |
| `stock_removed` | quantity | total berkurang dari stok tidak rusak |
| `marked_unavailable` | quantity | unavailable bertambah |
| `restored_available` | quantity | unavailable berkurang |
| `adjustment` | stock_total, stock_unavailable | nilai absolut hasil koreksi |

`notes` wajib untuk semua perubahan; quantity bilangan bulat positif. Backend menolak nilai negatif, unavailable > total, stok tidak berubah, dan pengurangan kapasitas di bawah kebutuhan booking pada periode yang diperiksa. `campgoApplyStockAdjustment($conn, $id, $input)` harus dipanggil dalam transaksi (handler saat ini sudah melakukannya). Riwayat stok menampilkan perubahan dan dapat dicari berdasarkan nama barang. Tampilkan movement_type, waktu, total/unavailable sebelum-sesudah, full_name, movement_notes. Booking tidak mengurangi stok fisik.

## 4. Operasional (Naila/Nisa, koordinasi pemilik halaman)

### Serah terima `staff/deliveries/index.php`

POST `booking_id`, CSRF dan `action` berikut:

| action | Field tambahan |
|---|---|
| schedule | `schedule` (YYYY-MM-DDTHH:mm), `notes` |
| on_the_way | tidak ada; khusus doorstep_delivery yang scheduled |
| handover | `quantity[booking_detail_id]`, `condition[booking_detail_id]` = excellent/good/fair, `handover_notes[booking_detail_id]` (opsional), `identity_type`, `notes` |

Jadwal wajib dalam periode sewa; validasi ulang sebelum on_the_way dan handover. Handover harus dalam periode sewa, booking confirmed, pickup sudah scheduled atau delivery sudah on_the_way. Kuantitas harus sesuai rincian booking. Catat jenis identitas saja (jangan unggah foto/nomor identitas). Hasil: handover_items, deliveries, booking ongoing, activity_logs.

### Pengembalian `staff/returns/index.php`

POST `booking_id`, CSRF, `action=pickup` dengan `method` (customer_returns_to_store/staff_pickup), `schedule`, `address` (wajib staff_pickup). Untuk `action=complete`, gunakan field berikut, indeks **equipment_id**, bukan booking_detail_id. Barang yang sama dari paket dan satuan digabung.

| Field | Aturan |
|---|---|
| good[id], damaged[id], lost[id] | bilangan bulat >=0, jumlah ketiganya sama dengan jumlah disewa |
| checklist_complete[id] | 1 lengkap / 0 tidak lengkap; kirim eksplisit, termasuk 0 |
| condition_notes[id], damage_description[id] | keterangan kondisi; wajib ada keterangan untuk rusak/hilang/tidak lengkap (catatan umum sebagai fallback) |
| replacement_value[id] | nilai penggantian per unit, positif untuk rusak/hilang |
| damage_cost[id] | ganti rugi kerusakan per unit, 0 sampai nilai penggantian per unit |
| notes | catatan pemeriksaan keseluruhan |

Form lama tanpa checklist per item masih memakai default lengkap; Kontrol checklist eksplisit masih perlu dikoordinasikan dengan pemilik tampilan. Konfirmasi pengembalian berarti identitas benar-benar dikembalikan. Backend memproses return_details, stock_movements, returns, deliveries, bookings, payments dan log dalam transaksi. Booking completed tidak dapat diproses ulang. Barang rusak menambah unavailable, barang hilang mengurangi total.

## 5. Denda (Irul dan Naila)

`campgoLateFee()` = min(50% tarif harian historis x hari terlambat, subtotal sewa); ongkos antar tidak termasuk. `campgoReplacementCost()` = rusak x ganti rugi per unit + hilang x nilai ganti per unit. `return_details.replacement_cost` menyimpan total ganti rugi per baris, bukan nilai per unit. `returns.late_fee` hanya denda keterlambatan. Jika total > 0, handler memanggil `buatPembayaranDenda($conn,$bookingId,$jumlah)` dari `includes/payment_service.php`, default transfer, channel NULL sampai dipilih saat upload. Tidak membuat tagihan jika nol. Cegah tagihan ganda. Tagihan tercatat `payment_type=penalty`, `payment_status=unpaid`.

Integrasi Customer sudah menampilkan rincian denda dan tautan `customer/booking/bayar_tambahan.php?code=...` pada detail booking. Upload/verifikasi pembayaran tambahan terintegrasi dengan modul Irul; booking completed tetap dapat membayar penalty tanpa mengubah status booking. Label detail transaksi sudah memakai Denda dan Ganti Rugi; halaman bayar tambahan masih perlu konsistensi istilah.

## 6. Dashboard, laporan, dan log

Dashboard Nisa dipertahankan. `admin/reports/index.php` menambah penerimaan sewa/perpanjangan/denda terverifikasi, refund administratif disetujui, dan nilai pemeriksaan. Penerimaan berdasarkan waktu pembayaran/verifikasi; refund berdasarkan persetujuan; pemeriksaan berdasarkan selesai pengembalian. Tidak menjumlahkan denda belum dibayar atau refund kembali ke penerimaan. `admin/logs/index.php` dipertahankan. Pencatatan login termasuk modul Irul.

## 7. Peninjauan dan koreksi ganti rugi Admin

`includes/return_review_service.php` menyediakan data pemeriksaan serta `campgoCorrectDamage()` khusus Admin. Staff mengisi nilai penggantian per unit dan nominal kerusakan per unit ketika barang rusak/hilang; sistem menghitung total. Nilai penggantian harus positif jika rusak/hilang; biaya kerusakan dapat nol tetapi harus diisi jika rusak, dan tidak boleh melebihi nilai penggantian. `replacement_cost` adalah total per baris. Admin hanya mengoreksi komponen kerusakan, bukan jumlah barang, nilai kehilangan, atau denda keterlambatan. Koreksi hanya untuk booking completed dengan satu tagihan penalty unpaid tanpa bukti/waktu pembayaran, rincian lengkap, alasan koreksi, dan nominal yang valid. Transaksi mengubah rincian dan tagihan sekaligus serta menulis audit nilai sebelum/sesudah. Stok tidak berubah akibat koreksi. Data lama dengan rincian NULL tidak dikoreksi melalui alur ini. Detail transaksi Staff/Admin dan Customer menampilkan rincian pemeriksaan; total tagihan Customer mengikuti hasil koreksi.

## 8. Hasil pengujian lokal 6–7 Desember 2026

24 dari 25 tahapan pengujian utama selesai menurut checklist pengujian lokal; satu tahap Manajemen Akun/hak akses ditunda. Ini bukan persentase cakupan kode atau keamanan. Bukti berupa screenshot aplikasi dan phpMyAdmin yang dikirim Adel. Nominal di bawah adalah data dummy.

| Tahap | Hasil utama |
|---|---|
| 1–8 Inventaris | CRUD kategori, barang, paket, isi paket, kontak; penyesuaian, cek stok periode, riwayat — diuji melalui panel. |
| 9 Pembatalan | H-4 Rp120.000 refund penuh; H-2 EA248 Rp40.000 dari Rp80.000; H-0 Rp0; penolakan; refund administratif selesai; P28LF verifikasi dahulu lalu refund 50%. |
| 10 Perpanjangan | SXZFP: 10–12 menjadi 10–14 Desember, Rp80.000 tambahan, dibayar dan diverifikasi; stok kurang ditolak; penolakan tidak menambah tagihan. |
| 11 Reschedule | SXZFP menjadi 18–22 Desember, durasi tetap; stok periode lama dilepas, periode baru dialokasikan; durasi berbeda/stok kurang ditolak; LLVFE ditolak. |
| 12 Serah terima | Q57XU pickup dan YSMH4 delivery, jadwal, checklist, jenis identitas, status selesai penyerahan. |
| 13 Pengembalian baik | Q57XU kembali baik, alokasi dilepas. |
| 14–15 Pengembalian rusak/hilang dan tagihan | YSMH4: 1 baik, 1 rusak, 1 hilang; total ganti rugi Rp200.000, unpaid; stok 20 menjadi 19, unavailable 1 menjadi 2. |
| 16 Koreksi Admin | VDT5X: 1 rusak, 1 hilang; Rp200.000 menjadi Rp180.000 (kerusakan 50.000 menjadi 30.000; kehilangan 150.000); stok 18/3 tetap setelah koreksi; log tercatat; batas input browser diuji. |
| 17 Denda | E7LK4: kembali 6 Desember, batas 26 November, terlambat 10 hari; denda maksimal Rp180.000; barang baik; tagihan unpaid. |
| 18 Pembayaran tambahan | VDT5X upload, verifikasi, lunas Rp180.000; total Rp260.000, sisa Rp0; form koreksi tidak tersedia setelah upload dan lunas. |
| 19 Artikel | Tambah, edit, publikasi, detail Customer, draft disembunyikan dari daftar, hapus dummy. |
| 20–21 Dashboard | Staff/Admin konsisten pada 18 reservasi, 8 jenis barang, penerimaan Rp3.389.000 pada saat pengujian. |
| 22 Laporan | Filter November–Desember; penerimaan Rp3.389.000, nilai booking terkonfirmasi Rp2.889.000; rincian refund dan hasil pemeriksaan terpisah. |
| 23 Log | Pencarian VDT5X menghasilkan 7 catatan, termasuk koreksi dan verifikasi. |
| 24 Manajemen Akun/hak akses | Ditunda, belum dinyatakan lulus. |
| 25 Integrasi DB | Screenshot return_details dan payments: return detail #11 nilai 150000/30000/180000; payment #14 paid 80000, #19 unpaid 200000, #21 paid 180000, #22 unpaid 180000. |
| Tambahan: jadwal | LLVFE: tanggal 12 dan 17 Desember ditolak, 15 Desember diterima. Booking dummy baru: reschedule 25–26 menjadi 28–29 Desember, jadwal lama kosong dan status belum dijadwalkan. |

### Batas pengujian dan tindak lanjut

- Uji request langsung untuk role, CSRF, kepemilikan booking, nominal kosong/negatif dan batas maksimal; validasi form browser bukan bukti validasi server diuji.
- Uji clean install SQL utama di database terpisah; migrasi 02 pada database lama sudah berhasil.
- Uji denda sebelum batas maksimal; uji reschedule saat pengantaran berjalan dan akses URL artikel draft.
- Koordinasi dengan Irul: booking ongoing yang melewati akhir sewa berpotensi tidak terhitung pada periode selanjutnya; stok fisik bisa berkurang setelah booking terkonfirmasi. Perlu penanganan kekurangan stok dan pengecekan saat penyerahan. Uji benturan pengajuan pending dan tagihan perpanjangan belum lunas.
- Jadwal QHEBZ yang tersimpan sebelum patch perlu diatur ulang manual sesuai periode 27–29 Desember; patch bukan migrasi data historis.
- Periksa kasus pembatalan ongoing, refund administratif, dan pembayaran yang sudah diunggah tetapi belum diverifikasi; jangan mentransfer dana sungguhan melalui simulasi.

## 9. Koordinasi anggota

| Anggota | Catatan |
|---|---|
| Nisa (Frontend 2) | Rapikan tombol mulai pengantaran, format tanggal, input nominal, tabel pemeriksaan, form pengajuan, dan label log berbahasa Indonesia. |
| Naila (Frontend 1) | Rapikan artikel, placeholder gambar, footer, tanggal detail booking, halaman pembayaran awal/tambahan dan istilah Denda dan Ganti Rugi. |
| Irul (Backend 2) | Konsistensi sumber rekening/kanal pembayaran, integrasi verifikasi tambahan, stok barang terlambat kembali; koordinasi migrasi. |

Pembagian ini adalah catatan koordinasi, bukan pemindahan tanggung jawab sepihak. Beberapa halaman PHP memuat backend dan frontend sekaligus; koordinasikan sebelum mengedit file yang sama.

## 10. File revisi dan Git

File utama yang perlu diperiksa sebelum stage (daftar berdasarkan paket revisi, bukan hasil git status lokal):

- `database/campgo_db.sql`, `database/migrasi_02_rincian_ganti_rugi.sql`, `docs/ERD_CAMPGO.md`, `docs/BACKEND_ADEL.md`.
- `includes/rental_operations_service.php`, `includes/inventory_service.php`, `includes/return_review_service.php`, `includes/inventory_navigation.php`, `includes/stock_history_view.php`, `includes/panel_header.php`.
- `customer/booking/proses_pembatalan.php`, `customer/booking/proses_perpanjangan.php`, `customer/booking/proses_reschedule.php`, `customer/history/detail.php`.
- `staff/manage.php`, `staff/stock.php`, `staff/requests.php`, `staff/deliveries/index.php`, `staff/returns/index.php`, `staff/transactions/detail.php`, `admin/reports/index.php`.

Jalankan `git status --short`, `git diff --stat`, `git diff --check` dan review diff sebelum stage. Jangan commit backup SQL, file duplikat, bukti transfer/gambar dummy, atau konfigurasi rahasia. Commit SQL/ERD awal sudah dibuat terpisah menurut riwayat kerja; periksa status aktual. Setelah review, commit perubahan yang relevan, sinkronkan dengan develop, push branch `feature/admin-inventory` dan buat PR. Informasikan migrasi 02 dan perubahan halaman bersama ke anggota. Jangan mengklaim push/merge sebelum benar-benar dilakukan.
