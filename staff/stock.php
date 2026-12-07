<?php
require_once __DIR__.'/../includes/inventory_service.php';
requireRole($campgoRequiredRole ?? 'staff');
$back=$campgoCurrentPath ?? 'staff/stock.php';
$inventoryAdmin=($campgoRequiredRole ?? 'staff')==='admin';
$equipmentPath=$inventoryAdmin?'admin/equipment/index.php?module=equipment':'staff/manage.php?module=equipment';
if($_SERVER['REQUEST_METHOD']==='POST'){
 campgoPost($back);
 flash('error','Penyesuaian stok sekarang dilakukan melalui Edit Barang.');
 redirect($equipmentPath);
}
$q=trim(is_string($_GET['q']??null)?$_GET['q']:'');
$where=$q!==''?' WHERE e.equipment_name LIKE ?':'';
$types=$q!==''?'s':'';$params=$q!==''?['%'.$q.'%']:[];
$count=dbFetchOne($conn,'SELECT COUNT(*) AS total FROM stock_movements m JOIN equipment e ON e.equipment_id=m.equipment_id'.$where,$types,$params);
$pageSize=20;$total=(int)($count['total']??0);$pages=max(1,(int)ceil($total/$pageSize));
$page=min($pages,max(1,(int)($_GET['page']??1)));$offset=($page-1)*$pageSize;
$stockMovements=dbFetchAll($conn,'SELECT m.*,e.equipment_name,u.full_name FROM stock_movements m JOIN equipment e ON e.equipment_id=m.equipment_id LEFT JOIN users u ON u.user_id=m.changed_by'.$where.' ORDER BY m.created_at DESC,m.movement_id DESC LIMIT '.$pageSize.' OFFSET '.$offset,$types,$params);
$showStockEquipment=true;
$historyPageUrl=fn(int $p)=>url($back.'?'.http_build_query(['q'=>$q,'page'=>$p]));

$panelTitle='Riwayat Stok';$activeMenu='inventaris';$extraCss=['app-pages.css'];
include __DIR__.'/../includes/panel_header.php';?>
<div class="page-wrap"><h1>Riwayat Stok</h1><p class="pn-lead"><?= $q!=='' ? 'Pencarian: '.h($q) : 'Seluruh barang' ?> · <?= $total ?> catatan</p><?=flash_render()?>
<?php $inventoryActive='stock'; include __DIR__.'/../includes/inventory_navigation.php'; ?>
<p class="pn-notice">Riwayat ini bersifat baca saja. Untuk menambah, mengurangi, atau mengoreksi stok, buka menu <a href="<?=h(url($equipmentPath))?>"><strong>Barang</strong></a> lalu pilih Edit.</p>
<div class="card"><form class="pn-filter-form" method="get" action="<?=h(url($back))?>">
<div class="form-row"><label for="q">Cari barang</label><input type="search" name="q" id="q" value="<?=h($q)?>" placeholder="Cari nama barang..."></div>
<div class="pn-actions"><button class="btn" type="submit">Cari</button> <a class="btn btn-light" href="<?=h(url($back))?>">Reset</a></div></form></div>
<div class="card"><?php include __DIR__.'/../includes/stock_history_view.php'; ?><div class="pn-pagination" aria-label="Navigasi halaman riwayat"><?php if($page>1): ?><a class="btn btn-light" href="<?=h($historyPageUrl($page-1))?>">← Sebelumnya</a><?php endif; ?><span>Halaman <?=$page?> dari <?=$pages?></span><?php if($page<$pages): ?><a class="btn btn-light" href="<?=h($historyPageUrl($page+1))?>">Berikutnya →</a><?php endif; ?></div></div></div>
<?php include __DIR__.'/../includes/panel_footer.php'; ?>
