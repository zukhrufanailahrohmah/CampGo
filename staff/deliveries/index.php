<?php
require_once __DIR__.'/../../includes/inventory_service.php';requireRole('staff');$back='staff/deliveries/index.php';
$deliveryLabel=static fn($status)=>['not_scheduled'=>'Belum dijadwalkan','scheduled'=>'Terjadwal','on_the_way'=>'Dalam perjalanan','picked_up'=>'Sudah diambil','delivered'=>'Sudah diantar'][$status??'not_scheduled']??'Status lain';
if($_SERVER['REQUEST_METHOD']==='POST'){ $postId=filter_var($_POST['booking_id']??null,FILTER_VALIDATE_INT); $target=$back.($postId>0?'?booking_id='.$postId:'');campgoPost($target);campgoBack($target,function()use($conn){
 $booking=campgoId($_POST['booking_id']??0);$action=$_POST['action']??'';
 return campgoTransact($conn,function()use($conn,$booking,$action){
  $b=dbFetchOne($conn,'SELECT * FROM bookings WHERE booking_id=? FOR UPDATE','i',[$booking]);if(!$b || $b['booking_status']!=='confirmed')campgoFail('Booking tidak siap diserahkan.');
  $d=dbFetchOne($conn,'SELECT * FROM deliveries WHERE booking_id=? FOR UPDATE','i',[$booking]);
  if(!$d){dbExecute($conn,'INSERT INTO deliveries (booking_id,fulfillment_method,delivery_address) VALUES (?,?,?)','iss',[$booking,$b['pickup_method'],$b['delivery_address']]);$d=dbFetchOne($conn,'SELECT * FROM deliveries WHERE booking_id=? FOR UPDATE','i',[$booking]);}
  if($d['handover_at'] || $d['identity_received'] || in_array($d['delivery_status'],['delivered','picked_up'],true))campgoFail('Serah terima sudah tercatat.');
  if($action==='schedule'){
    $date=trim($_POST['schedule']??'');$dt=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$date);if(!$dt || $dt->format('Y-m-d\TH:i')!==$date)campgoFail('Jadwal tidak valid.');
   if($dt->format('Y-m-d')<$b['start_date'] || $dt->format('Y-m-d')>$b['end_date'])campgoFail('Jadwal pengambilan atau pengantaran harus berada dalam periode sewa.');
   if(!in_array($d['delivery_status'],['not_scheduled','scheduled'],true))campgoFail('Pengantaran sudah berjalan.');
   dbExecute($conn,"UPDATE deliveries SET delivery_schedule=?,delivery_status='scheduled',handled_by=?,operational_notes=? WHERE booking_id=?",'sisi',[str_replace('T',' ',$date),currentUserId(),campgoText($_POST['notes']??'',1000,false),$booking]);
  }elseif($action==='on_the_way'){
   if(empty($d['delivery_schedule']) || substr($d['delivery_schedule'],0,10)<$b['start_date'] || substr($d['delivery_schedule'],0,10)>$b['end_date'])campgoFail('Atur ulang jadwal sesuai periode sewa sebelum memulai pengantaran.');
   if($d['fulfillment_method']!=='doorstep_delivery' || $d['delivery_status']!=='scheduled')campgoFail('Status pengantaran tidak sesuai.');
   dbExecute($conn,"UPDATE deliveries SET delivery_status='on_the_way',handled_by=? WHERE booking_id=?",'ii',[currentUserId(),$booking]);
  }elseif($action==='handover'){
   if(empty($d['delivery_schedule']) || substr($d['delivery_schedule'],0,10)<$b['start_date'] || substr($d['delivery_schedule'],0,10)>$b['end_date'])campgoFail('Jadwal serah terima tidak sesuai periode sewa. Atur ulang jadwal atau hubungi Admin.');
   if(($d['fulfillment_method']==='doorstep_delivery' && $d['delivery_status']!=='on_the_way') || ($d['fulfillment_method']==='pickup_at_store' && $d['delivery_status']!=='scheduled'))campgoFail('Status serah terima belum sesuai.');
   if(date('Y-m-d')<$b['start_date'] || date('Y-m-d')>$b['end_date'])campgoFail('Serah terima hanya pada periode sewa.');
   $identity=campgoText($_POST['identity_type']??'',60);
   $details=dbFetchAll($conn,'SELECT * FROM booking_details WHERE booking_id=?','i',[$booking]);if(!$details)campgoFail('Tidak ada detail barang.');
   $quantities=$_POST['quantity']??[];$conds=$_POST['condition']??[];$itemNotes=$_POST['handover_notes']??[];if(!is_array($quantities)||!is_array($conds)||!is_array($itemNotes))campgoFail('Checklist tidak valid.');
   foreach($details as $it){$id=(int)$it['booking_detail_id'];$qty=campgoQty($quantities[$id]??null,true);if($qty!==(int)$it['quantity'])campgoFail('Jumlah serah terima harus sesuai jumlah booking.');$cond=campgoEnum($conds[$id]??'', ['excellent','good','fair']);
    $note=campgoText($itemNotes[$id]??'',1000,false);
    // unique check by query, no unique key on booking_detail_id
    $existing=dbFetchOne($conn,'SELECT handover_item_id FROM handover_items WHERE booking_detail_id=?','i',[$id]);
    if($existing)dbExecute($conn,'UPDATE handover_items SET quantity_handed_over=?,condition_at_handover=?,checklist_complete=1,handover_notes=?,checked_by=?,checked_at=NOW() WHERE handover_item_id=?','issii',[$qty,$cond,$note,currentUserId(),$existing['handover_item_id']]);
    else dbExecute($conn,'INSERT INTO handover_items (booking_detail_id,quantity_handed_over,condition_at_handover,checklist_complete,handover_notes,checked_by,checked_at) VALUES (?,?,?,1,?,?,NOW())','iissi',[$id,$qty,$cond,$note,currentUserId()]);
   }
   dbExecute($conn,"UPDATE deliveries SET delivery_status=?,handover_at=NOW(),identity_received=1,identity_type=?,identity_received_at=NOW(),handled_by=?,handover_notes=? WHERE booking_id=?",'ssisi',[$d['fulfillment_method']==='pickup_at_store'?'picked_up':'delivered',$identity,currentUserId(),campgoText($_POST['notes']??'',1000,false),$booking]);
   dbExecute($conn,"UPDATE bookings SET booking_status='ongoing' WHERE booking_id=?",'i',[$booking]);
  }else campgoFail('Aksi tidak tersedia.');
  campgoLog($conn,$action,'deliveries',(int)$d['delivery_id']);return 'Operasional serah terima diperbarui.';
 });
});}
$rows=dbFetchAll($conn,"SELECT b.*,d.delivery_status,d.delivery_schedule,d.identity_received,d.operational_notes FROM bookings b LEFT JOIN deliveries d ON d.booking_id=b.booking_id WHERE b.booking_status IN ('confirmed','ongoing') ORDER BY b.start_date DESC LIMIT 100");
$selectedId=filter_input(INPUT_GET,'booking_id',FILTER_VALIDATE_INT) ?: 0;
$pnScheduleLabel=static fn($v)=>empty($v)?'Belum diatur':date('d/m/Y H:i',strtotime($v));
$selected=null;
foreach($rows as $candidate){if((int)$candidate['booking_id']===$selectedId){$selected=$candidate;break;}}
$panelTitle='Antar Jemput & Serah Terima';$activeMenu='antar-jemput';$extraCss=['app-pages.css'];include __DIR__.'/../../includes/panel_header.php';?>
<div class="page-wrap"><h1>Antar Jemput & Serah Terima</h1><p class="pn-lead">Kelola jadwal pengambilan, pengantaran dan checklist penyerahan perlengkapan.</p><?=flash_render()?>
<?php if(!$selected):?>
<div class="card"><h2>Daftar Pengantaran dan Serah Terima</h2><div class="table-scroll"><table class="tbl"><thead><tr><th>Kode Booking</th><th>Customer</th><th>Metode</th><th>Tanggal Sewa</th><th>Jadwal Serah Terima</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($rows as $b):?><tr><td><?=h($b['booking_code'])?></td><td><?=h($b['customer_name'])?></td><td><?=h(label_status('pickup',$b['pickup_method']))?></td><td><?=tgl($b['start_date'])?> – <?=tgl($b['end_date'])?></td><td><?=h($pnScheduleLabel($b['delivery_schedule']))?></td><td><?=h($deliveryLabel($b['delivery_status']))?></td><td><a class="btn btn-light" href="?booking_id=<?=(int)$b['booking_id']?>">Detail</a></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="7" class="pn-empty">Belum ada booking yang siap diserahkan.</td></tr><?php endif;?></tbody></table></div></div>
<?php endif;?>
<?php if($selected):$b=$selected;$details=dbFetchAll($conn,'SELECT bd.*,e.equipment_name FROM booking_details bd JOIN equipment e ON e.equipment_id=bd.equipment_id WHERE bd.booking_id=?','i',[$b['booking_id']]);?>
<?php $status=$b['delivery_status']??'not_scheduled'; $delivery=$b['pickup_method']==='doorstep_delivery'; ?>
<div class="card"><h2>Informasi Reservasi</h2>
<dl class="pn-facts">
 <div><dt>Kode booking</dt><dd><?=h($b['booking_code'])?></dd></div>
 <div><dt>Customer</dt><dd><?=h($b['customer_name'])?></dd></div>
 <div><dt>Metode</dt><dd><?=h(label_status('pickup',$b['pickup_method']))?></dd></div>
 <div><dt>Status</dt><dd><?=h($deliveryLabel($status))?></dd></div>
 <div><dt>Periode sewa</dt><dd><?=tgl($b['start_date'])?> &ndash; <?=tgl($b['end_date'])?></dd></div>
 <div><dt>Jadwal serah terima</dt><dd><?=h($pnScheduleLabel($b['delivery_schedule']))?></dd></div>
 <?php if($delivery):?><div class="pn-wide"><dt>Alamat pengantaran</dt><dd><?=h($b['delivery_address']??'-')?></dd></div><?php endif;?>
</dl></div>
<div class="card"><h2>Perlengkapan yang harus disiapkan</h2><div class="table-scroll"><table class="tbl"><thead><tr><th>Barang</th><th>Jumlah</th></tr></thead><tbody><?php foreach($details as $it):?><tr><td><?=h($it['equipment_name'])?></td><td><?=(int)$it['quantity']?></td></tr><?php endforeach;?><?php if(!$details):?><tr><td colspan="2">Belum ada rincian barang.</td></tr><?php endif;?></tbody></table></div></div>
<?php if($b['booking_status']==='confirmed'):?>
 <?php if(in_array($status,['not_scheduled','scheduled'],true)):?>
 <div class="card"><h2>Atur jadwal serah terima</h2>
 <form method="post" class="pn-operation-form"><?=csrf_field()?><input type="hidden" name="booking_id" value="<?=(int)$b['booking_id']?>">
  <div class="pn-field-grid">
   <div class="form-row"><label for="schedule"><?= $delivery?'Jadwal pengantaran':'Jadwal pengambilan' ?></label><input id="schedule" type="datetime-local" name="schedule" value="<?=h($b['delivery_schedule']?str_replace(' ','T',substr($b['delivery_schedule'],0,16)):'')?>" required><small class="pn-hint">Jadwal harus berada dalam periode sewa.</small></div>
   <div class="form-row"><label for="notes">Catatan operasional</label><textarea id="notes" name="notes" rows="3"><?=h($b['operational_notes']??'')?></textarea></div>
  </div><div class="pn-actions"><button class="btn" name="action" value="schedule">Simpan jadwal</button></div>
 </form></div><?php endif;?>
 <?php if($b['pickup_method']==='doorstep_delivery' && $b['delivery_status']==='scheduled'):?>
 <div class="card"><h2>Mulai pengantaran</h2><p class="pn-lead">Jadwal sudah ditetapkan. Mulai pengantaran ketika petugas siap berangkat.</p>
 <form method="post" class="pn-operation-form"><?=csrf_field()?><input type="hidden" name="booking_id" value="<?=(int)$b['booking_id']?>"><div class="pn-actions"><button class="btn" name="action" value="on_the_way">Mulai pengantaran</button></div></form></div><?php endif;?>
 <?php if((!$delivery && $status==='scheduled') || ($delivery && $status==='on_the_way')):?>
 <div class="card"><h2>Checklist penyerahan</h2><p class="pn-lead">Pastikan jumlah dan kondisi perlengkapan sesuai dengan reservasi.</p>
 <form method="post" class="pn-operation-form"><?=csrf_field()?><input type="hidden" name="booking_id" value="<?=(int)$b['booking_id']?>">
 <?php foreach($details as $it): $itemId=(int)$it['booking_detail_id']; ?>
  <section class="pn-item-card"><h3><?=h($it['equipment_name'])?></h3><p class="muted">Jumlah booking: <?=(int)$it['quantity']?> unit</p>
   <div class="pn-field-grid">
    <div class="form-row"><label for="handover-qty-<?=$itemId?>">Jumlah diserahkan</label><input id="handover-qty-<?=$itemId?>" type="number" required min="0" max="<?=(int)$it['quantity']?>" value="<?=(int)$it['quantity']?>" name="quantity[<?=$itemId?>]"></div>
    <div class="form-row"><label for="handover-condition-<?=$itemId?>">Kondisi barang</label><select id="handover-condition-<?=$itemId?>" name="condition[<?=$itemId?>]"><option value="excellent">Sangat baik</option><option value="good" selected>Baik</option><option value="fair">Cukup</option></select></div>
   </div><div class="form-row"><label for="handover-note-<?=$itemId?>">Catatan barang (opsional)</label><textarea id="handover-note-<?=$itemId?>" name="handover_notes[<?=$itemId?>]" rows="2" maxlength="1000"></textarea></div>
  </section>
 <?php endforeach;?>
 <div class="pn-field-grid"><div class="form-row"><label for="handover-identity">Jenis kartu identitas jaminan</label><input id="handover-identity" name="identity_type" maxlength="60" required placeholder="Contoh: KTP"><small class="pn-hint">Catat jenis identitas saja, tanpa foto atau nomor identitas.</small></div>
 <div class="form-row"><label for="handover-notes">Catatan serah terima</label><textarea id="handover-notes" name="notes" rows="3"></textarea></div></div>
 <div class="pn-actions"><button class="btn" name="action" value="handover">Konfirmasi serah terima</button></div></form></div><?php endif;?>
<?php else:?><div class="card"><h2>Serah terima selesai</h2><p class="pn-notice">Barang sudah diserahkan. Jaminan identitas: <?=$b['identity_received']?'diterima':'belum tercatat'?>.</p></div><?php endif;?>
<p><a class="btn btn-light" href="index.php">&larr; Kembali ke Daftar Pengantaran dan Serah Terima</a></p>
<?php endif;?></div><?php include __DIR__.'/../../includes/panel_footer.php';?>
