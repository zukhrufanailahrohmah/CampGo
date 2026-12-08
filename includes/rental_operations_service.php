<?php
require_once __DIR__.'/inventory_service.php';

// Kebijakan refund final: berdasarkan tanggal pengajuan (hari kalender WIB).
// Dana yang belum dibayar tidak menghasilkan refund.
function campgoCancellationRefund(string $startDate, string $requestDate, float $paid): float {
    $start = parseTanggal($startDate);
    $requested = parseTanggal($requestDate);
    if (!$start || !$requested) campgoFail('Tanggal pembatalan tidak valid.');
    $days = (int)$requested->diff($start)->format('%r%a');
    $rate = $days >= 3 ? 1 : ($days >= 1 ? 0.5 : 0);
    return round(max(0, $paid) * $rate, 2);
}

// Ringkasan pembayaran untuk estimasi dan keputusan pembatalan.
function campgoCancellationQuote(mysqli $conn, array $row, bool $lock = false): array {
    $payments = dbFetchAll($conn, "SELECT payment_status, amount FROM payments WHERE booking_id=? AND payment_type IN ('full_payment','extension')" . ($lock ? ' FOR UPDATE' : ''), 'i', [(int)$row['booking_id']]);
    $paid = 0.0;
    $waiting = false;
    foreach ($payments as $payment) {
        if ($payment['payment_status'] === 'paid') $paid += (float)$payment['amount'];
        if ($payment['payment_status'] === 'waiting_verification') $waiting = true;
    }
    $date = substr($row['created_at'], 0, 10);
    return ['waiting' => $waiting, 'paid' => $paid,
        'refund' => campgoCancellationRefund($row['start_date'], $date, $paid),
        'percent' => (int)campgoCancellationRefund($row['start_date'], $date, 100)];
}

// Customer hanya boleh mengajukan pembatalan untuk booking miliknya.
function campgoRequestCancellation(mysqli $conn, int $userId, string $code, string $reason): int {
    $code = campgoText($code, 40);
    $reason = campgoText($reason, 1000);
    return campgoTransact($conn, function () use ($conn, $userId, $code, $reason) {
        $booking = dbFetchOne($conn, 'SELECT booking_id, booking_status FROM bookings WHERE booking_code=? AND user_id=? FOR UPDATE', 'si', [$code, $userId]);
        if (!$booking) campgoFail('Booking tidak ditemukan.');
        if (!in_array($booking['booking_status'], ['pending_payment', 'waiting_verification', 'confirmed'], true)) {
            campgoFail('Booking tidak dapat dibatalkan pada status ini.');
        }
        $bookingId = (int)$booking['booking_id'];
        $existing = dbFetchOne($conn, 'SELECT cancellation_id FROM cancellations WHERE booking_id=? FOR UPDATE', 'i', [$bookingId]);
        if ($existing) campgoFail('Booking ini sudah memiliki pengajuan pembatalan.');
        $id = dbInsert($conn, "INSERT INTO cancellations (booking_id, requested_by, reason, cancellation_status, created_at) VALUES (?,?,?,'pending',?)", 'iiss', [$bookingId, $userId, $reason, date('Y-m-d H:i:s')]);
        campgoLog($conn, 'cancellation_requested', 'cancellations', $id);
        return $id;
    });
}

// Dipakai saat pengajuan dan persetujuan; harga historis, bukan harga katalog.
function campgoExtensionQuote(mysqli $conn, array $booking, string $newEnd): float {
    $newEnd = campgoDate($newEnd);
    if (!in_array($booking['booking_status'], ['confirmed','ongoing'], true)) campgoFail('Booking tidak dapat diperpanjang pada status ini.');
    if ($booking['end_date'] < date('Y-m-d') || $newEnd <= $booking['end_date']) campgoFail('Tanggal pengembalian baru harus setelah tanggal akhir sewa yang masih berlaku.');
    if (hitungHariSewa($booking['start_date'], $newEnd) > MAX_RENTAL_DAYS) campgoFail('Perpanjangan melewati batas durasi.');
    $days = (int)parseTanggal($booking['end_date'])->diff(parseTanggal($newEnd))->days;
    $extraStart = parseTanggal($booking['end_date'])->modify('+1 day')->format('Y-m-d');
    $id = (int)$booking['booking_id'];
    campgoCheckStock($conn, $id, $extraStart, $newEnd);
    $items = dbFetchOne($conn, 'SELECT COALESCE(SUM(unit_price*quantity),0) amount FROM booking_details WHERE booking_id=? AND booking_package_id IS NULL', 'i', [$id]);
    $packs = dbFetchOne($conn, 'SELECT COALESCE(SUM(unit_price*quantity),0) amount FROM booking_packages WHERE booking_id=?', 'i', [$id]);
    return campgoAmount(((float)$items['amount'] + (float)$packs['amount']) * $days);
}

function campgoRequestExtension(mysqli $conn, int $userId, string $code, string $newEnd, string $notes = ''): int {
    $code = campgoText($code, 40);
    $newEnd = campgoDate($newEnd);
    $notes = campgoText($notes, 1000, false);
    return campgoTransact($conn, function () use ($conn, $userId, $code, $newEnd, $notes) {
        $booking = dbFetchOne($conn, 'SELECT * FROM bookings WHERE booking_code=? AND user_id=? FOR UPDATE', 'si', [$code,$userId]);
        if (!$booking) campgoFail('Booking tidak ditemukan.');
        $id = (int)$booking['booking_id'];
        $pending = dbFetchOne($conn, "SELECT extension_id FROM extensions WHERE booking_id=? AND extension_status='pending' LIMIT 1 FOR UPDATE", 'i', [$id]);
        if ($pending) campgoFail('Masih ada pengajuan perpanjangan yang menunggu keputusan.');
        $cancel = dbFetchOne($conn, "SELECT cancellation_id FROM cancellations WHERE booking_id=? AND cancellation_status='pending' LIMIT 1 FOR UPDATE", 'i', [$id]);
        if ($cancel) campgoFail('Masih ada pengajuan pembatalan.');
        $extra = campgoExtensionQuote($conn, $booking, $newEnd);
        $requestId = dbInsert($conn, "INSERT INTO extensions (booking_id,requested_by,old_end_date,requested_end_date,additional_cost,customer_notes,extension_status) VALUES (?,?,?,?,?,?,'pending')", 'iissds', [$id,$userId,$booking['end_date'],$newEnd,$extra,$notes]);
        campgoLog($conn, 'extension_requested', 'extensions', $requestId);
        return $requestId;
    });
}

// Reschedule tidak boleh mereset pengantaran yang sudah berlangsung.
function campgoRescheduleDelivery(mysqli $conn, int $bookingId): ?array {
    $delivery = dbFetchOne($conn, 'SELECT * FROM deliveries WHERE booking_id=? FOR UPDATE', 'i', [$bookingId]);
    if ($delivery && ($delivery['handover_at'] || $delivery['identity_received'] || !in_array($delivery['delivery_status'], ['not_scheduled','scheduled'], true))) {
        campgoFail('Reschedule tidak dapat diproses karena pengantaran atau serah terima sudah berjalan.');
    }
    return $delivery;
}

// Reschedule final: hanya confirmed, pengajuan minimal H-1, durasi tetap.
function campgoRescheduleQuote(mysqli $conn, array $booking, string $start, string $end, string $requested): void {
    if ($booking['booking_status'] !== 'confirmed') campgoFail('Reschedule hanya untuk booking terkonfirmasi.');
    $old = parseTanggal($booking['start_date']);
    $request = parseTanggal($requested);
    if (!$old || !$request || (int)$request->diff($old)->format('%r%a') < 1) campgoFail('Pengajuan reschedule paling lambat H-1.');
    if ($booking['start_date'] < date('Y-m-d')) campgoFail('Periode sewa lama sudah dimulai.');
    validasiPeriode($start, $end);
    if ($start === $booking['start_date'] && $end === $booking['end_date']) campgoFail('Jadwal baru harus berbeda.');
    if (hitungHariSewa($start,$end) !== hitungHariSewa($booking['start_date'],$booking['end_date'])) campgoFail('Durasi sewa harus tetap sama.');
    $id = (int)$booking['booking_id'];
    $used = dbFetchOne($conn, "SELECT reschedule_id FROM reschedules WHERE booking_id=? AND reschedule_status='approved' LIMIT 1 FOR UPDATE", 'i', [$id]);
    if ($used) campgoFail('Reschedule hanya dapat disetujui satu kali.');
    $cancel = dbFetchOne($conn, "SELECT cancellation_id FROM cancellations WHERE booking_id=? AND cancellation_status='pending' LIMIT 1 FOR UPDATE", 'i', [$id]);
    if ($cancel) campgoFail('Masih ada pengajuan pembatalan.');
    $extension = dbFetchOne($conn, "SELECT extension_id FROM extensions WHERE booking_id=? AND extension_status='pending' LIMIT 1 FOR UPDATE", 'i', [$id]);
    if ($extension) campgoFail('Masih ada pengajuan perpanjangan.');
    campgoRescheduleDelivery($conn, $id);
    campgoCheckStock($conn, $id, $start, $end);
}

function campgoRequestReschedule(mysqli $conn, int $userId, string $code, string $start, string $end, string $reason = ''): int {
    $code = campgoText($code, 40);
    $start = campgoDate($start); $end = campgoDate($end);
    $reason = campgoText($reason, 1000, false);
    return campgoTransact($conn, function () use ($conn,$userId,$code,$start,$end,$reason) {
        $booking = dbFetchOne($conn, 'SELECT * FROM bookings WHERE booking_code=? AND user_id=? FOR UPDATE', 'si', [$code,$userId]);
        if (!$booking) campgoFail('Booking tidak ditemukan.');
        $id = (int)$booking['booking_id'];
        $pending = dbFetchOne($conn, "SELECT reschedule_id FROM reschedules WHERE booking_id=? AND reschedule_status='pending' LIMIT 1 FOR UPDATE", 'i', [$id]);
        if ($pending) campgoFail('Masih ada pengajuan reschedule yang menunggu keputusan.');
        campgoRescheduleQuote($conn,$booking,$start,$end,date('Y-m-d'));
        $requestId = dbInsert($conn, "INSERT INTO reschedules (booking_id,requested_by,old_start_date,old_end_date,new_start_date,new_end_date,customer_reason,reschedule_status,created_at) VALUES (?,?,?,?,?,?,?,'pending',?)", 'iissssss', [$id,$userId,$booking['start_date'],$booking['end_date'],$start,$end,$reason,date('Y-m-d H:i:s')]);
        campgoLog($conn,'reschedule_requested','reschedules',$requestId);
        return $requestId;
    });
}

function campgoProcess(mysqli $conn,string $module,int $id,string $action,array $input): string {
 return campgoTransact($conn,function()use($conn,$module,$id,$action,$input){
 if($module==='cancellations'){
  $row=dbFetchOne($conn,'SELECT c.*,b.booking_status,b.start_date FROM cancellations c JOIN bookings b ON b.booking_id=c.booking_id WHERE c.cancellation_id=? FOR UPDATE','i',[$id]);
  if(!$row || $row['cancellation_status']!=='pending')campgoFail('Pengajuan sudah diproses atau tidak ada.');
  if($action==='approve'){
   if(!in_array($row['booking_status'],['pending_payment','waiting_verification','confirmed'],true))campgoFail('Booking tidak dapat dibatalkan pada status ini.');
   $quote=campgoCancellationQuote($conn,$row,true);
   if($quote['waiting'])campgoFail('Verifikasi atau tolak bukti pembayaran di menu Transaksi sebelum menyetujui pembatalan.');
   $refund=$quote['refund'];
   dbExecute($conn,"UPDATE cancellations SET cancellation_status='approved',processed_by=?,processed_at=NOW(),refund_amount=?,refund_status=?,staff_notes=? WHERE cancellation_id=?",'idssi',[currentUserId(),$refund,$refund>0?'pending':'not_required',campgoText($input['notes']??'',1000,false),$id]);
   dbExecute($conn,"UPDATE bookings SET booking_status='cancelled' WHERE booking_id=?",'i',[$row['booking_id']]);
  }elseif($action==='reject')dbExecute($conn,"UPDATE cancellations SET cancellation_status='rejected',processed_by=?,processed_at=NOW(),staff_notes=? WHERE cancellation_id=?",'isi',[currentUserId(),campgoText($input['notes']??'',1000,true),$id]);
  elseif($action==='refund_completed')campgoFail('Selesaikan refund dari pengajuan yang sudah disetujui.');
  else campgoFail('Aksi tidak tersedia.');
 }elseif($module==='extensions'){
  $row=dbFetchOne($conn,'SELECT x.*,b.start_date,b.end_date,b.booking_status FROM extensions x JOIN bookings b ON b.booking_id=x.booking_id WHERE x.extension_id=? FOR UPDATE','i',[$id]);
  if(!$row || $row['extension_status']!=='pending')campgoFail('Pengajuan tidak tersedia.');
  if($action==='approve'){
   $end=campgoDate($row['requested_end_date']);
   if($row['old_end_date']!==$row['end_date'])campgoFail('Tanggal lama tidak sesuai.');
   $cancel=dbFetchOne($conn,"SELECT cancellation_id FROM cancellations WHERE booking_id=? AND cancellation_status='pending' LIMIT 1 FOR UPDATE",'i',[$row['booking_id']]);
   if($cancel)campgoFail('Masih ada pengajuan pembatalan.');
   $extra=campgoExtensionQuote($conn,$row,$end);
   $days=hitungHariSewa($row['start_date'],$end);
   $method=dbFetchOne($conn,"SELECT payment_method,payment_channel FROM payments WHERE booking_id=? AND payment_type='full_payment' AND payment_status='paid' ORDER BY payment_id DESC LIMIT 1",'i',[$row['booking_id']]);
   if(!$method)campgoFail('Pembayaran awal belum terverifikasi.');
   dbExecute($conn,"UPDATE extensions SET extension_status='approved',approved_end_date=?,additional_cost=?,processed_by=?,processed_at=NOW(),staff_notes=? WHERE extension_id=?",'sdisi',[$end,$extra,currentUserId(),campgoText($input['notes']??'',1000,false),$id]);
   dbExecute($conn,'UPDATE bookings SET end_date=?,subtotal=subtotal+?,total_amount=total_amount+? WHERE booking_id=?','sddi',[$end,$extra,$extra,$row['booking_id']]);
   dbExecute($conn,'UPDATE booking_packages SET rental_days=?,subtotal=unit_price*quantity*? WHERE booking_id=?','iii',[$days,$days,$row['booking_id']]);
   dbExecute($conn,'UPDATE booking_details SET rental_days=?,subtotal=CASE WHEN booking_package_id IS NULL THEN unit_price*quantity*? ELSE 0 END WHERE booking_id=?','iii',[$days,$days,$row['booking_id']]);
   if($extra>0){
    dbExecute($conn,"INSERT INTO payments (booking_id,extension_id,payment_method,payment_channel,payment_type,amount,payment_status) VALUES (?,?,?,?,'extension',?,'unpaid')",'iissd',[$row['booking_id'],$id,$method['payment_method'],$method['payment_channel'],$extra]);
   }
  }elseif($action==='reject')dbExecute($conn,"UPDATE extensions SET extension_status='rejected',processed_by=?,processed_at=NOW(),staff_notes=? WHERE extension_id=?",'isi',[currentUserId(),campgoText($input['notes']??'',1000,true),$id]);
  else campgoFail('Aksi tidak tersedia.');
 }elseif($module==='reschedules'){
  $row=dbFetchOne($conn,'SELECT r.*,b.start_date,b.end_date,b.booking_status FROM reschedules r JOIN bookings b ON b.booking_id=r.booking_id WHERE r.reschedule_id=? FOR UPDATE','i',[$id]);
  if(!$row || $row['reschedule_status']!=='pending')campgoFail('Pengajuan tidak tersedia.');
  if($action==='approve'){
   $start=campgoDate($row['new_start_date']);$end=campgoDate($row['new_end_date']);
   if($row['old_start_date']!==$row['start_date'] || $row['old_end_date']!==$row['end_date'])campgoFail('Jadwal booking sudah berubah.');
   campgoRescheduleQuote($conn,$row,$start,$end,substr($row['created_at'],0,10));
   dbExecute($conn,'UPDATE bookings SET start_date=?,end_date=? WHERE booking_id=?','ssi',[$start,$end,$row['booking_id']]);
   $delivery=campgoRescheduleDelivery($conn,(int)$row['booking_id']);
   if($delivery && ($delivery['delivery_schedule'] !== null || $delivery['delivery_status']==='scheduled')){
    dbExecute($conn,"UPDATE deliveries SET delivery_schedule=NULL,delivery_status='not_scheduled',handled_by=NULL WHERE delivery_id=?",'i',[(int)$delivery['delivery_id']]);
    campgoLog($conn,'schedule_reset','deliveries',(int)$delivery['delivery_id'],'Jadwal lama: '.($delivery['delivery_schedule']??'-').'; periode baru: '.$start.' s/d '.$end.'; booking ID '.$row['booking_id']);
   }
   dbExecute($conn,"UPDATE reschedules SET reschedule_status='approved',processed_by=?,processed_at=NOW(),staff_notes=? WHERE reschedule_id=?",'isi',[currentUserId(),campgoText($input['notes']??'',1000,false),$id]);
  }elseif($action==='reject')dbExecute($conn,"UPDATE reschedules SET reschedule_status='rejected',processed_by=?,processed_at=NOW(),staff_notes=? WHERE reschedule_id=?",'isi',[currentUserId(),campgoText($input['notes']??'',1000,true),$id]);
  else campgoFail('Aksi tidak tersedia.');
 }else campgoFail('Modul tidak tersedia.');
 campgoLog($conn,$action,$module,$id);
 return 'Pengajuan berhasil diproses.';
 });
}

// Denda keterlambatan hanya atas tarif sewa, bukan ongkos antar.
function campgoLateFee(float $dailyRate, float $rentalSubtotal, int $lateDays): float {
    return campgoAmount(min(max(0, $rentalSubtotal), max(0, $dailyRate) * 0.5 * max(0, $lateDays)));
}

// Nilai ganti per unit diisi staf; replacement_cost menyimpan total ganti rugi baris.
function campgoReplacementCost(int $damaged, int $lost, $unitValue, $damagePerUnit): float {
    if (!$damaged && !$lost) return 0.0;
    if ($unitValue === null) campgoFail('Isi nilai ganti per unit barang rusak/hilang.');
    $value = campgoAmount($unitValue);
    if ($value <= 0) campgoFail('Nilai ganti barang harus lebih dari nol.');
    if ($damaged && $damagePerUnit === null) campgoFail('Isi ganti rugi kerusakan per unit.');
    $damage = $damaged ? campgoAmount($damagePerUnit) : 0.0;
    if ($damage > $value) campgoFail('Ganti rugi kerusakan tidak boleh melebihi nilai ganti per unit.');
    return campgoAmount($damaged * $damage + $lost * $value);
}

function campgoReturnLateFee(mysqli $conn, array $booking, int $lateDays): float {
    $id = (int)$booking['booking_id'];
    $items = dbFetchOne($conn, 'SELECT COALESCE(SUM(unit_price*quantity),0) amount FROM booking_details WHERE booking_id=? AND booking_package_id IS NULL', 'i', [$id]);
    $packs = dbFetchOne($conn, 'SELECT COALESCE(SUM(unit_price*quantity),0) amount FROM booking_packages WHERE booking_id=?', 'i', [$id]);
    return campgoLateFee((float)$items['amount'] + (float)$packs['amount'], (float)$booking['subtotal'], $lateDays);
}
