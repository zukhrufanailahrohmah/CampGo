<?php
$stockLabels=['stock_added'=>'Tambah barang','stock_removed'=>'Kurangi barang','marked_unavailable'=>'Rusak / Maintenance','restored_available'=>'Selesai maintenance','adjustment'=>'Koreksi stok'];
?>
<div class="table-scroll"><table class="tbl"><thead><tr><th>Waktu</th><?php if($showStockEquipment): ?><th>Barang</th><?php endif; ?><th>Jenis</th><th>Stok total</th><th>Rusak / Maintenance</th><th>Petugas</th><th>Alasan</th></tr></thead><tbody>
<?php foreach($stockMovements as $m): ?>
<tr><td><?=h(date('d/m/Y H:i',strtotime($m['created_at'])))?></td><?php if($showStockEquipment): ?><td><?=h($m['equipment_name'])?></td><?php endif; ?><td><?=h($stockLabels[$m['movement_type']]??(($m['movement_type']??'')!==''?$m['movement_type']:'Penyesuaian lama (jenis tidak tercatat)'))?></td><td><?=(int)$m['stock_total_before']?> → <?=(int)$m['stock_total_after']?></td><td><?=(int)$m['stock_unavailable_before']?> → <?=(int)$m['stock_unavailable_after']?></td><td><?=h($m['full_name']??'—')?></td><td><?=h($m['movement_notes'])?></td></tr>
<?php endforeach; ?>
<?php if(!$stockMovements): ?><tr><td colspan="<?=$showStockEquipment?7:6?>">Belum ada riwayat perubahan stok.</td></tr><?php endif; ?>
</tbody></table></div>
