<?php
require_once __DIR__.'/rental_operations_service.php';
require_once __DIR__.'/payment_service.php';

function campgoReturnReviewData(mysqli $conn, int $bid): ?array {
    $r=dbFetchOne($conn,"SELECT * FROM returns WHERE booking_id=? AND return_status='completed'",'i',[$bid]);
    if (!$r) return null;
    $items=dbFetchAll($conn,'SELECT rd.*, e.equipment_name FROM return_details rd JOIN equipment e ON e.equipment_id=rd.equipment_id WHERE rd.return_id=? ORDER BY rd.return_detail_id','i',[(int)$r['return_id']]);
    $r['items']=$items;
    $r['compensation']=array_sum(array_column($items,'replacement_cost'));
    return $r;
}
function campgoReviewHasBreakdown(array $item): bool {
    return ($item['replacement_unit_value']??null)!==null && ($item['damage_unit_cost']??null)!==null;
}
function campgoReviewPaymentEditable(array $payments): bool {
    $p=array_values(array_filter($payments,static fn($v)=>$v['payment_type']==='penalty'));
    return count($p)===1 && $p[0]['payment_status']==='unpaid' && empty($p[0]['proof_image']) && empty($p[0]['paid_at']);
}
function campgoReviewLog(mysqli $conn,string $action,string $table,int $id,string $notes): void {
    dbExecute($conn,'INSERT INTO activity_logs (user_id,action,target_table,target_id,description,ip_address) VALUES (?,?,?,?,?,?)','ississ',[currentUserId(),$action,$table,$id,$notes,$_SERVER['REMOTE_ADDR']??null]);
}
function campgoCorrectDamage(mysqli $conn,int $bid,array $costs,string $reason): string {
    if (($_SESSION['role']??'')!=='admin') campgoFail('Hanya Admin dapat mengoreksi ganti rugi.');
    $reason=campgoText($reason,1000,true);
    return campgoTransact($conn,function()use($conn,$bid,$costs,$reason){
        $b=dbFetchOne($conn,'SELECT * FROM bookings WHERE booking_id=? FOR UPDATE','i',[$bid]);
        if (!$b || $b['booking_status']!=='completed') campgoFail('Booking belum selesai.');
        $r=dbFetchOne($conn,"SELECT * FROM returns WHERE booking_id=? AND return_status='completed' FOR UPDATE",'i',[$bid]);
        if (!$r) campgoFail('Pemeriksaan pengembalian tidak ditemukan.');
        $rid=(int)$r['return_id'];
        $payments=dbFetchAll($conn,"SELECT * FROM payments WHERE booking_id=? AND payment_type='penalty' FOR UPDATE",'i',[$bid]);
        if (!campgoReviewPaymentEditable($payments)) campgoFail('Koreksi hanya untuk satu tagihan denda belum dibayar dan belum memiliki bukti.');
        $items=dbFetchAll($conn,'SELECT * FROM return_details WHERE return_id=? ORDER BY return_detail_id FOR UPDATE','i',[$rid]);
        if (!$items) campgoFail('Rincian pengembalian kosong.');
        $total=campgoAmount($r['late_fee']); $changes=[]; $expected=[];
        foreach($items as $i){
            $id=(int)$i['return_detail_id']; $d=(int)$i['quantity_damaged']; $l=(int)$i['quantity_lost'];
            if (!campgoReviewHasBreakdown($i)) { $total=campgoAmount($total+(float)$i['replacement_cost']); continue; }
            $unit=campgoAmount($i['replacement_unit_value']); $old=campgoAmount($i['damage_unit_cost']);
            if($d){
                $expected[]=$id;
                if(!array_key_exists($id,$costs)) campgoFail('Nominal koreksi tidak lengkap.');
                $new=campgoAmount($costs[$id]);
                $subtotal=campgoReplacementCost($d,$l,$unit,$new);
                if($new!==$old) $changes[]=[$id,$old,$new,$subtotal];
            } else { $subtotal=campgoAmount($i['replacement_cost']); }
            $total=campgoAmount($total+$subtotal);
        }
        if(count($costs)!==count($expected) || !$changes) campgoFail('Tidak ada koreksi nominal yang valid.');
        $p=$payments[0]; $pid=(int)$p['payment_id'];
        $oldTotal=campgoAmount((float)$r['late_fee']+array_sum(array_column($items,'replacement_cost')));
        if(abs($oldTotal-(float)$p['amount'])>0.001) campgoFail('Tagihan lama tidak sesuai rincian; periksa sebelum koreksi.');
        foreach($changes as [$id,$old,$new,$subtotal]){
            dbExecute($conn,'UPDATE return_details SET damage_unit_cost=?,replacement_cost=? WHERE return_detail_id=?','ddi',[$new,$subtotal,$id]);
            campgoReviewLog($conn,'damage_cost_corrected','return_details',$id,'Booking '.$b['booking_code'].'; per unit '.$old.' -> '.$new.'; Alasan: '.$reason);
        }
        if($total>0){dbExecute($conn,'UPDATE payments SET amount=? WHERE payment_id=?','di',[$total,$pid]);}
        else {dbExecute($conn,'DELETE FROM payments WHERE payment_id=?','i',[$pid]);}
        campgoReviewLog($conn,'penalty_corrected','payments',$pid,'Booking '.$b['booking_code'].'; total '.$oldTotal.' -> '.$total.'; Alasan: '.$reason);
        return 'Koreksi ganti rugi berhasil. Stok tidak diubah.';
    });
}
