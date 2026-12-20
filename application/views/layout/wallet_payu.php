<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Opening PayU Checkout</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;font:15px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,system-ui,sans-serif;background:linear-gradient(135deg,#eef4f8 0%,#f8fafc 50%,#ecfeff 100%);color:#0f172a}
        main{width:100%;max-width:420px;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;padding:32px 28px;text-align:center;box-shadow:0 20px 44px -18px rgba(15,41,66,0.22)}
        .spinner{width:44px;height:44px;margin:0 auto 16px;border-radius:50%;border:3.5px solid #e2e8f0;border-top-color:#0e7490;animation:spin .85s linear infinite}
        @keyframes spin{to{transform:rotate(360deg)}}
        h2{margin:0 0 6px;font-size:20px;font-weight:700;letter-spacing:-0.02em}
        .sub{margin:0 0 20px;font-size:13.5px;color:#64748b}
        .summary{text-align:left;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;margin:0 0 22px;font-size:13.5px;font-variant-numeric:tabular-nums}
        .row{display:flex;justify-content:space-between;align-items:center;margin-bottom:7px;color:#475569}
        .row strong{color:#0f172a}
        .row.discount{color:#059669}
        .row.discount strong{color:#059669}
        .total{display:flex;justify-content:space-between;align-items:center;border-top:1px solid #cbd5e1;margin-top:9px;padding-top:10px;font-size:15px;font-weight:800;color:#0f172a}
        button{width:100%;height:46px;background:linear-gradient(135deg,#0e7490 0%,#0f766e 100%);color:#fff;padding:0 20px;border:0;border-radius:11px;font-size:14.5px;font-weight:700;cursor:pointer;box-shadow:0 8px 18px -8px rgba(14,116,144,0.6)}
        button:hover{filter:brightness(1.05)}
        .note{margin:14px 0 0;font-size:12px;color:#64748b}
    </style>
</head>
<body>
<main>
    <div class="spinner" aria-hidden="true"></div>
    <h2>Redirecting to PayU</h2>
    <p class="sub">Please wait while we securely open the payment page...</p>
    <?php if (!empty($summary)) { ?>
    <div class="summary">
        <div class="row">
            <span>Wallet credit</span>
            <strong>&#8377;<?=html_escape($summary['net_amount'])?></strong>
        </div>
        <?php if (!empty($summary['discount_paise'])) { ?>
        <div class="row discount">
            <span>Discount (<?=(int)$summary['discount_percent']?>%)</span>
            <strong>-&#8377;<?=html_escape($summary['discount_amount'])?></strong>
        </div>
        <?php } ?>
        <div class="row">
            <span><?=html_escape(Whatsapp_wallet_model::CONVENIENCE_FEE_LABEL)?></span>
            <span>&#8377;<?=html_escape($summary['fee_amount'])?></span>
        </div>
        <div class="total">
            <span>Total payable</span>
            <span>&#8377;<?=html_escape($summary['payable_amount'])?></span>
        </div>
    </div>
    <?php } else { ?>
    <div class="summary">
        <div class="total" style="border-top:0;margin-top:0;padding-top:0">
            <span>Wallet top-up</span>
            <span>&#8377;<?=html_escape($payu_fields['amount'])?></span>
        </div>
    </div>
    <?php } ?>
    <form id="payu" method="post" action="<?=html_escape($payu_url)?>">
        <?php foreach ($payu_fields as $field=>$value) { ?>
        <input type="hidden" name="<?=html_escape($field)?>" value="<?=html_escape($value)?>">
        <?php } ?>
        <button type="submit">Continue to PayU</button>
    </form>
    <p class="note">Do not close or refresh this window.</p>
</main>
<script>document.getElementById('payu').submit();</script>
</body>
</html>
