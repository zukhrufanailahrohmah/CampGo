<?php
require_once __DIR__.'/../../includes/rental_operations_service.php';require_once __DIR__.'/../../includes/payment_service.php';requireRole('staff');$back='staff/returns/index.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $postId=filter_var($_POST['booking_id']??null,FILTER_VALIDATE_INT);
 $target=$back.(($_POST['action']??'')==='pickup' && $postId>0?'?booking_id='.$postId:'');
 campgoPost($target);campgoBack($target,function()use($conn){
 $bid=campgoId($_POST['booking_id']??0);$action=$_POST['action']??'';
 return campgoTransact($conn,function()use($conn,$bid,$action){
  $b=dbFetchOne($conn,'SELECT * FROM bookings WHERE booking_id=? FOR UPDATE','i',[$bid]);if(!$b || $b['booking_status']!=='ongoing')campgoFail('Booking tidak dalam masa sewa.');
  $d=dbFetchOne($conn,'SELECT * FROM deliveries WHERE booking_id=? FOR UPDATE','i',[$bid]);if(!$d || !$d['identity_received'] || !$d['handover_at'] || $d['identity_returned_at'] || !in_array($d['delivery_status'],['delivered','picked_up'],true))campgoFail('Serah terima dan jaminan belum tercatat.');
  if($action==='pickup'){
   $method=campgoEnum($_POST['method']??'',['customer_returns_to_store','staff_pickup']);
   $schedule=trim($_POST['schedule']??'');$dt=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$schedule);if(!$dt || $dt->format('Y-m-d\TH:i')!==$schedule)campgoFail('Jadwal tidak valid.');
   $address=$method==='staff_pickup'?campgoText($_POST['address']??'',1000,true):'';
   dbExecute($conn,"UPDATE deliveries SET return_method=?,return_pickup_address=?,return_pickup_schedule=?,return_pickup_status='scheduled',return_handled_by=? WHERE booking_id=?",'sssii',[$method,$address,str_replace('T',' ',$schedule),currentUserId(),$bid]);
  }elseif($action==='complete'){
   $details=dbFetchAll($conn,'SELECT equipment_id,SUM(quantity) qty FROM booking_details WHERE booking_id=? GROUP BY equipment_id','i',[$bid]);if(!$details)campgoFail('Detail barang kosong.');
   $returned=$_POST['good']??[];$damaged=$_POST['damaged']??[];$lost=$_POST['lost']??[];
   $complete=$_POST['checklist_complete']??[];$itemNotes=$_POST['condition_notes']??[];$damageNotes=$_POST['damage_description']??[];
   $unitValues=$_POST['replacement_value']??[];$damageCosts=$_POST['damage_cost']??[];
   foreach([$returned,$damaged,$lost,$complete,$itemNotes,$damageNotes,$unitValues,$damageCosts] as $input)if(!is_array($input))campgoFail('Checklist tidak valid.');
   $condition='good';$notes=campgoText($_POST['notes']??'',2000,false);
   $stockChanges=[];$compensation=0.0;
   $ret=dbFetchOne($conn,'SELECT * FROM returns WHERE booking_id=? FOR UPDATE','i',[$bid]);
   if(!$ret){$rid=dbInsert($conn,"INSERT INTO returns (booking_id,received_by,return_date,return_status) VALUES (?,?,NOW(),'inspection')",'ii',[$bid,currentUserId()]);}
   else {if($ret['return_status']==='completed')campgoFail('Sudah diproses.');$rid=(int)$ret['return_id'];}
   foreach($details as $it){$id=(int)$it['equipment_id'];$g=campgoQty($returned[$id]??null,true);$dmg=campgoQty($damaged[$id]??null,true);$l=campgoQty($lost[$id]??null,true);
    if($g+$dmg+$l!==(int)$it['qty'])campgoFail('Total kondisi barang harus sesuai jumlah dipinjam.');
    // Form lama mengonfirmasi pemeriksaan secara keseluruhan; form baru dapat mengirim checklist per barang.
    $checked=(int)campgoEnum((string)($complete[$id]??'1'),['0','1']);
    $itemNote=campgoText($itemNotes[$id]??$notes,2000,false);
    $damageNote=campgoText($damageNotes[$id]??$itemNote,2000,false);
    if(($dmg || $l || !$checked) && $damageNote==='')campgoFail('Isi keterangan barang rusak, hilang atau tidak lengkap.');
    $cost=campgoReplacementCost($dmg,$l,$unitValues[$id]??null,$damageCosts[$id]??null);
    $unitValue=($dmg || $l)?campgoAmount($unitValues[$id]):0.0;
    $damageUnit=$dmg?campgoAmount($damageCosts[$id]):0.0;
    $compensation=campgoAmount($compensation+$cost);
    if($l)$condition='lost';
    elseif($dmg && $condition!=='lost')$condition='damaged';
    elseif(!$checked && $condition==='good')$condition='incomplete';
    // Stok diubah setelah semua detail berhasil divalidasi.
    if($dmg || $l)$stockChanges[$id]=['damaged'=>$dmg,'lost'=>$l];
    $existing=dbFetchOne($conn,'SELECT return_detail_id FROM return_details WHERE return_id=? AND equipment_id=?','ii',[$rid,$id]);
    if($existing)dbExecute($conn,'UPDATE return_details SET quantity_returned=?,quantity_good=?,quantity_damaged=?,quantity_lost=?,checklist_complete=?,condition_notes=?,damage_description=?,replacement_cost=?,replacement_unit_value=?,damage_unit_cost=? WHERE return_detail_id=?','iiiiissdddi',[$g+$dmg,$g,$dmg,$l,$checked,$itemNote,$damageNote,$cost,$unitValue,$damageUnit,$existing['return_detail_id']]);
    else dbExecute($conn,'INSERT INTO return_details (return_id,equipment_id,quantity_returned,quantity_good,quantity_damaged,quantity_lost,checklist_complete,condition_notes,damage_description,replacement_cost,replacement_unit_value,damage_unit_cost) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)','iiiiiiissddd',[$rid,$id,$g+$dmg,$g,$dmg,$l,$checked,$itemNote,$damageNote,$cost,$unitValue,$damageUnit]);
   }
   // Sinkronisasi inventaris atas barang rusak/hilang, dalam transaksi pengembalian yang sama.
   // Booking yang sudah completed ditolak di awal sehingga stok tidak dapat disesuaikan dua kali.
   ksort($stockChanges, SORT_NUMERIC); // urutan lock konsisten
   foreach($stockChanges as $equipmentId=>$change){
    $eq=dbFetchOne($conn,'SELECT equipment_id,stock_total,stock_unavailable FROM equipment WHERE equipment_id=? FOR UPDATE','i',[$equipmentId]);
    if(!$eq)campgoFail('Perlengkapan pengembalian tidak ditemukan.');
    $oldTotal=(int)$eq['stock_total'];$oldUnavailable=(int)$eq['stock_unavailable'];
    $newTotal=$oldTotal-$change['lost'];
    $newUnavailable=$oldUnavailable+$change['damaged'];
    if($newTotal<0 || $newUnavailable>$newTotal){
     campgoFail('Stok barang #'.$equipmentId.' tidak cukup untuk memproses barang rusak/hilang. Periksa inventaris terlebih dahulu.');
    }
    dbExecute($conn,'UPDATE equipment SET stock_total=?,stock_unavailable=? WHERE equipment_id=?',
      'iii',[$newTotal,$newUnavailable,$equipmentId]);
    $type=$change['lost'] && $change['damaged'] ? 'adjustment' : ($change['lost'] ? 'stock_removed' : 'marked_unavailable');
    $movementNotes='Pengembalian booking '.$b['booking_code'].'; rusak '.$change['damaged'].' unit, hilang '.$change['lost'].' unit. Return ID '.$rid;
    dbInsert($conn,'INSERT INTO stock_movements (equipment_id,movement_type,stock_total_before,stock_total_after,stock_unavailable_before,stock_unavailable_after,movement_notes,changed_by) VALUES (?,?,?,?,?,?,?,?)',
      'isiiiisi',[$equipmentId,$type,$oldTotal,$newTotal,$oldUnavailable,$newUnavailable,$movementNotes,currentUserId()]);
   }
   $late=max(0,(int)(new DateTimeImmutable($b['end_date']))->diff(new DateTimeImmutable('today'))->format('%r%a'));
   $lateFee=campgoReturnLateFee($conn,$b,$late);
   $penalty=campgoAmount($lateFee+$compensation);
   if($penalty>0){
    $existingPenalty=dbFetchOne($conn,"SELECT payment_id FROM payments WHERE booking_id=? AND payment_type='penalty' LIMIT 1 FOR UPDATE",'i',[$bid]);
    if($existingPenalty)campgoFail('Tagihan denda sudah ada; periksa transaksi sebelum menyelesaikan pengembalian.');
    $paymentId=buatPembayaranDenda($conn,$bid,$penalty);
    campgoLog($conn,'penalty_created','payments',$paymentId,'Booking '.$b['booking_code'].'; keterlambatan '.$lateFee.'; ganti rugi '.$compensation);
   }
   dbExecute($conn,"UPDATE returns SET return_status='completed',general_condition=?,late_days=?,late_fee=?,inspection_notes=?,completed_at=NOW(),received_by=?,return_date=NOW() WHERE return_id=?",'sidsii',[$condition,$late,$lateFee,$notes,currentUserId(),$rid]);
   dbExecute($conn,"UPDATE deliveries SET identity_returned_at=NOW(),return_pickup_status='completed',return_pickup_at=NOW(),return_handled_by=?,return_method=COALESCE(return_method,'customer_returns_to_store') WHERE booking_id=?",'ii',[currentUserId(),$bid]);
   dbExecute($conn,"UPDATE bookings SET booking_status='completed' WHERE booking_id=?",'i',[$bid]);
  }else campgoFail('Aksi tidak tersedia.');
  if($action==='complete')campgoLog($conn,$action,'returns',$rid,'Booking '.$b['booking_code']);else campgoLog($conn,$action,'deliveries',(int)$d['delivery_id'],'Jadwal pengembalian '.$b['booking_code']);return 'Pengembalian berhasil diperbarui.';
 });
});}
$rows=dbFetchAll($conn,"SELECT b.*,d.return_method,d.return_pickup_status,d.return_pickup_schedule,d.return_pickup_address,d.identity_received FROM bookings b LEFT JOIN deliveries d ON d.booking_id=b.booking_id WHERE b.booking_status='ongoing' ORDER BY b.end_date LIMIT 100");
$selectedId=filter_input(INPUT_GET,'booking_id',FILTER_VALIDATE_INT) ?: 0;
$returnMethodLabel=static fn($v)=>['customer_returns_to_store'=>'Customer kembali ke toko','staff_pickup'=>'Staff jemput'][$v??'']??'Belum diatur';
$returnStatusLabel=static fn($v)=>['not_required'=>'Belum diperlukan','pending'=>'Menunggu penjadwalan','scheduled'=>'Terjadwal','completed'=>'Selesai'][$v??'']??'Belum dijadwalkan';
$selected=null;
foreach($rows as $candidate){if((int)$candidate['booking_id']===$selectedId){$selected=$candidate;break;}}
$panelTitle='Pengembalian';$activeMenu='pengembalian';$extraCss=['app-pages.css'];include __DIR__.'/../../includes/panel_header.php';?>
<div class="page-wrap"><h1>Pengembalian dan Pemeriksaan Barang</h1><p class="pn-lead">Periksa jumlah dan kondisi barang sebelum menutup transaksi sewa.</p><?=flash_render()?>
<?php if(!$selected):?>
<div class="card"><h2>Daftar Pengembalian</h2><div class="table-scroll"><table class="tbl"><thead><tr><th>Kode Booking</th><th>Customer</th><th>Batas Kembali</th><th>Metode Kembali</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($rows as $b):?><tr><td><?=h($b['booking_code'])?></td><td><?=h($b['customer_name'])?></td><td><?=tgl($b['end_date'])?></td><td><?=h($returnMethodLabel($b['return_method']))?></td><td><?=h($returnStatusLabel($b['return_pickup_status']))?></td><td><a class="btn btn-light" href="?booking_id=<?=(int)$b['booking_id']?>">Periksa</a></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="6" class="pn-empty">Tidak ada pengembalian aktif.</td></tr><?php endif;?></tbody></table></div></div>
<?php endif;?>
<?php if($selected):$b=$selected;$items=dbFetchAll($conn,'SELECT bd.equipment_id,e.equipment_name,SUM(bd.quantity) qty FROM booking_details bd JOIN equipment e ON e.equipment_id=bd.equipment_id WHERE bd.booking_id=? GROUP BY bd.equipment_id,e.equipment_name','i',[$b['booking_id']]);?>
<div class="card"><h2>Informasi pengembalian</h2><dl class="pn-facts">
 <div><dt>Kode booking</dt><dd><?=h($b['booking_code'])?></dd></div><div><dt>Customer</dt><dd><?=h($b['customer_name'])?></dd></div>
 <div><dt>Batas kembali</dt><dd><?=tgl($b['end_date'])?></dd></div><div><dt>Status pengembalian</dt><dd><?=h($returnStatusLabel($b['return_pickup_status']))?></dd></div>
 <div><dt>Metode</dt><dd><?=h($returnMethodLabel($b['return_method']))?></dd></div>
 <div><dt>Jadwal kembali</dt><dd><?=h(empty($b['return_pickup_schedule'])?'Belum diatur':date('d/m/Y H:i',strtotime($b['return_pickup_schedule'])))?></dd></div>
 </dl></div>
 <div class="card"><h2>Atur jadwal pengembalian</h2>
 <?php $method=$b['return_method']??'customer_returns_to_store';$schedule=empty($b['return_pickup_schedule'])?'':str_replace(' ','T',substr($b['return_pickup_schedule'],0,16));$address=$b['return_pickup_address']??'';?>
 <form method="post" class="pn-operation-form"><?=csrf_field()?><input type="hidden" name="booking_id" value="<?=(int)$b['booking_id']?>">
 <div class="pn-field-grid">
 <div class="form-row"><label for="return-method">Metode</label><select name="method" id="return-method"><option value="customer_returns_to_store" <?=$method==='customer_returns_to_store'?'selected':''?>>Customer kembali ke toko</option><option value="staff_pickup" <?=$method==='staff_pickup'?'selected':''?>>Staff jemput</option></select></div>
 <div class="form-row"><label for="return-schedule">Jadwal</label><input type="datetime-local" name="schedule" id="return-schedule" value="<?=h($schedule)?>" required></div>
 <div class="form-row pn-wide" id="return-address-row" <?=$method!=='staff_pickup'?'hidden style="display:none"':''?>><label for="return-address">Alamat jemput</label><input name="address" id="return-address" value="<?=h($address)?>" <?=$method==='staff_pickup'?'required':'disabled'?>></div>
 </div><div class="pn-actions"><button class="btn" name="action" value="pickup">Atur pengembalian</button></div></form></div>
 <script>(function(){const method=document.getElementById('return-method'),row=document.getElementById('return-address-row'),address=document.getElementById('return-address');function update(){const pickup=method.value==='staff_pickup';row.hidden=!pickup;row.style.display=pickup?'':'none';address.disabled=!pickup;address.required=pickup;}method.addEventListener('change',update);update();})();</script>
 <div class="card"><h2>Checklist kondisi kembali</h2>
 <form method="post" class="pn-operation-form"><?=csrf_field()?><input type="hidden" name="booking_id" value="<?=(int)$b['booking_id']?>">
 <p class="pn-notice">Jumlah baik + rusak + hilang harus sama dengan jumlah unit yang dipinjam. Sistem menghitung ganti rugi dan denda keterlambatan saat pengembalian diselesaikan.</p>
 <?php foreach($items as $it):$id=(int)$it['equipment_id'];$qty=(int)$it['qty'];?>
 <section class="pn-item-card" data-pn-return-item data-qty="<?=$qty?>">
 <h3><?=h($it['equipment_name'])?></h3><p class="muted">Jumlah dipinjam: <?=$qty?> unit</p>
 <div class="pn-quantity-grid">
 <div class="form-row"><label for="good-<?=$id?>">Baik</label><input id="good-<?=$id?>" data-good type="number" name="good[<?=$id?>]" required min="0" max="<?=$qty?>" value="<?=$qty?>"></div>
 <div class="form-row"><label for="damaged-<?=$id?>">Rusak</label><input id="damaged-<?=$id?>" data-damaged type="number" name="damaged[<?=$id?>]" min="0" max="<?=$qty?>" value="0" required></div>
 <div class="form-row"><label for="lost-<?=$id?>">Hilang</label><input id="lost-<?=$id?>" data-lost type="number" name="lost[<?=$id?>]" min="0" max="<?=$qty?>" value="0" required></div>
 </div><p class="pn-hint" data-quantity-status aria-live="polite"></p>
 <div class="pn-field-grid">
 <div class="form-row"><label for="complete-<?=$id?>">Kelengkapan barang</label><select id="complete-<?=$id?>" name="checklist_complete[<?=$id?>]"><option value="1">Lengkap</option><option value="0">Tidak lengkap</option></select></div>
 <div class="form-row"><label for="item-note-<?=$id?>">Catatan kondisi (opsional)</label><textarea id="item-note-<?=$id?>" name="condition_notes[<?=$id?>]" rows="2" maxlength="2000"></textarea></div>
 </div>
 <div class="pn-form-section" data-compensation><h3>Rincian nominal ganti rugi</h3><p class="pn-hint">Isi jika barang rusak atau hilang. Nominal kerusakan per unit tidak boleh melebihi nilai penggantian per unit.</p>
 <div class="pn-field-grid">
 <div class="form-row"><label for="replacement-<?=$id?>">Nilai penggantian per unit (Rp)</label><input id="replacement-<?=$id?>" data-replacement type="number" name="replacement_value[<?=$id?>]" min="0" step="0.01" placeholder="Contoh: 150000"></div>
 <div class="form-row"><label for="damage-cost-<?=$id?>">Biaya kerusakan per unit (Rp)</label><input id="damage-cost-<?=$id?>" data-cost type="number" name="damage_cost[<?=$id?>]" min="0" step="0.01" placeholder="Contoh: 50000"></div>
 </div></div>
 <div class="form-row"><label for="damage-note-<?=$id?>">Keterangan kerusakan, kehilangan, atau ketidaklengkapan</label><textarea id="damage-note-<?=$id?>" name="damage_description[<?=$id?>]" rows="2" maxlength="2000" placeholder="Isi bila barang bermasalah; jika memakai catatan umum, salin keterangan terkait ke sini."></textarea></div>
 </section><?php endforeach;?>
 <div class="form-row"><label for="inspection-notes">Catatan pemeriksaan keseluruhan</label><textarea id="inspection-notes" name="notes" placeholder="Ringkasan hasil pemeriksaan" maxlength="2000"></textarea></div>
 <p class="pn-notice pn-notice-warning">Selesaikan pengembalian hanya setelah barang diperiksa dan kartu identitas dikembalikan. Stok dan tagihan akan diperbarui oleh sistem.</p>
 <div class="pn-actions"><button class="btn" name="action" value="complete" onclick="return confirm('Barang sudah diperiksa dan kartu identitas dikembalikan?')">Selesaikan pengembalian</button></div></form></div>
 <script>
 (function(){
  document.querySelectorAll('[data-pn-return-item]').forEach(function(card){
   const good=card.querySelector('[data-good]'), damaged=card.querySelector('[data-damaged]'), lost=card.querySelector('[data-lost]'), replacement=card.querySelector('[data-replacement]'), cost=card.querySelector('[data-cost]'), box=card.querySelector('[data-compensation]'), status=card.querySelector('[data-quantity-status]');
   function update(){
    const d=Number(damaged.value), l=Number(lost.value), needs=d>0||l>0;
    const count=Number(good.value)+d+l, expected=Number(card.dataset.qty);
    status.textContent='Jumlah dicatat: '+count+' dari '+expected+' unit'+(count===expected?' (sesuai)':' (belum sesuai)');
    box.hidden=!needs; replacement.disabled=!needs; replacement.required=needs; replacement.min=needs?'0.01':'0';
    cost.disabled=!(d>0); cost.required=d>0;
    if(needs&&replacement.value!=='') cost.max=replacement.value; else cost.removeAttribute('max');
   }
   [good,damaged,lost,replacement].forEach(el=>el.addEventListener('input',update));
   update();
   card.closest('form').addEventListener('submit', function(){
    card.querySelectorAll('textarea').forEach(el=>{ if(el.value.trim()==='') el.disabled=true; });
   });
  });
 })();
 </script>
<p><a class="btn btn-light" href="index.php">&larr; Kembali ke Daftar Pengembalian</a></p>
<?php endif;?></div><?php include __DIR__.'/../../includes/panel_footer.php';?>
