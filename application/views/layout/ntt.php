<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>NTT DATA | School fees</title>
<style>body{font:16px system-ui;background:#eff4f8;color:#203449}main{max-width:420px;margin:12vh auto;padding:32px;background:white;border-radius:16px}button{background:#125894;color:white;border:0;padding:14px 22px;font:inherit;border-radius:8px;cursor:pointer}small{color:#526377}</style>
<main>
<small>NTT DATA · <?=html_escape(strtoupper($environment))?></small>
<h1>School fees</h1>
<?php if ($environment==='uat'): ?><p>Test checkout only. This will not reduce your school balance. Use UAT cards only.</p><?php endif ?>
<p>Reference <?=html_escape($ref)?></p>
<button id="pay">Pay ₹<?=html_escape($amount)?></button>
<p><a href="<?=base_url('userrole/invoice')?>">Back to invoice</a></p>
</main>
<script src="<?=html_escape($script)?>"></script>
<script>
document.getElementById('pay').onclick = function () {
    new AtomPaynetz(<?=json_encode($checkout,JSON_HEX_TAG|JSON_HEX_AMP)?>,<?=json_encode($mode,JSON_HEX_TAG)?>);
};
</script>
</html>
