<?php
$base='ntt_admin/index?branch_id='.(int)$branch;
$target=$url.($detail?'&id='.(int)$detail['id']:'');
$open=static function($action) use ($target,$nonce) {
    echo form_open($target,['class'=>'form-inline'],['action'=>$action,'nonce'=>$nonce]);
};
$grid=static function($data) {
    if (!$data) { echo '<p>No records</p>'; return; }
    echo '<div class="table-responsive"><table class="table table-striped"><thead><tr>';
    foreach (array_keys($data[0]) as $key) echo '<th>'.html_escape(str_replace('_',' ',$key)).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($data as $line) {
        echo '<tr>';
        foreach ($line as $value) echo '<td>'.html_escape((string)$value).'</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
};
?>
<section class="panel">
<header class="panel-heading"><h2 class="panel-title">NTT DATA · Branch <?=(int)$branch?></h2></header>
<div class="panel-body">
<p><?php foreach (['uat','production'] as $mode): ?>
<a class="btn <?=$env===$mode?'btn-primary':'btn-default'?>" href="<?=html_escape(base_url($base.'&env='.$mode))?>"><?=strtoupper($mode)?></a>
<?php endforeach ?></p>
<p>Checkout is <b><?=$settings['enabled']?html_escape(strtoupper($settings['environment']).' / '.$settings['product']):'disabled'?></b>.
UAT never credits school fees.</p>
<?php if ($canEdit && !$detail):
$open('settings'); ?>
<?=form_dropdown('product',['NSE'=>'NSE','BSE'=>'BSE'],$settings['product'],'class="form-control"')?>
<label><input name="enabled" value="1" type="checkbox" <?=$settings['enabled'] && $settings['environment']===$env?'checked':''?>> Enable <?=strtoupper($env)?> checkout</label>
<button class="btn btn-default">Save branch settings</button></form><hr>
<?php endif ?>
<div class="row">
<?php foreach (['all','success','failed','pending','cancelled','review'] as $key): ?>
<div class="col-sm-2"><small><?=ucfirst($key)?></small><h3><?=$key==='all'?array_sum(array_column($summary,'n')):(int)($summary[$key]['n'] ?? 0)?></h3></div>
<?php endforeach ?>
</div>
<p>Gross successful collection · ₹<?=html_escape($summary['success']['total'] ?? '0.00')?> before refunds</p>
<?php if ($detail): ?>
<a href="<?=html_escape(base_url($url))?>">← All transactions</a>
<h4><?=html_escape($detail['merchant_ref'])?></h4>
<?php $grid([$detail]); if ($canEdit):
$open('verify'); if (!$detail['atom_id']): ?>
<input class="form-control" name="atom" placeholder="Verified Atom transaction ID" pattern="[1-9][0-9]{0,24}" required>
<?php endif ?>
<button class="btn btn-default">Re-query payment</button></form>
<?php if (in_array($detail['status'],['success','review'],true)):
$open('refund'); ?>
<input type="hidden" name="reference" value="<?=bin2hex(random_bytes(16))?>">
<input name="amount" type="number" class="form-control" step=".01" min=".01" max="<?=html_escape($detail['amount'])?>" required placeholder="Refund INR">
<button class="btn btn-danger" onclick="return confirm('Submit this refund to <?=strtoupper($env)?>?')">Initiate refund</button>
</form>
<?php $open('refund_status'); ?><button class="btn btn-default">Refresh refund status</button></form>
<?php endif; if ($detail['atom_id']): $open('settlement'); ?>
<button class="btn btn-default">Fetch settlement</button></form>
<?php endif; endif; else: ?>
<form class="form-inline" method="get" action="<?=base_url('ntt_admin/index')?>">
<?=form_hidden(['branch_id'=>$branch,'env'=>$env])?>
<input class="form-control" name="q" placeholder="Merchant or Atom ID" value="<?=html_escape($q)?>">
<?=form_dropdown('status',[''=>'All statuses']+array_combine(array_keys($summary),array_keys($summary)),$status,'class="form-control"')?>
<button class="btn btn-primary">Search</button></form>
<div class="table-responsive"><table class="table table-striped">
<thead><tr><th>Created</th><th>Merchant reference</th><th>Atom ID</th><th>INR</th><th>Status</th><th>Code</th></tr></thead>
<tbody><?php foreach (array_slice($rows,0,50) as $row): ?>
<tr><td><?=$row['created_at']?></td><td><a href="<?=html_escape(base_url($url.'&id='.$row['id']))?>"><?=html_escape($row['merchant_ref'])?></a></td>
<td><?=html_escape($row['atom_id'] ?? '')?></td><td><?=$row['amount']?></td><td><?=$row['status']?></td><td><?=html_escape($row['code'] ?? '')?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php foreach ([-1=>'Previous',1=>'Next'] as $step=>$label):
if ($step<0?$page>1:count($rows)>50): ?>
<a class="btn btn-default" href="<?=html_escape(base_url($url.'&'.http_build_query(['q'=>$q,'status'=>$status,'page'=>$page+$step])))?>"><?=$label?></a>
<?php endif; endforeach; if ($canEdit): $open('date'); ?>
<hr><input type="date" name="date" class="form-control" required>
<button class="btn btn-default">Fetch settlements for date</button></form>
<?php endif; endif ?>
<?php foreach ($tables as $name=>$data): ?>
<h4><?=ucwords(str_replace('_',' ',$name))?></h4>
<?php $grid($data); endforeach ?>
</div></section>
