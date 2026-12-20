<?php defined('BASEPATH') or exit('No direct script access allowed');
// Resolve locally: upstream controllers do not pass a billing flag to this view.
$billing_enabled = Whatsapp_wallet_model::BILLING_ENABLED;
?>
<?php if (!$billing_enabled) { ?><div class="alert alert-warning">Wallet billing and top-ups await explicit activation approval. Existing opted-in AI replies continue without wallet deductions. Balances are preserved; no credit has been added.</div><?php } ?>
<?php if ($notice) { ?><div class="alert alert-success"><?=html_escape($notice)?></div><?php } ?>
<?php if ($error) { ?><div class="alert alert-danger"><?=html_escape($error)?></div><?php } ?>
<?php if ($super) { ?>
<style>
.wa-admin .panel {border:1px solid #dce4ee;border-radius:14px;overflow:hidden;box-shadow:0 4px 14px #162f5109}
.wa-admin .panel-heading,.wa-admin .panel-body {padding:20px}
.wa-admin .panel-heading {border-bottom:1px solid #e3e9f1}
.wa-admin .panel-title {font-size:16px;font-weight:600}
.wa-admin .panel-title i {color:#3878cf;margin-right:7px}
.wa-admin .form-control,.wa-admin .btn {border-radius:8px;min-height:40px}
.wa-admin .btn {padding:9px 15px}
.wa-overview {display:flex;flex-wrap:wrap;gap:20px;align-items:center;background:linear-gradient(110deg,#152e53,#18576e);color:white;padding:24px;border-radius:14px;margin-bottom:20px}
.wa-overview div:first-child {margin-right:auto}
.wa-overview span {display:block;color:#d3e6f5;font-size:13px}
.wa-overview strong {display:block;color:white;font-size:22px;line-height:1.5}
.wa-overview i {margin-right:8px;color:#8ce5d3}
.wa-admin .wa-list {max-height:520px;overflow:auto}
.wa-admin .wa-school {display:flex;align-items:center;gap:12px;padding:16px 0;border-bottom:1px solid #8799ad36;color:inherit;text-decoration:none}
.wa-school b {flex:1;overflow-wrap:anywhere}
.wa-school:hover b,.wa-school i {color:#3878cf}
.wa-school span {font-weight:600;text-align:right}
.wa-school small {display:block;font-weight:400}
.wa-admin .wa-total {font-size:32px;font-weight:700;margin:10px 0 15px}
.wa-admin .table td {vertical-align:middle;padding:12px 8px}
@media(max-width:600px){.wa-overview div:first-child{width:100%}.wa-overview strong{font-size:18px}.wa-admin .panel-body{padding:14px}}
</style>
<div class="wa-overview">
    <div><strong><i class="fas fa-wallet"></i>School wallets</strong><span>WhatsApp AI &middot; &#8377;0.25 per message</span></div>
    <div><span>Schools</span><strong><?=count($branches)?></strong></div>
    <div><span>Combined balance</span><strong>&#8377;<?=number_format(array_sum(array_column($branches,'paise'))/100,2)?></strong></div>
    <div><span>PayU</span><strong><?=html_escape(ucfirst($mode ?: 'Not configured'))?></strong></div>
</div>
<?php } ?>
<div class="row <?=$super?'wa-admin':''?>">
<div class="col-md-5">
<?php if ($super) { ?>
<section class="panel">
    <header class="panel-heading"><h4 class="panel-title"><i class="fas fa-school"></i> Select a school</h4></header>
    <div class="panel-body">
        <form method="get" action="<?=base_url('school_settings/wallet')?>">
            <select name="branch_id" class="form-control" required aria-label="School">
                <option value="">Select school</option>
                <?php foreach ($branches as $item) { ?>
                <option value="<?=(int)$item['id']?>" <?=$branch==$item['id']?'selected':''?>><?=html_escape($item['name'])?></option>
                <?php } ?>
            </select><br><button class="btn btn-primary btn-block">Open wallet</button>
            <?php if ($school) { ?><a class="btn btn-link btn-block" href="<?=base_url('school_settings/wallet')?>">View all schools</a><?php } ?>
        </form>
    </div>
</section>
<?php } ?>
<?php if ($school) { ?>
<section class="panel">
    <header class="panel-heading"><h4 class="panel-title"><?=html_escape($school['name'])?></h4></header>
    <div class="panel-body">
        Available balance
        <h2 class="text-primary wa-total">&#8377;<?=number_format($balance/100,2)?></h2>
        <p><?=number_format(intdiv($balance,25))?> messages at &#8377;0.25 each. Meta and AI charges are separate.</p>
        <?php if ($billing_enabled && $balance<25) { ?><p class="text-danger">Top up to resume WhatsApp AI replies.</p><?php } ?>
        <hr>
        <?php if (!$billing_enabled) { ?>
            Top-ups are not activated.
        <?php } elseif (!$mode) { ?>
            <?=$super?'Set up PayU below to enable top-ups.':'Ask the superadmin to configure PayU to enable top-ups.'?>
        <?php } else { ?>
            <?php if ($mode==='sandbox') { ?><div class="alert alert-warning">Sandbox payments are for testing only. They do not add funds.</div>
            <?php } elseif (in_array(parse_url(base_url(),PHP_URL_HOST),['localhost','127.0.0.1','[::1]'],true)) { ?>
                <div class="alert alert-warning">Production mode on a local address. Open the public HTTPS website for live payments.</div>
            <?php } ?>
            <?=form_open($url)?>
            <input type="hidden" name="action" value="pay">
            <div class="form-group"><label for="rupees">Top-up amount (INR)</label>
                <input class="form-control" id="rupees" name="amount" type="number" min="1" max="99999" step="1" required></div>
            <div class="form-group"><label for="payer-name">First name</label>
                <input class="form-control" id="payer-name" name="payer_name" maxlength="60" autocomplete="given-name" required></div>
            <div class="form-group"><label for="payer-email">Email address</label>
                <input class="form-control" id="payer-email" name="payer_email" type="email" maxlength="100" autocomplete="email" required></div>
            <div class="form-group"><label for="mobile">Mobile number</label>
                <input class="form-control" id="mobile" type="tel" name="phone" pattern="[6-9][0-9]{9}" placeholder="10 digits" required></div>
            <button class="btn btn-primary btn-block">Pay with PayU</button>
            <?=form_close()?>
        <?php } ?>
    </div>
</section>
<?php } ?>
<?php if ($super) { ?>
<section class="panel">
    <header class="panel-heading"><h4 class="panel-title"><i class="fas fa-lock"></i> PayU settings</h4></header>
    <div class="panel-body">
        <p>Applies to all schools. <?= $mode?'Saving replaces the current key and salt. Verify pending payments before changing modes.':'Enter your PayU Payment Gateway credentials.'?></p>
        <?php if (!$billing_enabled) { ?><p class="text-muted">Superadmin can save PayU configuration now; payments and wallet charges remain disabled until separately approved. Saving settings does not activate top-ups or change balances.</p><?php } ?>
        <?=form_open($url,['autocomplete'=>'off'])?>
        <input type="hidden" name="action" value="configure">
        <div class="form-group"><label for="cfmode">Environment</label>
            <select class="form-control" name="mode" id="cfmode">
                <option value="sandbox">Sandbox</option>
                <option value="production" <?=$mode==='production'?'selected':''?>>Production</option>
            </select></div>
        <div class="form-group"><label for="cfapp">Merchant Key</label>
            <input class="form-control" name="app" id="cfapp" required></div>
        <div class="form-group"><label for="cfsecret">Merchant Salt</label>
            <input class="form-control" name="secret" id="cfsecret" type="password" autocomplete="new-password" required></div>
        <button class="btn btn-primary btn-block">Save PayU settings</button>
        <p class="help-block">PayU payment webhook URL (success and failure)</p>
        <code style="overflow-wrap:anywhere"><?=html_escape(base_url('whatsapp_ai/payu_webhook'))?></code>
        <?=form_close()?>
    </div>
</section>
<?php } ?>
</div>
<div class="col-md-7">
<?php if ($super && !$school) { ?>
<section class="panel">
    <header class="panel-heading"><h4 class="panel-title"><i class="fas fa-wallet"></i> School balances</h4></header>
    <div class="panel-body">
        <input type="search" id="wa-search" class="form-control" placeholder="Search schools" aria-label="Search schools">
        <div class="wa-list">
        <?php foreach ($branches as $item) { $funds = (int)$item['paise']; ?>
            <a class="wa-school" href="<?=base_url('school_settings/wallet?branch_id='.(int)$item['id'])?>">
                <b><?=html_escape($item['name'])?></b>
                <span>&#8377;<?=number_format($funds/100,2)?>
                    <small class="<?=$funds<25?'text-danger':'text-success'?>"><?=$funds<25?'Top-up needed':number_format(intdiv($funds,25)).' messages'?></small>
                </span>
                <i class="fas fa-chevron-right"></i>
            </a>
        <?php } ?>
        </div>
        <p id="wa-empty" class="text-center" <?=$branches?'hidden':''?>>No schools found.</p>
    </div>
</section>
<script>
document.getElementById('wa-search').addEventListener('input', function () {
    const query = this.value.trim().toLowerCase();
    let matches = 0;
    document.querySelectorAll('.wa-admin .wa-school').forEach(function (row) {
        const show = row.querySelector('b').textContent.toLowerCase().includes(query);
        row.style.display = show ? '' : 'none';
        if (show) matches++;
    });
    document.getElementById('wa-empty').hidden = matches > 0;
});
</script>
<?php } ?>
<?php if ($school) { ?>
<?php if ($billing_enabled && $pending) { ?>
<section class="panel">
    <header class="panel-heading"><h4 class="panel-title">Pending top-ups</h4></header>
    <div class="panel-body" style="max-height:220px;overflow:auto">
        <p>Closed checkout after paying? Verify your payment here.</p>
        <?php foreach ($pending as $entry) { ?>
        <p><a class="pull-right" href="<?=html_escape(base_url($url.'&order='.rawurlencode($entry['reference'])))?>">Verify payment</a>
            <?=html_escape($entry['created_at'])?> &middot; &#8377;<?=number_format($entry['paise']/100,2)?> (<?=substr($entry['reference'],0,2)==='pu'?'PayU':'Cashfree'?> · <?=html_escape($entry['mode'])?>)</p>
        <?php } ?>
    </div>
</section>
<?php } ?>
<section class="panel">
    <header class="panel-heading"><h4 class="panel-title">Recent transactions</h4></header>
    <div class="panel-body table-responsive">
        <?php if (!$history) { ?>No transactions yet.<?php } else { ?>
        <table class="table table-striped">
            <thead><tr><th>Date</th><th>Reference</th><th>Status</th><th class="text-right">Net (INR)</th></tr></thead>
            <tbody>
            <?php foreach ($history as $entry) { ?>
                <tr><td><?=html_escape($entry['created_at'])?></td>
                    <td style="overflow-wrap:anywhere"><?=html_escape($entry['reference'])?></td>
                    <td><?=html_escape(ucfirst($entry['state']))?></td>
                    <td class="text-right"><?=number_format(in_array($entry['state'],['sent','reserved','credited'])?$entry['paise']/100:0,2)?></td></tr>
            <?php } ?>
            </tbody>
        </table>
        <?php } ?>
    </div>
</section>
<?php } ?>
</div>
</div>
