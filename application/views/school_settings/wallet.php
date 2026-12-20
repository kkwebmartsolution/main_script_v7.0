<?php defined('BASEPATH') or exit('No direct script access allowed');
// Resolve locally: upstream controllers do not pass a billing flag to this view.
$billing_enabled = Whatsapp_wallet_model::BILLING_ENABLED;
$modeLabel = $mode ? ucfirst($mode) : 'Not configured';
$modeTone = $mode === 'production' ? 'success' : ($mode === 'sandbox' ? 'warning' : 'muted');
$msgCount = intdiv((int)$balance, 25);
$isLowBalance = $billing_enabled && (int)$balance < 25;
?>
<style>
.wa-wrap {
    --wa-ink: #0f172a;
    --wa-muted: #64748b;
    --wa-border: #e2e8f0;
    --wa-surface: #ffffff;
    --wa-soft: #f8fafc;
    --wa-brand: #0e7490;
    --wa-brand-dark: #155e75;
    --wa-brand-soft: #ecfeff;
    --wa-success: #059669;
    --wa-success-soft: #ecfdf5;
    --wa-warn: #d97706;
    --wa-warn-soft: #fffbeb;
    --wa-danger: #dc2626;
    --wa-danger-soft: #fef2f2;
    font-size: 14px;
    color: var(--wa-ink);
}
.wa-num { font-variant-numeric: tabular-nums; }

/* Alerts */
.wa-alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 16px;
    border-radius: 12px;
    margin-bottom: 16px;
    font-size: 13.5px;
    line-height: 1.5;
    border: 1px solid transparent;
}
.wa-alert i { margin-top: 2px; font-size: 15px; }
.wa-alert-success { background: var(--wa-success-soft); color: #065f46; border-color: #a7f3d0; }
.wa-alert-danger { background: var(--wa-danger-soft); color: #991b1b; border-color: #fecaca; }
.wa-alert-warning { background: var(--wa-warn-soft); color: #92400e; border-color: #fde68a; }

/* Hero banner */
.wa-hero {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    align-items: center;
    justify-content: space-between;
    padding: 24px 28px;
    border-radius: 18px;
    margin-bottom: 22px;
    color: #ffffff;
    background: linear-gradient(135deg, #0f2942 0%, #164e63 55%, #0e7490 100%);
    box-shadow: 0 14px 32px -12px rgba(15, 41, 66, 0.42);
}
.wa-hero::after {
    content: '';
    position: absolute;
    right: -60px;
    top: -60px;
    width: 240px;
    height: 240px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(103, 232, 249, 0.22) 0%, rgba(103, 232, 249, 0) 70%);
    pointer-events: none;
}
.wa-hero-main { position: relative; z-index: 1; display: flex; align-items: center; gap: 16px; min-width: 240px; }
.wa-hero-icon {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    color: #a5f3fc;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.18);
    flex-shrink: 0;
}
.wa-hero-title { margin: 0; font-size: 22px; font-weight: 700; letter-spacing: -0.02em; color: #fff; }
.wa-hero-sub { margin: 3px 0 0; font-size: 13px; color: rgba(226, 241, 248, 0.85); }
.wa-hero-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #cffafe;
    font-size: 12.5px;
    font-weight: 600;
    text-decoration: none;
    margin-bottom: 4px;
}
.wa-hero-back:hover { color: #ffffff; text-decoration: none; }
.wa-hero-stats { position: relative; z-index: 1; display: flex; flex-wrap: wrap; gap: 12px; }
.wa-stat {
    min-width: 126px;
    padding: 12px 16px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.16);
    backdrop-filter: blur(6px);
}
.wa-stat-label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; color: rgba(226, 241, 248, 0.8); }
.wa-stat-val { display: flex; align-items: center; gap: 7px; margin-top: 3px; font-size: 18px; font-weight: 700; color: #ffffff; }

/* Status dots & pills */
.wa-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
.wa-dot-success { background: #34d399; box-shadow: 0 0 0 3px rgba(52, 211, 153, 0.25); }
.wa-dot-warning { background: #fbbf24; box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.25); }
.wa-dot-muted { background: #cbd5e1; }
.wa-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
    line-height: 1.2;
    white-space: nowrap;
}
.wa-pill-success { background: var(--wa-success-soft); color: #047857; }
.wa-pill-info { background: #eff6ff; color: #1d4ed8; }
.wa-pill-warning { background: var(--wa-warn-soft); color: #b45309; }
.wa-pill-danger { background: var(--wa-danger-soft); color: #b91c1c; }
.wa-pill-muted { background: #f1f5f9; color: #475569; }
.wa-pill-purple { background: #f5f3ff; color: #6d28d9; }

/* Cards */
.wa-card {
    background: var(--wa-surface);
    border: 1px solid var(--wa-border);
    border-radius: 16px;
    margin-bottom: 20px;
    box-shadow: 0 4px 20px -8px rgba(15, 23, 42, 0.08);
    overflow: hidden;
}
.wa-card-pending { border-left: 4px solid #f59e0b; }
.wa-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 22px;
    border-bottom: 1px solid #f1f5f9;
}
.wa-card-title {
    margin: 0;
    font-size: 15px;
    font-weight: 700;
    color: var(--wa-ink);
    display: flex;
    align-items: center;
    gap: 9px;
}
.wa-card-title i {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    background: var(--wa-brand-soft);
    color: var(--wa-brand);
}
.wa-card-body { padding: 22px; }

/* Balance card */
.wa-balance-card {
    background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    padding: 22px;
}
.wa-balance-eyebrow {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--wa-muted);
}
.wa-balance-amount {
    margin: 10px 0 6px;
    font-size: 38px;
    font-weight: 800;
    letter-spacing: -0.03em;
    line-height: 1.1;
    color: var(--wa-ink);
}
.wa-balance-meta {
    margin: 0;
    font-size: 13px;
    color: var(--wa-muted);
}
.wa-balance-note {
    margin-top: 14px;
    padding: 10px 12px;
    border-radius: 10px;
    font-size: 12.5px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
    background: var(--wa-danger-soft);
    color: #b91c1c;
    border: 1px solid #fecaca;
}

/* Forms */
.wa-wrap .wa-label {
    display: block;
    font-size: 12.5px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
}
.wa-wrap .wa-input {
    width: 100%;
    height: 42px;
    padding: 8px 13px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: var(--wa-ink);
    font-size: 14px;
    transition: border-color .15s ease, box-shadow .15s ease;
}
.wa-wrap .wa-input:focus {
    outline: none;
    border-color: var(--wa-brand);
    box-shadow: 0 0 0 3px rgba(14, 116, 144, 0.14);
}
.wa-wrap select.wa-input { padding-right: 10px; }
.wa-amt-group { position: relative; display: flex; align-items: center; }
.wa-amt-prefix {
    position: absolute;
    left: 14px;
    font-size: 18px;
    font-weight: 700;
    color: #475569;
    pointer-events: none;
}
.wa-amt-input {
    height: 48px !important;
    padding-left: 34px !important;
    font-size: 20px !important;
    font-weight: 700 !important;
    letter-spacing: -0.01em;
}
.wa-presets {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
}
.wa-preset {
    flex: 1 1 0;
    min-width: 60px;
    padding: 7px 6px;
    border-radius: 9px;
    border: 1px solid var(--wa-border);
    background: var(--wa-soft);
    color: #334155;
    font-size: 12.5px;
    font-weight: 600;
    text-align: center;
    cursor: pointer;
    transition: all .15s ease;
}
.wa-preset:hover { border-color: var(--wa-brand); color: var(--wa-brand); background: var(--wa-brand-soft); }
.wa-preset.is-active {
    border-color: var(--wa-brand);
    background: var(--wa-brand);
    color: #ffffff;
    box-shadow: 0 4px 10px -4px rgba(14, 116, 144, 0.5);
}

/* Coupon box */
.wa-coupon-box {
    padding: 12px 13px;
    border-radius: 12px;
    border: 1px dashed #cbd5e1;
    background: var(--wa-soft);
    margin-bottom: 16px;
}
.wa-coupon-row { display: flex; gap: 8px; }
.wa-coupon-row .wa-input {
    height: 38px;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    font-weight: 600;
}
.wa-coupon-btn {
    height: 38px;
    padding: 0 18px;
    border-radius: 10px;
    border: 1px solid #0f172a;
    background: #0f172a;
    color: #ffffff;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: background .15s ease;
}
.wa-coupon-btn:hover { background: #1e293b; }
.wa-coupon-btn:disabled { opacity: 0.6; cursor: not-allowed; }
.wa-coupon-msg { display: none; margin-top: 7px; font-size: 12.5px; font-weight: 600; }

/* 2-col payer grid */
.wa-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
@media (max-width: 520px) { .wa-grid-2 { grid-template-columns: 1fr; } }

/* Receipt summary */
.wa-summary {
    display: none;
    background: #f8fafc;
    border: 1px solid var(--wa-border);
    border-radius: 12px;
    padding: 14px 16px;
    margin: 16px 0 18px;
}
.wa-sum-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
    color: #475569;
    margin-bottom: 7px;
}
.wa-sum-row strong { color: var(--wa-ink); }
.wa-sum-discount { color: #059669 !important; }
.wa-sum-discount strong { color: #059669 !important; }
.wa-sum-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid #cbd5e1;
    margin-top: 9px;
    padding-top: 10px;
    font-size: 15px;
    font-weight: 800;
    color: var(--wa-ink);
}

/* Primary button */
.wa-btn-primary {
    width: 100%;
    height: 46px;
    border: 0;
    border-radius: 11px;
    background: linear-gradient(135deg, #0e7490 0%, #0f766e 100%);
    color: #ffffff;
    font-size: 14.5px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    box-shadow: 0 8px 18px -8px rgba(14, 116, 144, 0.6);
    transition: transform .12s ease, box-shadow .12s ease, opacity .12s ease;
}
.wa-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 12px 22px -10px rgba(14, 116, 144, 0.7); }
.wa-btn-primary.is-free {
    background: linear-gradient(135deg, #059669 0%, #047857 100%);
    box-shadow: 0 8px 18px -8px rgba(5, 150, 105, 0.55);
}
.wa-btn-dark {
    width: 100%;
    height: 42px;
    border: 0;
    border-radius: 10px;
    background: #0f172a;
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    transition: background .15s ease;
}
.wa-btn-dark:hover { background: #1e293b; }
.wa-trust {
    margin: 12px 0 0;
    text-align: center;
    font-size: 12px;
    color: var(--wa-muted);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

/* Search & schools directory */
.wa-search-box { position: relative; margin-bottom: 14px; }
.wa-search-box i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 13px; }
.wa-search-box .wa-input { padding-left: 38px; background: var(--wa-soft); border-color: var(--wa-border); }
.wa-list { max-height: 540px; overflow: auto; }
.wa-school {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 12px;
    border-radius: 12px;
    border-bottom: 1px solid #f1f5f9;
    color: inherit;
    text-decoration: none;
    transition: background .15s ease;
}
.wa-school:hover { background: #f8fafc; text-decoration: none; color: inherit; }
.wa-school:last-child { border-bottom: 0; }
.wa-avatar {
    width: 40px;
    height: 40px;
    border-radius: 11px;
    background: linear-gradient(135deg, #e0f2fe 0%, #cffafe 100%);
    color: #0e7490;
    font-weight: 800;
    font-size: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.wa-school-info { flex: 1; min-width: 0; }
.wa-school-name { display: block; font-size: 14px; font-weight: 600; color: var(--wa-ink); overflow-wrap: anywhere; }
.wa-school:hover .wa-school-name { color: var(--wa-brand); }
.wa-school-bal { text-align: right; flex-shrink: 0; }
.wa-school-bal strong { display: block; font-size: 15px; color: var(--wa-ink); }
.wa-school-bal .wa-pill { margin-top: 3px; }
.wa-school-arrow { color: #cbd5e1; font-size: 12px; transition: transform .15s ease, color .15s ease; }
.wa-school:hover .wa-school-arrow { color: var(--wa-brand); transform: translateX(3px); }

/* Pending list */
.wa-pending-list { max-height: 240px; overflow: auto; }
.wa-pending-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid #f1f5f9;
}
.wa-pending-item:last-child { border-bottom: 0; padding-bottom: 0; }
.wa-pending-item:first-child { padding-top: 0; }
.wa-verify-btn {
    padding: 6px 13px;
    border-radius: 8px;
    border: 1px solid #f59e0b;
    background: #fffbeb;
    color: #92400e;
    font-size: 12.5px;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
}
.wa-verify-btn:hover { background: #fef3c7; color: #78350f; text-decoration: none; }

/* Transactions table */
.wa-table { width: 100%; border-collapse: collapse; margin: 0; }
.wa-table th {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--wa-muted);
    padding: 11px 16px;
    background: #f8fafc;
    border-bottom: 1px solid var(--wa-border);
    white-space: nowrap;
}
.wa-table td {
    padding: 13px 16px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    font-size: 13px;
    color: #334155;
}
.wa-table tbody tr:hover { background: #f8fafc; }
.wa-table tbody tr:last-child td { border-bottom: 0; }
.wa-ref { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; color: #475569; overflow-wrap: anywhere; }
.wa-amt-pos { color: #059669; font-weight: 700; }
.wa-amt-neg { color: #334155; font-weight: 600; }
.wa-amt-zero { color: #94a3b8; font-weight: 500; }

/* Empty state */
.wa-empty { text-align: center; padding: 38px 18px; color: var(--wa-muted); }
.wa-empty-icon {
    width: 52px;
    height: 52px;
    margin: 0 auto 12px;
    border-radius: 14px;
    background: #f1f5f9;
    color: #94a3b8;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}
.wa-empty strong { display: block; color: #334155; font-size: 14.5px; margin-bottom: 4px; }

/* Webhook box */
.wa-webhook-box {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #f8fafc;
    border: 1px solid var(--wa-border);
    border-radius: 10px;
    padding: 8px 10px;
    margin-top: 6px;
}
.wa-webhook-box code {
    flex: 1;
    background: transparent;
    color: #0f172a;
    font-size: 11.5px;
    padding: 0;
    overflow-wrap: anywhere;
}
.wa-copy-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    border-radius: 7px;
    padding: 4px 10px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
}
.wa-copy-btn:hover { border-color: var(--wa-brand); color: var(--wa-brand); }

@media (max-width: 767px) {
    .wa-hero { padding: 18px; }
    .wa-hero-stats { width: 100%; }
    .wa-stat { flex: 1 1 100px; min-width: 0; padding: 10px 12px; }
    .wa-balance-amount { font-size: 32px; }
    .wa-card-body { padding: 16px; }
}
</style>

<div class="wa-wrap">
<?php if (!$billing_enabled) { ?>
    <div class="wa-alert wa-alert-warning"><i class="fas fa-pause-circle"></i><div>Wallet billing and top-ups await explicit activation approval. Existing opted-in AI replies continue without wallet deductions. Balances are preserved; no credit has been added.</div></div>
<?php } ?>
<?php if ($notice) { ?>
    <div class="wa-alert wa-alert-success"><i class="fas fa-check-circle"></i><div><?=html_escape($notice)?></div></div>
<?php } ?>
<?php if ($error) { ?>
    <div class="wa-alert wa-alert-danger"><i class="fas fa-exclamation-circle"></i><div><?=html_escape($error)?></div></div>
<?php } ?>

<?php if ($super) { ?>
<div class="wa-hero">
    <div class="wa-hero-main">
        <div class="wa-hero-icon"><i class="fas fa-wallet"></i></div>
        <div>
            <?php if ($school) { ?>
                <a class="wa-hero-back" href="<?=base_url('school_settings/wallet')?>"><i class="fas fa-arrow-left"></i> All schools</a>
                <h2 class="wa-hero-title"><?=html_escape($school['name'])?></h2>
                <p class="wa-hero-sub">WhatsApp AI Wallet &middot; &#8377;0.25 per message</p>
            <?php } else { ?>
                <h2 class="wa-hero-title">School wallets</h2>
                <p class="wa-hero-sub">WhatsApp AI &middot; &#8377;0.25 per message</p>
            <?php } ?>
        </div>
    </div>
    <div class="wa-hero-stats">
        <div class="wa-stat">
            <span class="wa-stat-label">Schools</span>
            <span class="wa-stat-val wa-num"><?=count($branches)?></span>
        </div>
        <div class="wa-stat">
            <span class="wa-stat-label">Combined balance</span>
            <span class="wa-stat-val wa-num">&#8377;<?=number_format(array_sum(array_column($branches,'paise'))/100,2)?></span>
        </div>
        <div class="wa-stat">
            <span class="wa-stat-label">PayU gateway</span>
            <span class="wa-stat-val"><span class="wa-dot wa-dot-<?=$modeTone?>"></span><?=html_escape($modeLabel)?></span>
        </div>
    </div>
</div>
<?php } elseif ($school) { ?>
<div class="wa-hero">
    <div class="wa-hero-main">
        <div class="wa-hero-icon"><i class="fas fa-wallet"></i></div>
        <div>
            <h2 class="wa-hero-title"><?=html_escape($school['name'])?></h2>
            <p class="wa-hero-sub">WhatsApp AI Wallet &middot; &#8377;0.25 per message</p>
        </div>
    </div>
    <div class="wa-hero-stats">
        <div class="wa-stat">
            <span class="wa-stat-label">Available balance</span>
            <span class="wa-stat-val wa-num">&#8377;<?=number_format($balance/100,2)?></span>
        </div>
        <div class="wa-stat">
            <span class="wa-stat-label">Status</span>
            <span class="wa-stat-val"><span class="wa-dot wa-dot-<?=$isLowBalance?'warning':'success'?>"></span><?=$isLowBalance?'Low balance':'Active'?></span>
        </div>
    </div>
</div>
<?php } ?>

<div class="row">
<div class="col-md-5">

<?php if ($super && !$school) { ?>
<section class="wa-card">
    <header class="wa-card-head">
        <h4 class="wa-card-title"><i class="fas fa-school"></i> Select a school</h4>
    </header>
    <div class="wa-card-body">
        <form method="get" action="<?=base_url('school_settings/wallet')?>">
            <div class="form-group" style="margin-bottom:12px">
                <label class="wa-label" for="wa-branch-select">School branch</label>
                <select name="branch_id" id="wa-branch-select" class="wa-input" required aria-label="School">
                    <option value="">Choose a school...</option>
                    <?php foreach ($branches as $item) { ?>
                    <option value="<?=(int)$item['id']?>" <?=$branch==$item['id']?'selected':''?>><?=html_escape($item['name'])?></option>
                    <?php } ?>
                </select>
            </div>
            <button class="wa-btn-primary"><i class="fas fa-arrow-right"></i> Open wallet</button>
        </form>
    </div>
</section>
<?php } ?>

<?php if ($school) { ?>
<section class="wa-card">
    <div class="wa-balance-card">
        <div class="wa-balance-eyebrow">
            <span>Available balance</span>
            <?php if ($isLowBalance) { ?>
                <span class="wa-pill wa-pill-danger"><i class="fas fa-exclamation-triangle"></i> Low balance</span>
            <?php } else { ?>
                <span class="wa-pill wa-pill-success"><i class="fas fa-check-circle"></i> <?=number_format($msgCount)?> replies</span>
            <?php } ?>
        </div>
        <h2 class="wa-balance-amount wa-num">&#8377;<?=number_format($balance/100,2)?></h2>
        <p class="wa-balance-meta"><?=number_format($msgCount)?> messages at &#8377;0.25 each. Meta and AI charges are separate.</p>
        <?php if ($isLowBalance) { ?>
            <div class="wa-balance-note"><i class="fas fa-info-circle"></i> Top up to resume WhatsApp AI replies.</div>
        <?php } ?>
    </div>
</section>

<section class="wa-card">
    <header class="wa-card-head">
        <h4 class="wa-card-title"><i class="fas fa-plus-circle"></i> Add funds</h4>
        <?php if ($mode) { ?>
            <span class="wa-pill wa-pill-<?=$modeTone?>"><span class="wa-dot wa-dot-<?=$modeTone?>"></span><?=html_escape($modeLabel)?></span>
        <?php } ?>
    </header>
    <div class="wa-card-body">
        <?php if (!$billing_enabled) { ?>
            <p class="text-muted" style="margin:0">Top-ups are not activated.</p>
        <?php } elseif (!$mode) { ?>
            <p class="text-muted" style="margin:0"><?=$super?'Set up PayU below to enable top-ups.':'Ask the superadmin to configure PayU to enable top-ups.'?></p>
        <?php } else { ?>
            <?php if ($mode==='sandbox') { ?>
                <div class="wa-alert wa-alert-warning" style="margin-bottom:14px"><i class="fas fa-flask"></i><div>Sandbox payments are for testing only. They do not add real funds.</div></div>
            <?php } elseif (in_array(parse_url(base_url(),PHP_URL_HOST),['localhost','127.0.0.1','[::1]'],true)) { ?>
                <div class="wa-alert wa-alert-warning" style="margin-bottom:14px"><i class="fas fa-globe"></i><div>Production mode on a local address. Open the public HTTPS website for live payments.</div></div>
            <?php } ?>
            <?=form_open($url,['id'=>'wa-topup-form'])?>
            <input type="hidden" name="action" value="pay">
            <div class="form-group" style="margin-bottom:16px">
                <label class="wa-label" for="rupees">Top-up amount (INR)</label>
                <div class="wa-amt-group">
                    <span class="wa-amt-prefix">&#8377;</span>
                    <input class="wa-input wa-amt-input wa-num" id="rupees" name="amount" type="number" min="1" max="99999" step="1" placeholder="100" required>
                </div>
                <div class="wa-presets" aria-label="Quick amount presets">
                    <button type="button" class="wa-preset" data-amt="100">&#8377;100</button>
                    <button type="button" class="wa-preset" data-amt="250">&#8377;250</button>
                    <button type="button" class="wa-preset" data-amt="500">&#8377;500</button>
                    <button type="button" class="wa-preset" data-amt="1000">&#8377;1,000</button>
                    <button type="button" class="wa-preset" data-amt="2500">&#8377;2,500</button>
                </div>
            </div>

            <div class="wa-coupon-box">
                <label class="wa-label" for="wa-coupon" style="margin-bottom:6px"><i class="fas fa-tag" style="color:#0e7490;margin-right:5px"></i>Discount code (optional)</label>
                <div class="wa-coupon-row">
                    <input class="wa-input" id="wa-coupon" name="coupon" maxlength="32" autocomplete="off" placeholder="Enter discount code">
                    <button type="button" class="wa-coupon-btn" id="wa-apply-coupon">Apply</button>
                </div>
                <small id="wa-coupon-msg" class="wa-coupon-msg"></small>
            </div>

            <div class="wa-grid-2 wa-payer-field">
                <div class="form-group" style="margin-bottom:12px">
                    <label class="wa-label" for="payer-name">First name</label>
                    <input class="wa-input" id="payer-name" name="payer_name" maxlength="60" autocomplete="given-name" placeholder="e.g. Rahul" required>
                </div>
                <div class="form-group" style="margin-bottom:12px">
                    <label class="wa-label" for="mobile">Mobile number</label>
                    <input class="wa-input wa-num" id="mobile" type="tel" name="phone" pattern="[6-9][0-9]{9}" placeholder="10-digit number" required>
                </div>
            </div>
            <div class="form-group wa-payer-field" style="margin-bottom:6px">
                <label class="wa-label" for="payer-email">Email address</label>
                <input class="wa-input" id="payer-email" name="payer_email" type="email" maxlength="100" autocomplete="email" placeholder="name@school.com" required>
            </div>

            <div id="wa-charge-summary" class="wa-summary wa-num">
                <div class="wa-sum-row">
                    <span>Wallet credit</span>
                    <strong id="wa-sum-net">&#8377;0.00</strong>
                </div>
                <div id="wa-sum-discount-row" class="wa-sum-row wa-sum-discount" style="display:none">
                    <span id="wa-sum-discount-label">Discount</span>
                    <strong id="wa-sum-discount">-&#8377;0.00</strong>
                </div>
                <div id="wa-sum-fee-row" class="wa-sum-row">
                    <span><?=html_escape(Whatsapp_wallet_model::CONVENIENCE_FEE_LABEL)?></span>
                    <span id="wa-sum-fee">&#8377;0.00</span>
                </div>
                <div class="wa-sum-total">
                    <span>Total payable</span>
                    <span id="wa-sum-total">&#8377;0.00</span>
                </div>
            </div>

            <button class="wa-btn-primary" id="wa-pay-btn"><i class="fas fa-lock"></i> Pay with PayU</button>
            <p class="wa-trust" id="wa-trust-note"><i class="fas fa-shield-alt"></i> Secured by PayU &middot; Instant credit on verification</p>
            <?=form_close()?>
            <script>
            (function () {
                const form = document.getElementById('wa-topup-form');
                const input = document.getElementById('rupees');
                const presets = document.querySelectorAll('.wa-preset');
                const couponInput = document.getElementById('wa-coupon');
                const applyBtn = document.getElementById('wa-apply-coupon');
                const couponMsg = document.getElementById('wa-coupon-msg');
                const box = document.getElementById('wa-charge-summary');
                const netEl = document.getElementById('wa-sum-net');
                const discountRow = document.getElementById('wa-sum-discount-row');
                const discountLabel = document.getElementById('wa-sum-discount-label');
                const discountEl = document.getElementById('wa-sum-discount');
                const feeRow = document.getElementById('wa-sum-fee-row');
                const feeEl = document.getElementById('wa-sum-fee');
                const totalEl = document.getElementById('wa-sum-total');
                const btn = document.getElementById('wa-pay-btn');
                const trustNote = document.getElementById('wa-trust-note');
                const payerFields = document.querySelectorAll('.wa-payer-field');
                const payerInputs = document.querySelectorAll('.wa-payer-field input');
                const divisor = (1 - <?=json_encode(Whatsapp_wallet_model::PAYU_FEE_RATE)?>) * (1 - <?=json_encode(Whatsapp_wallet_model::SETTLEMENT_FEE_RATE)?>);
                let appliedCoupon = null;

                function fmt(paise) {
                    return '\u20B9' + (paise / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
                function setBtn(iconClass, label, isFree) {
                    btn.classList.toggle('is-free', !!isFree);
                    btn.innerHTML = '';
                    const ic = document.createElement('i');
                    ic.className = iconClass;
                    btn.appendChild(ic);
                    btn.appendChild(document.createTextNode(' ' + label));
                }
                function syncPresets() {
                    const raw = input.value.trim();
                    presets.forEach(function (p) {
                        p.classList.toggle('is-active', p.getAttribute('data-amt') === raw);
                    });
                }
                function setCouponMsg(text, ok) {
                    if (!text) {
                        couponMsg.style.display = 'none';
                        couponMsg.textContent = '';
                        return;
                    }
                    couponMsg.style.display = 'block';
                    couponMsg.className = 'wa-coupon-msg ' + (ok ? 'text-success' : 'text-danger');
                    couponMsg.textContent = text;
                }
                function setPayerRequired(required) {
                    payerFields.forEach(function (el) { el.style.display = required ? '' : 'none'; });
                    payerInputs.forEach(function (el) { el.required = required; });
                }
                function clearCouponState() {
                    appliedCoupon = null;
                    setPayerRequired(true);
                }
                function renderSummary(data) {
                    netEl.textContent = fmt(data.net_paise);
                    if (data.discount_paise > 0) {
                        discountLabel.textContent = 'Discount (' + data.discount_percent + '%)';
                        discountEl.textContent = '-' + fmt(data.discount_paise);
                        discountRow.style.display = 'flex';
                    } else {
                        discountRow.style.display = 'none';
                    }
                    if (data.payable_paise === 0) {
                        feeRow.style.display = 'none';
                        totalEl.textContent = fmt(0) + ' (Free)';
                        setBtn('fas fa-check-circle', 'Add ' + fmt(data.net_paise) + ' to Wallet (Free)', true);
                        trustNote.innerHTML = '<i class="fas fa-bolt"></i> No payment required &middot; Added instantly to wallet';
                        setPayerRequired(false);
                    } else {
                        feeRow.style.display = 'flex';
                        feeEl.textContent = fmt(data.fee_paise);
                        totalEl.textContent = fmt(data.payable_paise);
                        setBtn('fas fa-lock', 'Pay ' + fmt(data.payable_paise) + ' with PayU', false);
                        trustNote.innerHTML = '<i class="fas fa-shield-alt"></i> Secured by PayU &middot; Instant credit on verification';
                        setPayerRequired(true);
                    }
                    box.style.display = 'block';
                }
                function update() {
                    syncPresets();
                    const raw = input.value.trim();
                    if (!/^[1-9][0-9]{0,4}$/.test(raw)) {
                        box.style.display = 'none';
                        setBtn('fas fa-lock', 'Pay with PayU', false);
                        setPayerRequired(true);
                        return;
                    }
                    const netPaise = parseInt(raw, 10) * 100;
                    if (appliedCoupon && appliedCoupon.rawAmount === raw && appliedCoupon.rawCode === couponInput.value.trim().toUpperCase()) {
                        renderSummary(appliedCoupon.summary);
                        return;
                    }
                    const payablePaise = Math.ceil(Number((netPaise / divisor).toFixed(6)));
                    renderSummary({
                        net_paise: netPaise,
                        discount_percent: 0,
                        discount_paise: 0,
                        fee_paise: payablePaise - netPaise,
                        payable_paise: payablePaise
                    });
                }
                function applyCoupon() {
                    const rawAmount = input.value.trim();
                    const rawCode = couponInput.value.trim();
                    if (!/^[1-9][0-9]{0,4}$/.test(rawAmount)) {
                        clearCouponState();
                        setCouponMsg('Enter a valid top-up amount first.', false);
                        update();
                        return;
                    }
                    if (!rawCode) {
                        clearCouponState();
                        setCouponMsg('', true);
                        update();
                        return;
                    }
                    applyBtn.disabled = true;
                    const body = new FormData(form);
                    body.set('action', 'preview_coupon');
                    fetch(form.action, { method: 'POST', body: body, credentials: 'same-origin' })
                        .then(function (r) { return r.json(); })
                        .then(function (res) {
                            if (res && res.ok && res.summary) {
                                appliedCoupon = {
                                    rawAmount: rawAmount,
                                    rawCode: rawCode.toUpperCase(),
                                    summary: res.summary
                                };
                                setCouponMsg('Discount code applied (' + res.summary.discount_percent + '% off).', true);
                                renderSummary(res.summary);
                            } else {
                                clearCouponState();
                                setCouponMsg((res && res.message) ? res.message : 'Invalid discount code.', false);
                                update();
                            }
                        })
                        .catch(function () {
                            clearCouponState();
                            setCouponMsg('Could not verify discount code. Please try again.', false);
                            update();
                        })
                        .finally(function () { applyBtn.disabled = false; });
                }
                presets.forEach(function (p) {
                    p.addEventListener('click', function () {
                        input.value = p.getAttribute('data-amt');
                        if (appliedCoupon && input.value.trim() !== appliedCoupon.rawAmount) {
                            clearCouponState();
                            setCouponMsg('Amount changed — click Apply to re-check discount code.', false);
                        }
                        update();
                    });
                });
                input.addEventListener('input', function () {
                    if (appliedCoupon && input.value.trim() !== appliedCoupon.rawAmount) {
                        clearCouponState();
                        setCouponMsg('Amount changed — click Apply to re-check discount code.', false);
                    }
                    update();
                });
                couponInput.addEventListener('input', function () {
                    const current = couponInput.value.trim().toUpperCase();
                    if (appliedCoupon && current !== appliedCoupon.rawCode) {
                        clearCouponState();
                        setCouponMsg('', true);
                        update();
                    }
                });
                applyBtn.addEventListener('click', applyCoupon);
                update();
            })();
            </script>
        <?php } ?>
    </div>
</section>
<?php } ?>

<?php if ($super) { ?>
<section class="wa-card">
    <header class="wa-card-head">
        <h4 class="wa-card-title"><i class="fas fa-lock"></i> PayU settings</h4>
        <span class="wa-pill wa-pill-<?=$modeTone?>"><span class="wa-dot wa-dot-<?=$modeTone?>"></span><?=html_escape($modeLabel)?></span>
    </header>
    <div class="wa-card-body">
        <p class="text-muted" style="font-size:12.5px;margin-top:0">Applies to all schools. <?= $mode?'Saving replaces the current key and salt. Verify pending payments before changing modes.':'Enter your PayU Payment Gateway credentials.'?></p>
        <?php if (!$billing_enabled) { ?><p class="text-muted" style="font-size:12.5px">Superadmin can save PayU configuration now; payments and wallet charges remain disabled until separately approved. Saving settings does not activate top-ups or change balances.</p><?php } ?>
        <?=form_open($url,['autocomplete'=>'off'])?>
        <input type="hidden" name="action" value="configure">
        <div class="form-group" style="margin-bottom:12px">
            <label class="wa-label" for="cfmode">Environment</label>
            <select class="wa-input" name="mode" id="cfmode">
                <option value="sandbox">Sandbox</option>
                <option value="production" <?=$mode==='production'?'selected':''?>>Production</option>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:12px">
            <label class="wa-label" for="cfapp">Merchant Key</label>
            <input class="wa-input" name="app" id="cfapp" required>
        </div>
        <div class="form-group" style="margin-bottom:14px">
            <label class="wa-label" for="cfsecret">Merchant Salt</label>
            <input class="wa-input" name="secret" id="cfsecret" type="password" autocomplete="new-password" required>
        </div>
        <button class="wa-btn-dark">Save PayU settings</button>
        <div style="margin-top:14px">
            <span class="wa-label" style="margin-bottom:4px">PayU payment webhook URL (success &amp; failure)</span>
            <div class="wa-webhook-box">
                <code id="wa-webhook-url"><?=html_escape(base_url('whatsapp_ai/payu_webhook'))?></code>
                <button type="button" class="wa-copy-btn" id="wa-copy-webhook">Copy</button>
            </div>
        </div>
        <?=form_close()?>
    </div>
</section>
<script>
(function () {
    const copyBtn = document.getElementById('wa-copy-webhook');
    const urlEl = document.getElementById('wa-webhook-url');
    if (copyBtn && urlEl) {
        copyBtn.addEventListener('click', function () {
            const text = urlEl.textContent.trim();
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    copyBtn.textContent = 'Copied!';
                    setTimeout(function () { copyBtn.textContent = 'Copy'; }, 1600);
                });
            }
        });
    }
})();
</script>
<?php } ?>

</div>

<div class="col-md-7">

<?php if ($super && !$school) { ?>
<section class="wa-card">
    <header class="wa-card-head">
        <h4 class="wa-card-title"><i class="fas fa-wallet"></i> School balances</h4>
        <span class="wa-pill wa-pill-info"><?=count($branches)?> schools</span>
    </header>
    <div class="wa-card-body">
        <div class="wa-search-box">
            <i class="fas fa-search"></i>
            <input type="search" id="wa-search" class="wa-input" placeholder="Search schools..." aria-label="Search schools">
        </div>
        <div class="wa-list">
        <?php foreach ($branches as $item) {
            $funds = (int)$item['paise'];
            $initial = strtoupper(substr(trim($item['name']) ?: 'S', 0, 1));
            $low = $funds < 25;
        ?>
            <a class="wa-school" href="<?=base_url('school_settings/wallet?branch_id='.(int)$item['id'])?>">
                <div class="wa-avatar"><?=html_escape($initial)?></div>
                <div class="wa-school-info">
                    <b class="wa-school-name"><?=html_escape($item['name'])?></b>
                </div>
                <div class="wa-school-bal wa-num">
                    <strong>&#8377;<?=number_format($funds/100,2)?></strong>
                    <span class="wa-pill wa-pill-<?=$low?'danger':'success'?>"><?=$low?'Top-up needed':number_format(intdiv($funds,25)).' msgs'?></span>
                </div>
                <i class="fas fa-chevron-right wa-school-arrow"></i>
            </a>
        <?php } ?>
        </div>
        <div id="wa-empty" class="wa-empty" <?=$branches?'hidden':''?>>
            <div class="wa-empty-icon"><i class="fas fa-search"></i></div>
            <strong>No schools found</strong>
            <span>Try a different search term.</span>
        </div>
    </div>
</section>
<script>
document.getElementById('wa-search').addEventListener('input', function () {
    const query = this.value.trim().toLowerCase();
    let matches = 0;
    document.querySelectorAll('.wa-school').forEach(function (row) {
        const show = row.querySelector('.wa-school-name').textContent.toLowerCase().includes(query);
        row.style.display = show ? '' : 'none';
        if (show) matches++;
    });
    document.getElementById('wa-empty').hidden = matches > 0;
});
</script>
<?php } ?>

<?php if ($school) { ?>
<?php if ($billing_enabled && $pending) { ?>
<section class="wa-card wa-card-pending">
    <header class="wa-card-head">
        <h4 class="wa-card-title"><i class="fas fa-clock" style="background:#fffbeb;color:#d97706"></i> Pending top-ups</h4>
        <span class="wa-pill wa-pill-warning"><?=count($pending)?> pending</span>
    </header>
    <div class="wa-card-body">
        <p class="text-muted" style="font-size:12.5px;margin-top:0">Closed checkout after paying? Verify your payment below.</p>
        <div class="wa-pending-list">
        <?php foreach ($pending as $entry) { ?>
            <div class="wa-pending-item">
                <div>
                    <div class="wa-num" style="font-weight:700;color:#0f172a">&#8377;<?=number_format($entry['paise']/100,2)?>
                        <span class="wa-pill wa-pill-muted" style="margin-left:6px"><?=substr($entry['reference'],0,2)==='pu'?'PayU':'Cashfree'?> &middot; <?=html_escape($entry['mode'])?></span>
                    </div>
                    <small class="text-muted"><?=html_escape($entry['created_at'])?></small>
                </div>
                <a class="wa-verify-btn" href="<?=html_escape(base_url($url.'&order='.rawurlencode($entry['reference'])))?>">Verify payment</a>
            </div>
        <?php } ?>
        </div>
    </div>
</section>
<?php } ?>

<section class="wa-card">
    <header class="wa-card-head">
        <h4 class="wa-card-title"><i class="fas fa-receipt"></i> Recent transactions</h4>
        <?php if ($history) { ?>
            <span class="wa-pill wa-pill-muted"><?=count($history)?> latest</span>
        <?php } ?>
    </header>
    <?php if (!$history) { ?>
        <div class="wa-empty">
            <div class="wa-empty-icon"><i class="fas fa-receipt"></i></div>
            <strong>No transactions yet</strong>
            <span>Top-ups and message charges will appear here.</span>
        </div>
    <?php } else { ?>
    <div class="table-responsive">
        <table class="wa-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Reference</th>
                    <th>Status</th>
                    <th class="text-right">Amount (INR)</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($history as $entry) {
                $st = strtolower((string)$entry['state']);
                $badge = 'muted';
                if ($st === 'credited') $badge = 'success';
                elseif ($st === 'sent') $badge = 'info';
                elseif ($st === 'reserved' || $st === 'pending') $badge = 'warning';
                elseif ($st === 'test paid') $badge = 'purple';
                $isActiveAmt = in_array($entry['state'], ['sent', 'reserved', 'credited'], true);
                $rawPaise = (int)$entry['paise'];
                $amtText = $isActiveAmt ? (($rawPaise > 0 ? '+' : '') . number_format($rawPaise / 100, 2)) : '0.00';
                $amtClass = !$isActiveAmt ? 'wa-amt-zero' : ($rawPaise > 0 ? 'wa-amt-pos' : 'wa-amt-neg');
            ?>
                <tr>
                    <td style="white-space:nowrap"><?=html_escape($entry['created_at'])?></td>
                    <td class="wa-ref"><?=html_escape($entry['reference'])?></td>
                    <td><span class="wa-pill wa-pill-<?=$badge?>"><?=html_escape(ucfirst($entry['state']))?></span></td>
                    <td class="text-right wa-num <?=$amtClass?>"><?=$amtText?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
</section>
<?php } ?>

</div>
</div>
</div>
