<?php
// Tampilan akun Admin. Perubahan role, password, dan status tetap diproses oleh Backend 2.
require_once __DIR__.'/../../includes/auth.php';
requireRole('admin');
$rows=dbFetchAll($conn,'SELECT user_id,full_name,email,phone,role,account_status,created_at FROM users ORDER BY created_at DESC LIMIT 200');
$panelTitle='Manajemen Akun';$activeMenu='akun';$extraCss=['app-pages.css'];
include __DIR__.'/../../includes/panel_header.php';
?>
<div class="page-wrap"><h1>Daftar Akun CampGo</h1><p class="pn-lead">Pantau akun pelanggan dan petugas, serta kelola status akses akun.</p><?=flash_render()?><p>Halaman ini menampilkan akun Customer, Staff, dan Admin. Akun dapat diblokir atau diaktifkan kembali.</p>
<div class="pn-toolbar"><input type="search" aria-label="Cari akun" placeholder="Cari nama, email, atau role..." data-pn-search="pnUsers" data-pn-count="pnUserCount"><span id="pnUserCount" class="muted" aria-live="polite"></span></div><div class="table-scroll"><table class="tbl" id="pnUsers"><tr><th>ID</th><th>Nama</th><th>Email</th><th>Telepon</th><th>Role</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr>
<?php foreach($rows as $r):?><tr data-pn-row><td><?=(int)$r['user_id']?></td><td><?=h($r['full_name'])?></td><td><?=h($r['email'])?></td><td><?=h($r['phone']??'-')?></td><td><?=h($r['role'])?></td><td><span class="badge badge-<?= $r['account_status']==='active'?'confirmed':'rejected' ?>"><?=h($r['account_status']==='active'?'Aktif':$r['account_status'])?></span></td><td><?=h($r['created_at'])?></td><td><?php if((int)$r['user_id']!==currentUserId()):$aktif=$r['account_status']==='active';?><form method="POST" action="proses_status.php"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=(int)$r['user_id']?>"><button class="btn <?=$aktif?'btn-danger':''?>" name="aksi" value="<?=$aktif?'blokir':'aktifkan'?>" type="submit"><?=$aktif?'Blokir':'Aktifkan'?></button></form><?php else:?>-<?php endif;?></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="8">Belum ada akun.</td></tr><?php endif;?><tr data-pn-no-match hidden><td colspan="8" class="pn-empty">Tidak ada hasil pencarian.</td></tr></table></div></div>
<?php include __DIR__.'/../../includes/panel_footer.php'; ?>
