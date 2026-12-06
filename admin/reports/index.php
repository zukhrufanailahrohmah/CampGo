<?php
require_once __DIR__.'/../../includes/inventory_service.php';requireRole('admin');
$start=$_GET['start']??date('Y-m-01');$end=$_GET['end']??date('Y-m-d');if(!is_string($start)||!is_string($end)||!parseTanggal($start)||!parseTanggal($end)||$start>$end){$start=date('Y-m-01');$end=date('Y-m-d');}
$summary=dbFetchOne($conn,"SELECT COUNT(*) total,COALESCE(SUM(CASE WHEN booking_status IN ('confirmed','ongoing','completed') THEN total_amount ELSE 0 END),0) nominal FROM bookings WHERE DATE(created_at) BETWEEN ? AND ?",'ss',[$start,$end]);
// Penerimaan bruto berdasarkan waktu verifikasi, dipisahkan menurut jenis pembayaran.
$payments=dbFetchOne($conn,"SELECT COALESCE(SUM(amount),0) nominal,
 COALESCE(SUM(CASE WHEN payment_type='full_payment' THEN amount ELSE 0 END),0) sewa,
 COALESCE(SUM(CASE WHEN payment_type='extension' THEN amount ELSE 0 END),0) perpanjangan,
 COALESCE(SUM(CASE WHEN payment_type='penalty' THEN amount ELSE 0 END),0) denda
 FROM payments WHERE payment_status='paid' AND DATE(COALESCE(verified_at,paid_at,created_at)) BETWEEN ? AND ?",'ss',[$start,$end]);
// Refund tercatat saat pembatalan disetujui, bukan pengeluaran uang nyata.
$refunds=dbFetchOne($conn,"SELECT COALESCE(SUM(refund_amount),0) nominal FROM cancellations WHERE cancellation_status='approved' AND DATE(processed_at) BETWEEN ? AND ?",'ss',[$start,$end]);
// Nilai pemeriksaan, bukan penerimaan pembayaran. Gunakan subquery terpisah agar late_fee tidak berlipat per barang.
$lateFees=dbFetchOne($conn,"SELECT COALESCE(SUM(late_fee),0) nominal FROM returns WHERE return_status='completed' AND DATE(completed_at) BETWEEN ? AND ?",'ss',[$start,$end]);
$compensation=dbFetchOne($conn,"SELECT COALESCE(SUM(rd.replacement_cost),0) nominal FROM return_details rd JOIN returns r ON r.return_id=rd.return_id WHERE r.return_status='completed' AND DATE(r.completed_at) BETWEEN ? AND ?",'ss',[$start,$end]);
$items=dbFetchAll($conn,'SELECT e.equipment_name,e.stock_total,e.stock_unavailable,e.item_condition,c.category_name FROM equipment e JOIN categories c ON c.category_id=e.category_id ORDER BY c.category_name,e.equipment_name');
$damage=dbFetchAll($conn,'SELECT e.equipment_name,SUM(rd.quantity_damaged) damaged,SUM(rd.quantity_lost) lost FROM return_details rd JOIN equipment e ON e.equipment_id=rd.equipment_id JOIN returns r ON r.return_id=rd.return_id WHERE DATE(r.completed_at) BETWEEN ? AND ? GROUP BY rd.equipment_id,e.equipment_name HAVING damaged>0 OR lost>0','ss',[$start,$end]);
$bookings=dbFetchAll($conn,'SELECT booking_code,customer_name,booking_status,total_amount,created_at FROM bookings WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC LIMIT 200','ss',[$start,$end]);
$panelTitle='Laporan';$activeMenu='laporan';$extraCss=['app-pages.css'];include __DIR__.'/../../includes/panel_header.php';?>
<div class="page-wrap"><h1>Laporan Inventaris & Transaksi</h1><p class="pn-lead">Tinjau transaksi, pembayaran dan kondisi inventaris. Inventaris menunjukkan stok saat ini; transaksi dan pemeriksaan mengikuti periode.</p><?=flash_render()?>
<div class="card"><form method="get" class="pn-filter-form"><div class="form-row"><label for="pnStart">Awal periode</label><input id="pnStart" type="date" name="start" value="<?=h($start)?>" required></div><div class="form-row"><label for="pnEnd">Akhir periode</label><input id="pnEnd" type="date" name="end" value="<?=h($end)?>" required></div><button class="btn">Tampilkan</button></form></div>
<div class="pn-stats"><div class="pn-stat"><span>Reservasi dibuat</span><strong><?= (int)$summary['total'] ?></strong><small>Berdasarkan tanggal pembuatan</small></div><div class="pn-stat"><span>Nilai booking terkonfirmasi</span><strong><?=rupiah($summary['nominal'])?></strong><small>Termasuk berjalan dan selesai</small></div><div class="pn-stat"><span>Pembayaran diterima (dummy)</span><strong><?=rupiah($payments['nominal'])?></strong><small>Berdasarkan waktu pembayaran/verifikasi</small></div></div><p class="muted">Pendapatan dummy berdasarkan status pembayaran, bukan laporan akuntansi final.</p>
<h2>Rincian Pembayaran dan Pengembalian</h2>
<div class="table-scroll"><table class="tbl"><tr><th>Indikator</th><th>Nominal</th></tr>
<tr><td>Pembayaran sewa diterima</td><td><?=rupiah($payments['sewa'])?></td></tr>
<tr><td>Pembayaran perpanjangan diterima</td><td><?=rupiah($payments['perpanjangan'])?></td></tr>
<tr><td>Pembayaran denda dan ganti rugi diterima</td><td><?=rupiah($payments['denda'])?></td></tr>
<tr><td>Refund disetujui (catatan dummy)</td><td><?=rupiah($refunds['nominal'])?></td></tr>
<tr><td>Denda keterlambatan hasil pemeriksaan</td><td><?=rupiah($lateFees['nominal'])?></td></tr>
<tr><td>Ganti rugi kerusakan/kehilangan hasil pemeriksaan</td><td><?=rupiah($compensation['nominal'])?></td></tr>
</table></div><p class="muted">Penerimaan berdasarkan waktu verifikasi/pembayaran, refund berdasarkan tanggal persetujuan, dan hasil pemeriksaan berdasarkan tanggal pengembalian selesai. Refund dan nilai pemeriksaan bukan pembayaran yang telah diterima; tidak dijumlahkan kembali ke penerimaan bruto.</p>
<h2>Inventaris</h2><div class="table-scroll"><table class="tbl"><tr><th>Kategori</th><th>Barang</th><th>Total</th><th>Tidak tersedia</th><th>Kondisi</th></tr><?php foreach($items as $e):?><tr><td><?=h($e['category_name'])?></td><td><?=h($e['equipment_name'])?></td><td><?=(int)$e['stock_total']?></td><td><?=(int)$e['stock_unavailable']?></td><td><?=h($e['item_condition'])?></td></tr><?php endforeach;?></table></div>
<h2>Kerusakan & Kehilangan</h2><div class="table-scroll"><table class="tbl"><tr><th>Barang</th><th>Rusak</th><th>Hilang</th></tr><?php foreach($damage as $e):?><tr><td><?=h($e['equipment_name'])?></td><td><?=(int)$e['damaged']?></td><td><?=(int)$e['lost']?></td></tr><?php endforeach;?><?php if(!$damage):?><tr><td colspan="3">Tidak ada laporan pada periode ini.</td></tr><?php endif;?></table></div>
<h2>Transaksi</h2><div class="table-scroll"><table class="tbl"><tr><th>Booking</th><th>Customer</th><th>Status</th><th>Nilai</th><th>Dibuat</th></tr><?php foreach($bookings as $b):?><tr><td><?=h($b['booking_code'])?></td><td><?=h($b['customer_name'])?></td><td><?=h(label_status('booking',$b['booking_status']))?></td><td><?=rupiah($b['total_amount'])?></td><td><?=h($b['created_at'])?></td></tr><?php endforeach;?><?php if(!$bookings):?><tr><td colspan="5" class="pn-empty">Belum ada transaksi pada periode ini.</td></tr><?php endif;?></table></div></div><?php include __DIR__.'/../../includes/panel_footer.php';?>
