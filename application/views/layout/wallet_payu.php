<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>PayU checkout</title>
    <style>
        body{font:16px system-ui;background:#f3f6fa;color:#17354a;text-align:center;padding:12vh 12px}
        main{max-width:400px;margin:auto;background:white;border-radius:16px;padding:30px}
        button{background:#164d72;color:white;padding:12px 20px;border:0;border-radius:8px;cursor:pointer}
    </style>
</head>
<body>
<main>
    <h2>Opening PayU checkout</h2>
    <p>Wallet top-up &middot; &#8377;<?=html_escape($payu_fields['amount'])?></p>
    <form id="payu" method="post" action="<?=html_escape($payu_url)?>">
        <?php foreach ($payu_fields as $field=>$value) { ?>
        <input type="hidden" name="<?=html_escape($field)?>" value="<?=html_escape($value)?>">
        <?php } ?>
        <button type="submit">Continue to PayU</button>
    </form>
</main>
<script>document.getElementById('payu').submit();</script>
</body>
</html>
